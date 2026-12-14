<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompanyLogoRequest;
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
                $company->load('ciiu')->loadCount(['workspaces', 'employees', 'sisatResults'])
            )->resolve(),
            'logo_url' => $this->logoUrl($company),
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

    public function update(CompanyRequest $request, CompanyService $service)
    {
        $company = CurrentCompany::get($request);
        $service->update($request, $company);

        return to_route('info.show');
    }

    public function updateLogo(CompanyLogoRequest $request)
    {
        $company = CurrentCompany::get($request);
        $company->metadata()->updateOrCreate(
            ['key' => Company::LOGO_KEY],
            ['value' => store_document($request->file('logo'))],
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
