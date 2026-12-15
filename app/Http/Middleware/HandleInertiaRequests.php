<?php

namespace App\Http\Middleware;

use App\Http\Resources\CompanyResource;
use App\Models\User;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                'permissions' => $this->permissions($request),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'currentCompany' => ($company = CurrentCompany::get())
            ? CompanyResource::make($company->load('ciiu'))
                ->resolve() : null,
            'allowedCompanies' => CompanyResource::collection(CurrentCompany::allowed())->resolve(),
        ];
    }

    /**
     * Permissions of the user in the current company, so the views show only
     * what the user can do. They are computed again on every visit, so they
     * change when the user switches company.
     *
     * The company is not passed here because Spatie filters by it on its own:
     *
     *   getAllPermissions()
     *     → permissions of the roles from $user->roles()
     *     → roles() only reads the roles whose company_id is
     *       getPermissionsTeamId() ('teams' => true in config/permission.php)
     *     → getPermissionsTeamId() asks our CompanyTeamResolver
     *       ('team_resolver' in config/permission.php)
     *     → CompanyTeamResolver returns CurrentCompany::get()->id
     *
     * So a user who is monitor in company A and medical in company B gets
     * only the monitor permissions while working on A. Spatie keeps the roles
     * it loaded for the rest of the request: code that switches company in
     * the middle of a request must call $user->unsetRelation('roles'), as
     * CurrentCompany::set() does.
     *
     * The super admin has no roles, and getAllPermissions() reads the
     * database without going through Gate::before, so they get the whole
     * dictionary instead.
     *
     * @return list<string>
     */
    private function permissions(Request $request): array
    {
        if (CurrentCompany::get($request) === null) {
            return [];
        }

        $user = $request->user();

        if (! $user instanceof User) {
            return [];
        }

        if ($user->isSuperAdmin()) {
            return config('segsa_permission');
        }

        return $user->getAllPermissions()->pluck('name')->values()->all();
    }
}
