<?php

namespace App\Support;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The company the user works on. A user can only work on the companies
 * where they have a role (all of them for a super admin).
 */
final class CurrentCompany
{
    /**
     * Request attribute where the company is kept, so it is resolved once
     * per request and never leaks into the next one.
     */
    private const ATTRIBUTE = 'current_company';

    /**
     * The company selected in the session when the user still has access to
     * it; otherwise the first allowed company by name. Null when the user
     * has no company.
     */
    public static function get(?Request $request = null): ?Company
    {
        $request ??= request();

        if ($request->attributes->has(self::ATTRIBUTE)) {
            return $request->attributes->get(self::ATTRIBUTE);
        }

        $user = $request->user();

        if (! $user instanceof User) {
            return self::cache($request, null);
        }

        $companyId = $request->hasSession() ? $request->session()->get('current_company_id') : null;
        $company = $companyId ? self::allowedQuery($user)->whereKey($companyId)->first() : null;

        return self::cache($request, $company ?? self::allowedQuery($user)->orderBy('name')->first());
    }

    /**
     * Works on the given company from now on. The roles already loaded
     * belong to the previous company, so they are loaded again when needed.
     */
    public static function set(Company $company, ?Request $request = null): void
    {
        $request ??= request();
        $request->session()->put('current_company_id', $company->id);
        self::cache($request, $company);

        $request->user()?->unsetRelation('roles')->unsetRelation('permissions');
    }

    /**
     * Stops using the given company as the current one (e.g. it was
     * deleted), so the next request falls back to the first company.
     */
    public static function forget(Company $company, ?Request $request = null): void
    {
        $request ??= request();

        if ($request->session()->get('current_company_id') === $company->id) {
            $request->session()->forget('current_company_id');
        }

        $request->attributes->remove(self::ATTRIBUTE);
    }

    /**
     * The companies the user can work on, by name.
     *
     * @return Collection<int, Company>
     */
    public static function allowed(?Request $request = null): Collection
    {
        $user = ($request ?? request())->user();

        if (! $user instanceof User) {
            return new Collection;
        }

        return self::allowedQuery($user)->orderBy('name')->get();
    }

    /**
     * Whether the user can work on the given company.
     */
    public static function isAllowed(Company $company, ?Request $request = null): bool
    {
        $user = ($request ?? request())->user();

        return $user instanceof User && self::allowedQuery($user)->whereKey($company->id)->exists();
    }

    /**
     * Companies where the user has a role. The role table is read directly
     * because the Spatie relations are limited to the current company.
     *
     * @return Builder<Company>
     */
    private static function allowedQuery(User $user): Builder
    {
        if ($user->isSuperAdmin()) {
            return Company::query();
        }

        return Company::query()->whereIn('id', DB::table(config('permission.table_names.model_has_roles'))
            ->where('model_type', $user->getMorphClass())
            ->where(config('permission.column_names.model_morph_key'), $user->getKey())
            ->select(config('permission.column_names.team_foreign_key')));
    }

    private static function cache(Request $request, ?Company $company): ?Company
    {
        $request->attributes->set(self::ATTRIBUTE, $company);

        return $company;
    }
}
