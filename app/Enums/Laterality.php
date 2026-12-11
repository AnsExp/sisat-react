<?php

namespace App\Enums;

enum Laterality: string
{
    case RIGHT = 'right';
    case LEFT = 'left';
    case BOTH = 'both';

    public function label(): string
    {
        return match ($this) {
            Laterality::RIGHT => 'Diestro',
            Laterality::LEFT => 'Zurdo',
            Laterality::BOTH => 'Ambidiestro',
        };
    }
}
