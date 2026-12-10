import { useState } from 'react';
import ActivityHeader from '@/components/sisat/activity-header';
import ActivityProgress from '@/components/sisat/activity-progress';
import DiagnosisDocumentsDialog from '@/components/sisat/general-diagnosis/diagnosis-documents-dialog';
import DiagnosisStats from '@/components/sisat/general-diagnosis/diagnosis-stats';
import DiagnosisStoreDialog from '@/components/sisat/general-diagnosis/diagnosis-store-dialog';
import EmployeesTable from '@/components/sisat/general-diagnosis/employees-table';
import type {
    DiagnosedEmployee,
    DiagnosisDocument,
    DiagnosisFilter,
    DiagnosisStats as Stats,
} from '@/components/sisat/general-diagnosis/types';
import type { Company, SisatActivity, SisatModule } from '@/types';

type GeneralDiagnosisProps = {
    company: Company;
    module: SisatModule;
    activity: SisatActivity;
    progress?: number;
};

/**
 * Example data while the page is visual only; it will come from the server
 * (App\Http\Sisat\GuidancePlanning\GeneralDiagnosis).
 */
const exampleStats: Stats = {
    total: 8,
    considered: 7,
    diagnosed: 4,
    undiagnosed: 3,
    withdrawn: 1,
    expiring: 1,
};

const exampleEmployees: DiagnosedEmployee[] = [
    { id: 1, full_name: 'Ana María Torres', id_card: '1712345678', workspace: 'Producción', position: 'Operaria', status: 'current' },
    { id: 2, full_name: 'Carlos Andrade', id_card: '1723456789', workspace: 'Bodega', position: 'Montacarguista', status: 'expiring' },
    { id: 3, full_name: 'Diana Herrera', id_card: '1734567890', workspace: 'Administración', position: 'Contadora', status: 'current' },
    { id: 4, full_name: 'Esteban Mora', id_card: '1745678901', workspace: 'Producción', position: 'Supervisor', status: 'missing' },
    { id: 5, full_name: 'Fernanda Ruiz', id_card: '1756789012', workspace: 'Despacho', position: 'Auxiliar', status: 'current' },
    { id: 6, full_name: 'Gabriel Salazar', id_card: '1767890123', workspace: 'Bodega', position: 'Bodeguero', status: 'missing' },
    { id: 7, full_name: 'Hugo Vásquez', id_card: '1778901234', workspace: 'Mantenimiento', position: 'Técnico', status: 'missing' },
];

const exampleDocuments: DiagnosisDocument[] = [
    { id: 2, created_at: '2026-11-18T10:24:00', type: 'newspaper', filename: 'examen-periodico-2026.pdf', sha256: '9f86d081884c7d659a2feaa0c55ad015a3bf4f1b2b0b822cd15d6c15b0f00a08' },
    { id: 1, created_at: '2025-11-03T09:10:00', type: 'income', filename: 'examen-de-ingreso-trabajador.pdf', sha256: '2c26b46b68ffc68ff99b453c1d30413413422d706483bfa0f98a5e886266e7ae' },
];

/**
 * Page of the "general diagnosis" activity of the "guidance and planning"
 * SISAT module: the diagnosis of the health at work of each employee.
 */
export default function GeneralDiagnosis({
    company,
    module,
    activity,
    progress,
}: GeneralDiagnosisProps) {
    const [filter, setFilter] = useState<DiagnosisFilter>('all');
    const [employeeDocuments, setEmployeeDocuments] =
        useState<DiagnosedEmployee | null>(null);
    const [employeeToDiagnose, setEmployeeToDiagnose] =
        useState<DiagnosedEmployee | null>(null);

    const employees = exampleEmployees.filter((employee) => {
        if (filter === 'diagnosed') {
            return employee.status !== 'missing';
        }

        return filter === 'undiagnosed' ? employee.status === 'missing' : true;
    });

    return (
        <div className="flex h-full flex-1 flex-col gap-4 p-4">
            <ActivityHeader
                company={company}
                module={module}
                activity={activity}
                description="Diagnóstico de salud en el trabajo de cada trabajador, con su historial de exámenes."
            />

            <ActivityProgress progress={progress} />

            <DiagnosisStats stats={exampleStats} />

            <EmployeesTable
                employees={employees}
                filter={filter}
                onFilterChange={setFilter}
                onShowDocuments={setEmployeeDocuments}
                onUploadDiagnosis={setEmployeeToDiagnose}
            />

            <DiagnosisDocumentsDialog
                employee={employeeDocuments}
                documents={exampleDocuments}
                onClose={() => setEmployeeDocuments(null)}
            />

            <DiagnosisStoreDialog
                employee={employeeToDiagnose}
                onClose={() => setEmployeeToDiagnose(null)}
            />
        </div>
    );
}
