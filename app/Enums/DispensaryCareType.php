<?php

namespace App\Enums;

/**
 * Kind of care given in the dispensary.
 */
enum DispensaryCareType: string
{
    case MORBIDITY = 'morbidity';
    case FOLLOW_UP = 'follow_up';
    case EMERGENCY = 'emergency';
    case WORK_ACCIDENT = 'work_accident';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::MORBIDITY => 'Morbilidad (consulta por enfermedad)',
            self::FOLLOW_UP => 'Control o seguimiento',
            self::EMERGENCY => 'Urgencia o primeros auxilios',
            self::WORK_ACCIDENT => 'Atención de accidente de trabajo',
            self::OTHER => 'Otra',
        };
    }
}
