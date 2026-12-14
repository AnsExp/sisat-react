<?php

namespace App\Support;

use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;

final class CurrentCompany
{
    /**
     * Request attribute where the company is kept, so it is resolved once
     * per request and never leaks into the next one.
     */
    private const ATTRIBUTE = 'current_company';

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

        $companyId = $request->session()->get('current_company_id');

        return self::cache($request, $companyId ? Company::find($companyId) : Company::orderBy('name')->first());
    }

    public static function set(Company $company, ?Request $request = null)
    {
        $request ??= request();
        $request->session()->put('current_company_id', $company->id);
        self::cache($request, $company);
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

    public static function allowed(?Request $request = null)
    {
        $request ??= request();

        return Company::orderBy('name')->get();
    }

    private static function cache(Request $request, ?Company $company): ?Company
    {
        $request->attributes->set(self::ATTRIBUTE, $company);

        return $company;
    }
}
