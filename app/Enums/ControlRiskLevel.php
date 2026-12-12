<?php

namespace App\Enums;

/**
 * Level of a significant risk that needs a control measure.
 */
enum ControlRiskLevel: string
{
    case MODERATE = 'moderate';
    case IMPORTANT = 'important';
    case INTOLERABLE = 'intolerable';

    public function label(): string
    {
        return match ($this) {
            self::MODERATE => 'Moderado',
            self::IMPORTANT => 'Importante',
            self::INTOLERABLE => 'Intolerable',
        };
    }
}
