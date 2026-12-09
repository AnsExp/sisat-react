<?php

namespace App\Http\Controllers;

use App\Http\Resources\CIIUResource;
use App\Http\Resources\CompanyResource;
use App\Http\Service\SisatProgressService;
use App\Models\Ciiu;
use App\Models\Company;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SisatController extends Controller
{
    /**
     * SISAT compliance of the company: global, per module and per activity.
     */
    public function index(Request $request)
    {
        $code = trim((string) $request->input('code', ''));

        return Inertia::render('sisat/index', [
            'companies' => Inertia::defer(fn () => CompanyResource::collection(
                Company::query()
                    ->with('ciiu')
                    ->withCount('employees')
                    ->orderBy('name')
                    ->paginate(perPage: config('app.page_limit'), pageName: 'companies_page')
                    ->withQueryString()
            )),
            'ciius' => Inertia::optional(function () use ($code) {
                return $this->ciiusResults($code);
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

    /**
     * SISAT compliance of the company: global, per module and per activity.
     */
    public function show(Company $company, SisatProgressService $progress): Response
    {
        return Inertia::render('sisat/show', [
            'company' => CompanyResource::make($company->load('ciiu'))->resolve(),
            'compliance' => Inertia::defer(fn () => $progress->build($company)),
        ]);
    }
}
