<?php

namespace App\Enums;

/**
 * What the employee does after the care.
 */
enum DispensaryCareDisposition: string
{
    case RETURN_TO_WORK = 'return_to_work';
    case RETURN_WITH_RESTRICTIONS = 'return_with_restrictions';
    case MEDICAL_REST = 'medical_rest';
    case REFERRED = 'referred';

    public function label(): string
    {
        return match ($this) {
            self::RETURN_TO_WORK => 'Retorna a su puesto',
            self::RETURN_WITH_RESTRICTIONS => 'Retorna con restricciones',
            self::MEDICAL_REST => 'Reposo médico',
            self::REFERRED => 'Referido (IESS, hospital o especialista)',
        };
    }
}
