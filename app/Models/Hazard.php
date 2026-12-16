<?php

namespace App\Models;

use App\Enums\HazardConsequence;
use App\Enums\HazardRiskLevel;
use App\Enums\HazardStatus;
use App\Enums\HazardType;
use App\Enums\Probability;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A hazard of a version of the risk matrix, assessed with the general
 * method of the INSHT. The risk level is computed on every save.
 *
 * @property int $id
 * @property int $risk_matrix_id
 * @property int|null $workspace_id
 * @property int|null $position_id
 * @property string|null $process
 * @property HazardType $hazard_type
 * @property string $risk_factor
 * @property string $description
 * @property int $exposed_workers
 * @property Probability $probability
 * @property HazardConsequence $consequence
 * @property HazardRiskLevel $risk_level
 * @property list<array{type: string, description: string}>|null $controls
 * @property string|null $responsible
 * @property Carbon|null $target_date
 * @property HazardStatus $status
 * @property RiskMatrix $riskMatrix
 * @property Workspace|null $workspace
 * @property Position|null $position
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'risk_matrix_id', 'workspace_id', 'position_id', 'process', 'hazard_type', 'risk_factor', 'description',
    'exposed_workers', 'probability', 'consequence', 'controls', 'responsible', 'target_date', 'status',
])]
class Hazard extends Model
{
    protected function casts(): array
    {
        return [
            'hazard_type' => HazardType::class,
            'probability' => Probability::class,
            'consequence' => HazardConsequence::class,
            'risk_level' => HazardRiskLevel::class,
            'status' => HazardStatus::class,
            'controls' => 'array',
            'target_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Hazard $hazard): void {
            $hazard->risk_level = HazardRiskLevel::assess($hazard->probability, $hazard->consequence);
        });
    }

    public function riskMatrix()
    {
        return $this->belongsTo(RiskMatrix::class);
    }

    public function workspace()
    {
        return $this->belongsTo(Workspace::class);
    }

    public function position()
    {
        return $this->belongsTo(Position::class);
    }
}
