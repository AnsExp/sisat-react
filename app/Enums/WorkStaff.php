<?php

namespace App\Enums;

use App\Models\User;

enum WorkStaff: string
{
    case PROFESSIONAL_MEDICAL = 'profesional_medical';
    case SECURITY_MONITOR = 'security_monitor';

    public function label()
    {
        return match ($this) {
            WorkStaff::PROFESSIONAL_MEDICAL => 'Profesionales de la salud',
            WorkStaff::SECURITY_MONITOR => 'Monitor o técnico de seguridad e higiene del trabajo',
            default => 'Sin Especificar',
        };
    }

    /**
     * Permission to record the activities this staff is in charge of.
     */
    public function permission(): string
    {
        return match ($this) {
            WorkStaff::PROFESSIONAL_MEDICAL => 'update.sisat-medical',
            WorkStaff::SECURITY_MONITOR => 'update.sisat-security',
        };
    }

    /**
     * The staff the user belongs to in the current company. Empty for who only
     * reads the SISAT, like the manager.
     *
     * @return list<self>
     */
    public static function of(User $user): array
    {
        return array_values(array_filter(self::cases(), fn (self $staff) => $user->can($staff->permission())));
    }
}
