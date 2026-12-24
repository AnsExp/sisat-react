<?php

namespace App\Http\Controllers;

use App\Enums\CompanyCategory;
use App\Http\Requests\CompanyLogoRequest;
use App\Http\Requests\CompanyRequest;
use App\Http\Resources\CiiuResource;
use App\Http\Resources\CompanyResource;
use App\Http\Resources\EmployeeResource;
use App\Http\Resources\PositionResource;
use App\Http\Resources\WorkspaceResource;
use App\Http\Services\AnnualPlanService;
use App\Http\Services\CompanyService;
use App\Models\Ciiu;
use App\Models\Company;
use App\Models\Workspace;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InfoController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function show(Request $request): Response
    {
        $company = CurrentCompany::get();
        $code = trim((string) $request->input('code', ''));

        return Inertia::render('info', [
            'company' => CompanyResource::make(
                $company->load(['ciiu', 'metadata' => fn ($metadata) => $metadata->where('key', Company::CEO_KEY)])->loadCount(['workspaces', 'employees', 'sisatResults'])
            )->resolve(),
            'logo_url' => $this->logoUrl($company),
            'annual_plan' => [
                'year' => AnnualPlanService::year(),
                'category' => CompanyCategory::fromCompany($company)?->label(),
            ],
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
                return EmployeeResource::collection($company->employees()->working()->orderBy('first_name')->get())->resolve();
            }),
        ]);
    }

    public function update(CompanyRequest $request, CompanyService $service)
    {
        $company = CurrentCompany::get($request);
        $service->update($request, $company);

        return to_route('info.show');
    }

    public function updateLogo(CompanyLogoRequest $request)
    {
        $company = CurrentCompany::get($request);
        $logo = $request->file('logo');
        // Not a document: it is shown with a signed URL, so it is not encrypted.
        $filepath = $logo->store('logos', 'local');
        abort_if($filepath === false, 500);

        $company->metadata()->updateOrCreate(
            ['key' => Company::LOGO_KEY],
            ['value' => [
                'filename' => $logo->getClientOriginalName(),
                'filepath' => $filepath,
                'sha256' => sha256($logo->getContent()),
            ]],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Logo de la empresa actualizado.']);

        return to_route('info.show');
    }

    /**
     * The logo is stored in the private disk, so it is served with a signed URL.
     */
    private function logoUrl(Company $company): ?string
    {
        $logo = $company->logo;

        return $logo ? storage()->temporaryUrl($logo['filepath'], now()->addHour()) : null;
    }

    private function ciiusResults(string $code)
    {
        return CiiuResource::collection(Ciiu::searchByCode($code))->resolve();
    }
}
