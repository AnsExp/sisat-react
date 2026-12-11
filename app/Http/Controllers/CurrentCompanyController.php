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
        abort_unless(CurrentCompany::allowed($request)->contains($company), 403);

        CurrentCompany::set($company, $request);

        return back();
    }
}
