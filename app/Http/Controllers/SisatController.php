<?php

namespace App\Http\Controllers;

use App\Http\Resources\CompanyResource;
use App\Http\Service\SisatProgressService;
use App\Models\Company;
use Inertia\Inertia;
use Inertia\Response;

class SisatController extends Controller
{
    /**
     * SISAT compliance of the company: global, per module and per activity.
     */
    public function index(Company $company, SisatProgressService $progress): Response
    {
        return Inertia::render('sisat/index', [
            'company' => CompanyResource::make($company->load('ciiu'))->resolve(),
            'compliance' => Inertia::defer(fn () => $progress->build($company)),
        ]);
    }
}
