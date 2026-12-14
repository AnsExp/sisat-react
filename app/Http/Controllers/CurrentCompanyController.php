<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Support\CurrentCompany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CurrentCompanyController extends Controller
{
    /**
     * Switch the company the user is working on in this session.
     */
    public function __invoke(Request $request, Company $company): RedirectResponse
    {
        // 404, not 403: the user must not learn that the company exists.
        abort_unless(CurrentCompany::isAllowed($company, $request), 404);

        CurrentCompany::set($company, $request);

        return back();
    }
}
