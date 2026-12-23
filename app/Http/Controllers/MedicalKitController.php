<?php

namespace App\Http\Controllers;

use App\Enums\MedicalKitMovementType;
use App\Http\Requests\MedicalKitMovementRequest;
use App\Http\Requests\MedicalKitRequest;
use App\Http\Resources\MedicalKitMovementResource;
use App\Http\Resources\MedicalKitResource;
use App\Http\Services\MedicalKitService;
use App\Models\MedicalKit;
use App\Support\CurrentCompany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Medications of the current company, their stock and their kardex.
 */
class MedicalKitController extends Controller
{
    public function __construct(private MedicalKitService $service) {}

    /**
     * Medications of the company by name (?search=&low_stock=1).
     */
    public function index(Request $request): Response
    {
        $company = CurrentCompany::get($request);
        $search = Str::limit($request->string('search')->squish()->toString(), 100, '') ?: null;
        $onlyLowStock = $request->boolean('low_stock');

        return Inertia::render('medical-kits/index', [
            'filters' => ['search' => $search, 'low_stock' => $onlyLowStock],
            'lowStockCount' => $company->medicalKits()->lowStock()->count(),
            'kits' => MedicalKitResource::collection(
                $company->medicalKits()
                    ->search($search)
                    ->when($onlyLowStock, fn ($query) => $query->lowStock())
                    ->orderBy('medication')
                    ->orderBy('presentation')
                    ->orderBy('id')
                    ->paginate(config('app.page_limit'))
                    ->withQueryString()
            ),
        ]);
    }

    public function store(MedicalKitRequest $request): RedirectResponse
    {
        $kit = $this->service->store(
            CurrentCompany::get($request),
            $request->kitAttributes(),
            $request->integer('stock'),
            $request->user(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$kit->medication} registrado en el botiquín."]);

        return back();
    }

    /**
     * Kardex of a medication, the latest movement first.
     */
    public function show(Request $request, MedicalKit $medicalKit): Response
    {
        $this->ensureOwnKit($request, $medicalKit);

        return Inertia::render('medical-kits/show', [
            'kit' => MedicalKitResource::make($medicalKit)->resolve(),
            'movements' => MedicalKitMovementResource::collection(
                $medicalKit->movements()
                    ->with('user')
                    ->orderByDesc('id')
                    ->paginate(config('app.page_limit'))
                    ->withQueryString()
            ),
        ]);
    }

    public function update(MedicalKitRequest $request, MedicalKit $medicalKit): RedirectResponse
    {
        $this->ensureOwnKit($request, $medicalKit);
        $medicalKit->update($request->kitAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$medicalKit->medication} actualizado."]);

        return back();
    }

    public function storeMovement(MedicalKitMovementRequest $request, MedicalKit $medicalKit): RedirectResponse
    {
        $this->ensureOwnKit($request, $medicalKit);

        $arguments = [$medicalKit, $request->integer('quantity'), $request->validated('notes'), $request->user()];
        $type = $request->enum('type', MedicalKitMovementType::class);

        match ($type) {
            MedicalKitMovementType::INCOME => $this->service->income(...$arguments),
            MedicalKitMovementType::DISCHARGE => $this->service->discharge(...$arguments),
            MedicalKitMovementType::ADJUSTMENT => $this->service->adjust(...$arguments),
        };

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$type->label()} de {$medicalKit->medication} registrado. Stock: {$medicalKit->stock}."]);

        return back();
    }

    /**
     * A medication of another company does not exist for this one.
     */
    private function ensureOwnKit(Request $request, MedicalKit $kit): void
    {
        abort_unless($kit->company_id === CurrentCompany::get($request)?->id, 404);
    }
}
