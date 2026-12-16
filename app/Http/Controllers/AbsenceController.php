<?php

namespace App\Http\Controllers;

use App\Enums\AbsenceCause;
use App\Http\Requests\AbsenceFiltersRequest;
use App\Http\Requests\AbsenceRequest;
use App\Http\Resources\AbsenceResource;
use App\Http\Resources\EmployeeResource;
use App\Http\Services\AbsenceDashboardService;
use App\Http\Services\AbsenceService;
use App\Models\Absence;
use App\Models\Company;
use App\Models\Employee;
use App\Support\CurrentCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\OptionalProp;
use Inertia\Response;

/**
 * Absences of the employees of the current company.
 */
class AbsenceController extends Controller
{
    /**
     * Most employees offered by the search of the register form.
     */
    private const EMPLOYEE_OPTIONS_LIMIT = 20;

    public function __construct(private AbsenceService $service) {}

    /**
     * Absences of the company, the latest first, with the filters applied.
     */
    public function index(AbsenceFiltersRequest $request): Response
    {
        $company = CurrentCompany::get($request);
        $filters = $request->filters();

        return Inertia::render('absence/index', [
            'filters' => $filters,
            'causes' => AbsenceCause::options(),
            'employeeOptions' => $this->employeeOptions($request, $company),
            'data' => Inertia::defer(fn () => AbsenceResource::collection(
                Absence::query()
                    ->whereHas('employee', fn (Builder $query) => $query
                        ->where('company_id', $company->id)
                        ->search($filters['search']))
                    ->when($filters['cause'], fn (Builder $query, string $cause) => $query->where('cause', $cause))
                    ->when($filters['from'], fn (Builder $query, string $from) => $query->whereDate('ends_on', '>=', $from))
                    ->when($filters['to'], fn (Builder $query, string $to) => $query->whereDate('starts_on', '<=', $to))
                    ->with(['employee.workspace', 'employee.position', 'documents'])
                    ->orderByDesc('starts_on')
                    ->orderByDesc('id')
                    ->paginate(config('app.page_limit'))
                    ->withQueryString()
            )),
        ]);
    }

    /**
     * Absenteeism of the company in a period.
     */
    public function dashboard(AbsenceFiltersRequest $request, AbsenceDashboardService $dashboard): Response
    {
        $company = CurrentCompany::get($request);
        $periods = $request->periods();

        return Inertia::render('absence/dashboard', [
            'filters' => [
                'periods' => array_map(fn (array $period) => [
                    'from' => $period['from']->toDateString(),
                    'to' => $period['to']->toDateString(),
                ], $periods),
            ],
            'maxPeriods' => AbsenceFiltersRequest::MAX_PERIODS,
            'stats' => Inertia::defer(fn () => $dashboard->compare($company, $periods)),
        ]);
    }

    /**
     * Registers an absence of the employee.
     */
    public function store(AbsenceRequest $request, Employee $employee): RedirectResponse
    {
        $this->ensureCurrentCompany($request, $employee);

        $absence = $this->service->store($employee, $request->validated());
        $days = $absence->days();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Ausencia de %d %s registrada.', $days, $days === 1 ? 'día' : 'días'),
        ]);

        return back(fallback: route('absences.employee', $employee->key));
    }

    /**
     * Updates an absence of the employee; new documents are added.
     */
    public function update(AbsenceRequest $request, Employee $employee, Absence $absence): RedirectResponse
    {
        $this->ensureAbsenceOf($request, $employee, $absence);

        $this->service->update($absence, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ausencia actualizada.']);

        return back(fallback: route('absences.employee', $employee->key));
    }

    /**
     * Deletes an absence of the employee with its documents.
     */
    public function destroy(Request $request, Employee $employee, Absence $absence): RedirectResponse
    {
        $this->ensureAbsenceOf($request, $employee, $absence);

        $this->service->destroy($absence);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ausencia eliminada.']);

        return back(fallback: route('absences.employee', $employee->key));
    }

    /**
     * Absences of one employee, the latest first, with the days lost this
     * year.
     */
    public function employee(Request $request, Employee $employee): Response
    {
        $this->ensureCurrentCompany($request, $employee);

        $employee->load(['workspace', 'position']);

        return Inertia::render('absence/employee', [
            'employee' => EmployeeResource::make($employee)->resolve(),
            'causes' => AbsenceCause::options(),
            'summary' => $this->service->yearSummary($employee),
            'data' => Inertia::defer(fn () => AbsenceResource::collection(
                $employee->absence()
                    ->with('documents')
                    ->orderByDesc('starts_on')
                    ->orderByDesc('id')
                    ->paginate(config('app.page_limit'))
            )),
        ]);
    }

    /**
     * Employees of the company matching the `employee` query, for the
     * register form; only sent when the form asks for them.
     */
    private function employeeOptions(Request $request, Company $company): OptionalProp
    {
        return Inertia::optional(function () use ($request, $company) {
            $term = $request->string('employee')->trim()->value();

            if ($term === '') {
                return [];
            }

            return EmployeeResource::collection(
                $company->employees()
                    ->working()
                    ->search($term)
                    ->with(['workspace', 'position'])
                    ->orderBy('first_name')
                    ->orderBy('last_name')
                    ->limit(self::EMPLOYEE_OPTIONS_LIMIT)
                    ->get()
            )->resolve();
        });
    }

    /**
     * Absences of other employees, or of employees of other companies, are
     * not found.
     */
    private function ensureAbsenceOf(Request $request, Employee $employee, Absence $absence): void
    {
        $this->ensureCurrentCompany($request, $employee);

        abort_unless($absence->employee_id === $employee->id, 404);
    }

    /**
     * Employees of other companies are not found.
     */
    private function ensureCurrentCompany(Request $request, Employee $employee): void
    {
        abort_unless($employee->company_id === CurrentCompany::get($request)?->id, 404);
    }
}
