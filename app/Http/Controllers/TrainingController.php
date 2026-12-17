<?php

namespace App\Http\Controllers;

use App\Http\Requests\TrainingExecutionRequest;
use App\Http\Requests\TrainingRequest;
use App\Http\Services\TrainingService;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\Training;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Training program of the current company. The page is the SISAT activity
 * "health-safety-training" (App\Http\Sisat\CommunicationTraining\HealthSafetyTraining);
 * this controller saves its changes.
 */
class TrainingController extends Controller
{
    public const MODULE = 'communication-training';

    public const ACTIVITY = 'health-safety-training';

    public function __construct(private TrainingService $service) {}

    /**
     * Shortcut of the sidebar: the page of the activity.
     */
    public function index()
    {
        return to_route('sisat.activity', [SisatModule::findBySlug(self::MODULE), SisatActivity::findBySlug(self::ACTIVITY)]);
    }

    public function store(TrainingRequest $request)
    {
        $training = $this->service->store(CurrentCompany::get($request), $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Capacitación «{$training->activity}» programada."]);

        return back();
    }

    public function update(TrainingRequest $request, Training $training)
    {
        $this->authorizeTraining($request, $training);
        $this->service->update($training, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Capacitación «{$training->activity}» actualizada."]);

        return back();
    }

    public function execute(TrainingExecutionRequest $request, Training $training)
    {
        $this->authorizeTraining($request, $training);
        $this->service->execute($training, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Ejecución de «{$training->activity}» registrada."]);

        return back();
    }

    public function destroy(Request $request, Training $training)
    {
        $this->authorizeTraining($request, $training);
        $this->service->destroy($training);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Capacitación «{$training->activity}» eliminada."]);

        return back();
    }

    /**
     * A training of another company does not exist for this one.
     */
    private function authorizeTraining(Request $request, Training $training): void
    {
        abort_unless($training->company_id === CurrentCompany::get($request)?->id, 404);
    }
}
