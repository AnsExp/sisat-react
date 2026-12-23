<?php

namespace App\Models;

use App\Enums\MedicalKitMovementType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A line of the kardex of a medical kit. The quantity has a sign (positive
 * comes in, negative goes out), so the stock is the sum of the movements.
 * Movements are never edited nor deleted: a mistake is corrected with an
 * adjustment.
 *
 * @property int $id
 * @property int $medical_kit_id
 * @property int|null $user_id null when the user was deleted, or for seeded data
 * @property MedicalKitMovementType $type
 * @property int $quantity
 * @property int $balance stock left after the movement
 * @property string|null $notes
 * @property MedicalKit $medicalKit
 * @property User|null $user
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['medical_kit_id', 'user_id', 'type', 'quantity', 'balance', 'notes'])]
class MedicalKitMovement extends Model
{
    protected function casts(): array
    {
        return [
            'type' => MedicalKitMovementType::class,
            'quantity' => 'integer',
            'balance' => 'integer',
        ];
    }

    public function medicalKit()
    {
        return $this->belongsTo(MedicalKit::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
