<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompanyRequest;
use App\Http\Resources\CiiuResource;
use App\Http\Resources\CompanyResource;
use App\Http\Services\CompanyService;
use App\Models\Ciiu;
use App\Models\Company;
use App\Support\CurrentCompany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CompanyController extends Controller
{
    public function __construct(private CompanyService $service) {}

    /**
     * Display a listing of the resource.
     *
     * The companies are deferred: the page renders first and the table is
     * loaded (and later paginated) through partial reloads of this prop only.
     * The CIIU codes are only sent when the company form searches them.
     */
    public function index(Request $request): Response
    {
        $code = trim((string) $request->input('code', ''));

        return Inertia::render('companies/index', [
            'companies' => Inertia::defer(fn () => CompanyResource::collection(
                Company::query()
                    ->with('ciiu')
                    ->withCeo()
                    ->withCount('employees')
                    ->orderBy('name')
                    ->paginate(perPage: config('app.page_limit'), pageName: 'companies_page')
                    ->withQueryString()
            )),
            'ciius' => Inertia::optional(fn () => CiiuResource::collection(Ciiu::searchByCode($code))->resolve()),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CompanyRequest $request): RedirectResponse
    {
        $company = $this->service->store($request);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Empresa {$company->name} creada."]);

        return to_route('companies.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Company $company): RedirectResponse
    {
        abort_unless(CurrentCompany::isAllowed($company, $request), 404);

        CurrentCompany::set($company, $request);

        return to_route('info.show');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(CompanyRequest $request, Company $company): RedirectResponse
    {
        $company = $this->service->update($request, $company);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Empresa {$company->name} actualizada."]);

        return back(fallback: route('companies.index'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Company $company): RedirectResponse
    {
        $this->service->destroy($company);
        CurrentCompany::forget($company, $request);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Empresa {$company->name} eliminada."]);

        return to_route('companies.index');
    }
}
