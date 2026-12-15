<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $workspace_id
 * @property string $process
 * @property string $type_hazard
 * @property string $risk_factor
 * @property string $description
 * @property int $position_id
 * @property int $workers_affected
 * @property string $probability
 * @property string $consequences
 * @property array $controls
 * @property Workspace $workspace
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['workspace_id', 'process', 'type_hazard', 'risk_factor', 'description', 'position_id', 'workers_affected', 'probability', 'consequences', 'controls'])]
class RiskMatrix extends Model
{
    protected function casts()
    {
        return [
            'controls' => 'array',
        ];
    }
}
