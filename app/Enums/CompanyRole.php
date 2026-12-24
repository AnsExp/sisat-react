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

    /**
     * Permissions of the role, from the dictionary in
     * config/segsa_permission.php. A user with several roles in a company
     * has all their permissions there. The permissions no role has
     * (companies, users) are only for the super admin.
     *
     * @return list<string>
     */
    public function permissions(): array
    {
        return match ($this) {
            CompanyRole::MANAGER => [
                'read.dashboard',
                'read.company-info',
                'update.company-info',
                'read.workspaces',
                'store.workspaces',
                'update.workspaces',
                'destroy.workspaces',
                'store.positions',
                'update.positions',
                'destroy.positions',
                'read.employees',
                'store.employees',
                'update.employees',
                'destroy.employees',
                'import.employees',
                'dashboard.employees',
                'store.employee-documents',
                'read.absences',
                'store.absences',
                'update.absences',
                'destroy.absences',
                'read.medical-kits',
                'read.holidays',
                'store.holidays',
                'update.holidays',
                'destroy.holidays',
                'read.risk-matrices',
                'read.sisat',
                'read.documents',
            ],
            CompanyRole::MONITOR => [
                'read.dashboard',
                'read.holidays',
                'read.risk-matrices',
                'store.risk-matrices',
                'update.risk-matrices',
                'read.sisat',
                'update.sisat-security',
                'read.documents',
            ],
            CompanyRole::MEDICAL => [
                'read.dashboard',
                'read.employees',
                'store.employee-documents',
                'read.holidays',
                'read.employee-vulnerabilities',
                'update.employee-vulnerabilities',
                'read.vulnerability-groups',
                'read.femo',
                'store.femo',
                'read.absences',
                'store.absences',
                'update.absences',
                'read.dispensary-cares',
                'store.dispensary-cares',
                'update.dispensary-cares',
                'destroy.dispensary-cares',
                'read.medical-kits',
                'store.medical-kits',
                'update.medical-kits',
                'read.sisat',
                'update.sisat-medical',
                'read.sisat-confidential',
                'read.documents',
                'read.medical-documents',
                'sign.documents',
            ],
        };
    }
}
