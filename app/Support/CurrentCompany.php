<?php

namespace App\Support;

use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;

final class CurrentCompany
{
    private static ?Company $resolved = null;

    private static bool $wasResolved = false;

    public static function get(?Request $request = null): ?Company
    {
        if (self::$wasResolved) {
            return self::$resolved;
        }

        $request ??= request();
        $user = $request->user();

        if (! $user instanceof User) {
            return self::cache(null);
        }

        $companyId = $request->session()->get('current_company_id');

        return self::cache($companyId ? Company::find($companyId) : Company::orderBy('name')->first());
    }

    public static function set(Company $company, ?Request $request = null)
    {
        $request ??= request();
        $request->session()->put('current_company_id', $company->id);
        self::cache($company);
    }

    public static function allowed(?Request $request = null)
    {
        $request ??= request();

        return Company::orderBy('name')->get();
    }

    private static function cache(?Company $company)
    {
        self::$resolved = $company;
        self::$wasResolved = true;

        return $company;
    }
}
