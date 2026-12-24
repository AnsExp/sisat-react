<?php

namespace App\Http\Controllers;

use App\Enums\DispensaryCareDisposition;
use App\Enums\DispensaryCareType;
use App\Http\Requests\DispensaryCareFiltersRequest;
use App\Http\Requests\DispensaryCareRequest;
use App\Http\Resources\DispensaryCareResource;
use App\Http\Resources\EmployeeResource;
use App\Http\Resources\MedicalKitResource;
use App\Http\Services\DispensaryCareService;
use App\Http\Services\DispensaryDashboardService;
use App\Models\Company;
use App\Models\DispensaryCare;
use App\Models\Employee;
use App\Support\CurrentCompany;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\OptionalProp;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Cares given in the dispensary to the employees of the current company.
 */
class DispensaryCareController extends Controller
{
    /**
     * Most employees offered by the search of the register form.
     */
    private const EMPLOYEE_OPTIONS_LIMIT = 20;

    public function __construct(private DispensaryCareService $service) {}

    /**
     * Cares of the company, the latest first, with the filters applied.
     */
    public function index(DispensaryCareFiltersRequest $request): Response
    {
        $company = CurrentCompany::get($request);
        $filters = $request->filters();

        return Inertia::render('dispensary/index', [
            'filters' => $filters,
            'types' => $this->options(DispensaryCareType::cases()),
            'dispositions' => $this->options(DispensaryCareDisposition::cases()),
            'employeeOptions' => $this->employeeOptions($request, $company),
            'kits' => fn () => MedicalKitResource::collection(
                $company->medicalKits()->orderBy('medication')->orderBy('presentation')->orderBy('id')->get()
            )->resolve(),
            'cares' => DispensaryCareResource::collection(
                DispensaryCare::query()
                    ->whereHas('employee', fn (Builder $query) => $query
                        ->where('company_id', $company->id)
                        ->search($filters['search']))
                    ->when($filters['type'], fn (Builder $query, string $type) => $query->where('type', $type))
                    ->when($filters['from'], fn (Builder $query, string $from) => $query->whereDate('date', '>=', $from))
                    ->when($filters['to'], fn (Builder $query, string $to) => $query->whereDate('date', '<=', $to))
                    ->with(['employee.workspace', 'employee.position', 'cie', 'vitalSigns'])
                    ->orderByDesc('date')
                    ->orderByDesc('id')
                    ->paginate(config('app.page_limit'))
                    ->withQueryString()
            ),
        ]);
    }

    /**
     * What the dispensary attended in a period (?from=&to=).
     */
    public function dashboard(DispensaryCareFiltersRequest $request, DispensaryDashboardService $dashboard): Response
    {
        $company = CurrentCompany::get($request);
        $period = $request->period();

        return Inertia::render('dispensary/dashboard', [
            'period' => [
                'from' => $period['from']->toDateString(),
                'to' => $period['to']->toDateString(),
            ],
            'stats' => Inertia::defer(fn () => $dashboard->build($company, $period['from'], $period['to'])),
        ]);
    }

    /**
     * The dashboard of a period (?from=&to=) as a PDF, without the names of
     * the employees.
     */
    public function dashboardPdf(DispensaryCareFiltersRequest $request, DispensaryDashboardService $dashboard): StreamedResponse
    {
        $company = CurrentCompany::get($request)->loadMissing('ciiu');
        $period = $request->period();

        return download_pdf('documents.dispensary-dashboard', [
            'company' => $company,
            'period' => $period,
            'stats' => Arr::except($dashboard->build($company, $period['from'], $period['to']), 'employees'),
            'issuedBy' => $request->user()->name,
            'issuedAt' => now('America/Guayaquil'),
        ], "dispensario-{$company->slug}-{$period['from']->toDateString()}-{$period['to']->toDateString()}.pdf");
    }

    public function store(DispensaryCareRequest $request, Employee $employee): RedirectResponse
    {
        $this->ensureCurrentCompany($request, $employee);
        $this->service->store($employee, $request->careAttributes(), $request->vitalSigns(), $request->medications(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Atención registrada.']);

        return back();
    }

    public function update(DispensaryCareRequest $request, DispensaryCare $dispensaryCare): RedirectResponse
    {
        $this->ensureCurrentCompany($request, $dispensaryCare->employee);
        $this->service->update($dispensaryCare, $request->careAttributes(), $request->vitalSigns(), $request->medications(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Atención actualizada.']);

        return back();
    }

    public function destroy(Request $request, DispensaryCare $dispensaryCare): RedirectResponse
    {
        $this->ensureCurrentCompany($request, $dispensaryCare->employee);
        $this->service->destroy($dispensaryCare, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Atención eliminada.']);

        return back();
    }

    /**
     * @param  list<DispensaryCareType|DispensaryCareDisposition>  $cases
     * @return list<array{value: string, label: string}>
     */
    private function options(array $cases): array
    {
        return array_map(fn (BackedEnum $case) => ['value' => $case->value, 'label' => $case->label()], $cases);
    }

    /**
     * Working employees of the company matching the `employee` query, for the
     * register form; only sent when the form asks for them.
     */
    private function employeeOptions(Request $request, Company $company): OptionalProp
    {
        return Inertia::optional(function () use ($request, $company) {
            $term = $request->string('employee')->trim()->value();

            return $term === '' ? [] : EmployeeResource::collection(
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
     * The employees of other companies, and their cares, are not found.
     */
    private function ensureCurrentCompany(Request $request, Employee $employee): void
    {
        abort_unless($employee->company_id === CurrentCompany::get($request)?->id, 404);
    }
}
