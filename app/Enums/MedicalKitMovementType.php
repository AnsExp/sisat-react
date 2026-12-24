<?php

namespace App\Enums;

/**
 * Why the stock of a medical kit changes.
 */
enum MedicalKitMovementType: string
{
    case INCOME = 'income';
    case DISCHARGE = 'discharge';
    /** Correction after counting the stock or changing a care: it can add or take away. */
    case ADJUSTMENT = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::INCOME => 'Ingreso',
            self::DISCHARGE => 'Salida',
            self::ADJUSTMENT => 'Ajuste',
        };
    }
}
