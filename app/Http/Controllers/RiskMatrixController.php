<?php

namespace App\Http\Controllers;

use App\Enums\ControlType;
use App\Enums\HazardConsequence;
use App\Enums\HazardRiskLevel;
use App\Enums\HazardStatus;
use App\Enums\HazardType;
use App\Enums\Probability;
use App\Http\Requests\HazardRequest;
use App\Http\Requests\RiskMatrixRequest;
use App\Http\Resources\RiskMatrixResource;
use App\Http\Services\RiskMatrixService;
use App\Models\Company;
use App\Models\Hazard;
use App\Models\RiskMatrix;
use App\Models\Workspace;
use App\Support\CurrentCompany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Risk matrix of the current company (general method of the INSHT), by
 * versions. Only the latest version is edited.
 */
class RiskMatrixController extends Controller
{
    public function __construct(private readonly RiskMatrixService $service) {}

    /**
     * The versions of the matrix, the latest first, with their hazards by
     * risk level.
     */
    public function index(Request $request): Response
    {
        $company = CurrentCompany::get($request);
        $latest = RiskMatrix::latestOf($company);

        $matrices = $company->riskMatrices()
            ->withCount('hazards')
            ->orderByDesc('evaluated_on')
            ->orderByDesc('id')
            ->get();

        $levels = Hazard::query()
            ->whereIn('risk_matrix_id', $matrices->modelKeys())
            ->selectRaw('risk_matrix_id, risk_level, count(*) as total')
            ->groupBy('risk_matrix_id', 'risk_level')
            ->get()
            ->groupBy('risk_matrix_id');

        return Inertia::render('risk_matrices/index', [
            'matrices' => $matrices->map(fn (RiskMatrix $matrix) => [
                ...RiskMatrixResource::make($matrix)->resolve(),
                'is_latest' => $latest?->is($matrix) ?? false,
                'levels' => collect(HazardRiskLevel::cases())->mapWithKeys(fn (HazardRiskLevel $level) => [
                    $level->value => (int) ($levels->get($matrix->id)?->firstWhere('risk_level', $level)?->total ?? 0),
                ]),
            ]),
            'levels' => HazardRiskLevel::options(),
        ]);
    }

    public function store(RiskMatrixRequest $request): RedirectResponse
    {
        $matrix = $this->service->store(CurrentCompany::get($request), $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Versión {$matrix->version} creada."]);

        return to_route('risk-matrices.show', $matrix);
    }

    /**
     * A version of the matrix with its hazards, the highest risk first.
     */
    public function show(Request $request, RiskMatrix $riskMatrix): Response
    {
        $company = CurrentCompany::get($request);
        $this->ensureCurrentCompany($company, $riskMatrix);

        $riskMatrix->load(['hazards' => fn ($query) => $query->with(['workspace', 'position'])->orderBy('id')]);
        $order = array_flip(array_map(fn (HazardRiskLevel $level) => $level->value, HazardRiskLevel::cases()));
        $riskMatrix->setRelation('hazards', $riskMatrix->hazards
            ->sortBy([
                fn (Hazard $a, Hazard $b) => $order[$b->risk_level->value] <=> $order[$a->risk_level->value],
                fn (Hazard $a, Hazard $b) => $a->id <=> $b->id,
            ])
            ->values());

        return Inertia::render('risk_matrices/show', [
            'matrix' => [
                ...RiskMatrixResource::make($riskMatrix)->resolve(),
                'is_latest' => $riskMatrix->isLatest(),
            ],
            'workspaces' => $company->workspaces()
                ->with(['positions' => fn ($query) => $query->orderBy('name')])
                ->orderBy('name')
                ->get()
                ->map(fn (Workspace $workspace) => [
                    'id' => $workspace->id,
                    'name' => $workspace->name,
                    'positions' => $workspace->positions->map(fn ($position) => ['id' => $position->id, 'name' => $position->name]),
                ]),
            'options' => [
                'hazard_types' => HazardType::options(),
                'probabilities' => Probability::options(),
                'consequences' => HazardConsequence::options(),
                'levels' => HazardRiskLevel::options(),
                'controls' => ControlType::options(),
                'statuses' => HazardStatus::options(),
            ],
        ]);
    }

    public function update(RiskMatrixRequest $request, RiskMatrix $riskMatrix): RedirectResponse
    {
        $this->ensureEditable($request, $riskMatrix);

        $this->service->update($riskMatrix, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Matriz actualizada.']);

        return to_route('risk-matrices.show', $riskMatrix);
    }

    public function storeHazard(HazardRequest $request, RiskMatrix $riskMatrix): RedirectResponse
    {
        $this->ensureEditable($request, $riskMatrix);

        $hazard = $this->service->storeHazard($riskMatrix, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Peligro registrado: riesgo {$hazard->risk_level->label()}."]);

        return to_route('risk-matrices.show', $riskMatrix);
    }

    public function updateHazard(HazardRequest $request, RiskMatrix $riskMatrix, Hazard $hazard): RedirectResponse
    {
        $this->ensureEditable($request, $riskMatrix);

        $hazard = $this->service->updateHazard($hazard, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Peligro actualizado: riesgo {$hazard->risk_level->label()}."]);

        return to_route('risk-matrices.show', $riskMatrix);
    }

    public function destroyHazard(Request $request, RiskMatrix $riskMatrix, Hazard $hazard): RedirectResponse
    {
        $this->ensureEditable($request, $riskMatrix);

        $hazard->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Peligro eliminado.']);

        return to_route('risk-matrices.show', $riskMatrix);
    }

    /**
     * Matrices of other companies do not exist for the user.
     */
    private function ensureCurrentCompany(?Company $company, RiskMatrix $matrix): void
    {
        abort_unless($company !== null && $matrix->company_id === $company->id, 404);
    }

    /**
     * Only the latest version of the matrix of the current company changes:
     * the previous ones are the record of past evaluations.
     */
    private function ensureEditable(Request $request, RiskMatrix $matrix): void
    {
        $this->ensureCurrentCompany(CurrentCompany::get($request), $matrix);

        abort_unless($matrix->isLatest(), 403, 'Solo se puede modificar la versión vigente de la matriz.');
    }
}
