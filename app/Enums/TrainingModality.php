<?php

namespace App\Enums;

enum TrainingModality: string
{
    case INTERNAL = 'internal';
    case EXTERNAL = 'external';

    public function label(): string
    {
        return match ($this) {
            self::INTERNAL => 'Interna',
            self::EXTERNAL => 'Externa',
        };
    }
}
