<?php

namespace App\Http\Controllers;

use App\Http\Resources\CIIUResource;
use App\Http\Resources\CompanyResource;
use App\Http\Service\SisatProgressService;
use App\Http\Sisat\SisatActivityData;
use App\Http\Sisat\SisatModuleData;
use App\Models\Ciiu;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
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

    /**
     * Page of a SISAT module of the company, when the module has one in
     * resources/js/pages/sisat/modules/{module}.tsx.
     */
    public function module(Company $company, SisatModule $module): Response
    {
        if (is_file(resource_path("js/pages/sisat/modules/{$module->slug}.tsx"))) {
            return Inertia::render("sisat/modules/{$module->slug}", SisatModuleData::data($company, $module));
        }

        abort(404);
    }

    /**
     * Page of a SISAT activity of the company, when the activity has one in
     * resources/js/pages/sisat/modules/{module}/{activity}.tsx.
     */
    public function activity(Company $company, SisatModule $module, SisatActivity $activity): Response
    {
        abort_unless($activity->sisat_module_id === $module->id, 404);

        if (is_file(resource_path("js/pages/sisat/modules/{$module->slug}/{$activity->slug}.tsx"))) {
            return Inertia::render("sisat/modules/{$module->slug}/{$activity->slug}", SisatActivityData::data($company, $module, $activity));
        }

        abort(404);
    }

    public function result() {}
}
