<?php

namespace App\Http\Controllers;

use App\Http\Resources\CIIUResource;
use App\Http\Resources\CompanyResource;
use App\Http\Resources\EmployeeResource;
use App\Http\Resources\PositionResource;
use App\Http\Resources\WorkspaceResource;
use App\Models\Ciiu;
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
    public function __invoke(Request $request): Response
    {
        $company = CurrentCompany::get();
        $code = trim((string) $request->input('code', ''));

        return Inertia::render('info', [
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
