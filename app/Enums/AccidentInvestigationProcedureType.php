<?php

namespace App\Enums;

enum AccidentInvestigationProcedureType: string
{
    case ACCIDENT_WITH_LEAVE = 'accident_with_leave';
    case ACCIDENT_WITHOUT_LEAVE = 'accident_without_leave';
    case INCIDENT = 'incident';

    public function label(): string
    {
        return match ($this) {
            self::ACCIDENT_WITH_LEAVE => 'Accidente con baja',
            self::ACCIDENT_WITHOUT_LEAVE => 'Accidente sin baja',
            self::INCIDENT => 'Incidente',
        };
    }

    /**
     * Only the accidents are notified to the social security.
     */
    public function isAccident(): bool
    {
        return $this !== self::INCIDENT;
    }
}
