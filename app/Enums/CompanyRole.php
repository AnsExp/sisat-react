<?php

namespace App\Enums;

/**
 * Roles a user can have in a company (Spatie roles without company, so they
 * are common to every company). The super admin is not one of them: it is
 * the "is_super_admin" flag of the user.
 */
enum CompanyRole: string
{
    case MANAGER = 'manager';
    case MONITOR = 'monitor';
    case MEDICAL = 'medical';

    public function label(): string
    {
        return match ($this) {
            CompanyRole::MANAGER => 'Gerente',
            CompanyRole::MONITOR => 'Monitor',
            CompanyRole::MEDICAL => 'Médico',
        };
    }
}
