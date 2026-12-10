<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompanyRequest;
use App\Http\Resources\CIIUResource;
use App\Http\Resources\CompanyResource;
use App\Http\Resources\EmployeeResource;
use App\Http\Resources\PositionResource;
use App\Http\Resources\WorkspaceResource;
use App\Http\Services\CompanyService;
use App\Models\Ciiu;
use App\Models\Company;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CompanyController extends Controller
{
    public function __construct(private CompanyService $service) {}

    /**
     * Display a listing of the resource.
     *
     * The companies are deferred: the page renders first and the table is
     * loaded (and later paginated) through partial reloads of this prop only.
     */
    public function index(Request $request)
    {
        $code = trim((string) $request->input('code', ''));

        return Inertia::render('companies/index', [
            'companies' => Inertia::defer(fn () => CompanyResource::collection(
                Company::query()
                    ->with('ciiu')
                    ->withCount('employees')
                    ->orderBy('name')
                    ->paginate(perPage: config('app.page_limit'), pageName: 'companies_page')
                    ->withQueryString()
            )),
            'ciius' => Inertia::optional(function () use ($code) {
                return $this->ciiusResults($code);
            }),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CompanyRequest $request)
    {
        $company = $this->service->store($request);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Empresa {$company->name} creada."]);

        return to_route('companies.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Company $company, Request $request)
    {
        $code = trim((string) $request->input('code', ''));

        return Inertia::render('companies/show', [
            'company' => CompanyResource::make(
                $company->load('ciiu')->loadCount(['workspaces', 'employees', 'sisatResults'])
            )->resolve(),
            'ciius' => Inertia::optional(function () use ($code) {
                return $this->ciiusResults($code);
            }),
            'workspaces' => Inertia::optional(function () use ($company) {
                return WorkspaceResource::collection($company->workspaces()->orderBy('first_name')->get())->resolve();
            }),
            'position' => Inertia::optional(function () use ($request) {
                return PositionResource::collection(Workspace::find($request->input('worskpace_id'))->positions()->orderBy('name')->get())->resolve();
            }),
            'employees' => Inertia::optional(function () use ($company) {
                return EmployeeResource::collection($company->employees()->orderBy('first_name')->get())->resolve();
            }),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(CompanyRequest $request, Company $company)
    {
        $company = $this->service->update($request, $company);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Empresa {$company->name} actualizada."]);

        return to_route('companies.show', $company);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Company $company)
    {
        $company->delete();

        return to_route('companies.index');
    }

    private function ciiusResults(string $code)
    {
        if ($code === '') {
            return [];
        }

        return CIIUResource::collection(
            Ciiu::query()
                ->whereLike('code', "%{$code}%")
                ->limit(20)
                ->get()
        )->resolve();
    }
}
