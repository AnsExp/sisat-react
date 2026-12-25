<?php

namespace App\Http\Controllers;

use App\Http\Services\DashboardService;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Overview of the current company. The numbers take a while (the SISAT
     * progress checks every activity), so they arrive after the page.
     */
    public function __invoke(Request $request, DashboardService $dashboard): Response
    {
        $company = CurrentCompany::get($request);

        return Inertia::render('dashboard', [
            'selectedCompanyId' => $company?->id,
            'stats' => Inertia::defer(fn () => $dashboard->build($company, $request->user())),
        ]);
    }
}
