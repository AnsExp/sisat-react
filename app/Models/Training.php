<?php

namespace App\Models;

use App\Enums\Month;
use App\Enums\TrainingMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A training of the yearly program of a company (SISAT 3.b): programmed in
 * a month of a year and, once given, its execution.
 *
 * @property int $id
 * @property int $company_id
 * @property Company $company
 * @property string $activity
 * @property int $year
 * @property Month $month
 * @property TrainingMode|null $mode
 * @property int $called
 * @property int|null $participants
 * @property int|null $evaluated
 * @property int|null $approved
 * @property Carbon|null $executed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'company_id', 'activity', 'year', 'month', 'called', 'participants',
    'evaluated', 'approved', 'executed_at', 'mode',
])]
class Training extends Model
{
    /**
     * Topics offered when programming a training.
     */
    public const SUGGESTIONS = [
        'Inducción en SST',
        'Uso correcto de EPP',
        'Manejo manual de cargas',
        'Riesgo eléctrico',
        'Prevención de riesgos psicosociales',
        'Orden y limpieza',
    ];

    protected function casts()
    {
        return [
            'year' => 'integer',
            'month' => Month::class,
            'mode' => TrainingMode::class,
            'executed_at' => 'date',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function documents()
    {
        return $this->morphToMany(Document::class, 'documentable', 'document_relationships');
    }

    public function isExecuted(): bool
    {
        return $this->executed_at !== null;
    }

    /**
     * Whether its month has already started, so it should be executed.
     */
    public function isDue(): bool
    {
        return sprintf('%04d-%02d', $this->year, $this->month->number()) <= now()->format('Y-m');
    }

    /**
     * "done" when it was executed, "late" when its month arrived without
     * executing it, or "planned".
     */
    public function state(): string
    {
        return match (true) {
            $this->isExecuted() => 'done',
            $this->isDue() => 'late',
            default => 'planned',
        };
    }
}
