<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $level
 * @property string $code
 * @property string $title
 * @property string $definition
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['code', 'title', 'definition', 'level'])]
#[Table(name: 'ciuos')]
class Ciuo extends Model
{
    public function employees()
    {
        return $this->hasMany(Employee::class);
    }
}
