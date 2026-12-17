<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property User $user
 * @property string $id_card
 * @property string $professional_code
 * @property string $specialty
 * @property string $phone
 * @property string $email
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'id_card', 'professional_code', 'specialty', 'phone', 'email'])]
class Doctor extends Model
{
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
