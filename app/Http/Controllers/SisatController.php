<?php

namespace App\Http\Controllers;

use App\Http\Requests\SisatRequest;
use App\Http\Resources\CiiuResource;
use App\Http\Resources\CompanyResource;
use App\Http\Services\AnnualPlanService;
use App\Http\Services\SisatProgressService;
use App\Http\Services\SisatService;
use App\Http\Sisat\SisatActivityData;
use App\Http\Sisat\SisatModuleData;
use App\Models\Ciiu;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Support\CurrentCompany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SisatController extends Controller
{
    public function __construct(private SisatService $service) {}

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

        return CiiuResource::collection(
            Ciiu::query()
                ->whereLike('code', "%{$code}%")
                ->limit(20)
                ->get()
        )->resolve();
    }

    /**
     * SISAT compliance of the company: global, per module and per activity.
     */
    public function show(Request $request, SisatProgressService $progress): Response
    {
        return Inertia::render('sisat/show', [
            'annual_plan' => AnnualPlanService::summary(CurrentCompany::get($request)),
            'compliance' => Inertia::defer(fn () => $progress->build(CurrentCompany::get(), $request->user())),
        ]);
    }

    /**
     * Page of a SISAT module of the company, when the module has one in
     * resources/js/pages/sisat/modules/{module}.tsx.
     */
    public function module(SisatModule $module)
    {
        // if (is_file(resource_path("js/pages/sisat/modules/{$module->slug}.tsx"))) {
        //     return Inertia::render("sisat/modules/{$module->slug}", SisatModuleData::data(CurrentCompany::get(), $module));
        // }

        // abort(404);
        return to_route('sisat.show');
    }

    /**
     * Page of a SISAT activity of the company, when the activity has one in
     * resources/js/pages/sisat/modules/{module}/{activity}.tsx. Forbidden for
     * the staff that is neither in charge of it nor supports it.
     */
    public function activity(Request $request, SisatModule $module, SisatActivity $activity): Response
    {
        abort_unless($activity->sisat_module_id === $module->id, 404);
        abort_unless($activity->viewableBy($request->user()), 403);

        if (is_file(resource_path("js/pages/sisat/modules/{$module->slug}/{$activity->slug}.tsx"))) {
            return Inertia::render("sisat/modules/{$module->slug}/{$activity->slug}", SisatActivityData::data(CurrentCompany::get(), $module, $activity));
        }

        abort(404);
    }

    /**
     * Stores the result of a SISAT activity of the company. SisatRequest checks
     * that the activity belongs to the module and validates with its rules.
     */
    public function result(SisatRequest $request, SisatModule $module, SisatActivity $activity): RedirectResponse
    {
        $this->service->store(CurrentCompany::get($request), $module, $activity, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Resultado de {$activity->name} guardado."]);

        return back(fallback: route('sisat.activity', [$module, $activity]));
    }
}
