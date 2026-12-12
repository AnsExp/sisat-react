<?php

namespace App\Enums;

enum ControlMeasureState: string
{
    case PLANNED = 'planned';
    case IN_PROGRESS = 'in_progress';
    case IMPLEMENTED = 'implemented';

    public function label(): string
    {
        return match ($this) {
            self::PLANNED => 'Planificada',
            self::IN_PROGRESS => 'En curso',
            self::IMPLEMENTED => 'Implementada',
        };
    }
}
