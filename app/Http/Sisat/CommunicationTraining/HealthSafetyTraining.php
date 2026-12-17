<?php

namespace App\Http\Sisat\CommunicationTraining;

use App\Enums\Month;
use App\Enums\TrainingMode;
use App\Http\Services\TrainingService;
use App\Http\Sisat\ActivityData;
use App\Models\Company;
use App\Models\Document;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\Training;
use App\Modules\ActivityCalculator;
use Illuminate\Support\Collection;
use Inertia\Inertia;

/**
 * Props of the training program page (SISAT 3.b), from the trainings
 * table. Changes are saved by TrainingController.
 */
class HealthSafetyTraining implements ActivityData
{
    public function __construct(private TrainingService $service) {}

    public function data(Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $year = request()->integer('year', now()->year);

        if ($year < 2000 || $year > 2100) {
            $year = now()->year;
        }

        return [
            'year' => $year,
            'suggestions' => Training::SUGGESTIONS,
            'months' => array_map(fn (Month $month) => ['value' => $month->value, 'label' => $month->label()], Month::cases()),
            'modes' => array_map(fn (TrainingMode $mode) => ['value' => $mode->value, 'label' => $mode->label()], TrainingMode::cases()),
            'progress' => Inertia::defer(fn () => ActivityCalculator::calculate($company, $activity)),
            'program' => Inertia::defer(fn () => $this->program($this->service->inYear($company, $year))),
        ];
    }

    /**
     * Trainings of the year and the totals of the executed ones.
     *
     * @param  Collection<int, Training>  $trainings
     * @return array{items: list<array<string, mixed>>, totals: array<string, int>}
     */
    private function program(Collection $trainings): array
    {
        $executed = $trainings->filter->isExecuted();

        return [
            'items' => $trainings->map(fn (Training $training) => $this->item($training))->all(),
            'totals' => [
                'executed' => $executed->count(),
                'due' => $trainings->filter->isDue()->count(),
                'participants' => (int) $executed->sum('participants'),
                'called' => (int) $executed->sum('called'),
                'evaluated' => (int) $executed->sum('evaluated'),
                'approved' => (int) $executed->sum('approved'),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function item(Training $training): array
    {
        return [
            'id' => $training->id,
            'activity' => $training->activity,
            'year' => $training->year,
            'month' => $training->month->value,
            'month_label' => $training->month->label(),
            'called' => $training->called,
            'state' => $training->state(),
            'executed_at' => $training->executed_at?->toDateString(),
            'mode' => $training->mode?->value,
            'mode_label' => $training->mode?->label(),
            'participants' => $training->participants,
            'evaluated' => $training->evaluated,
            'approved' => $training->approved,
            'documents' => $training->documents
                ->sortByDesc('id')
                ->map(fn (Document $document) => ['filename' => $document->filename, 'sha256' => $document->sha256])
                ->values()
                ->all(),
        ];
    }
}
