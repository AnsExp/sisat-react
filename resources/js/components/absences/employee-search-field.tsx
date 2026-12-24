import SearchField from '@/components/search-field';
import { searchPageProp } from '@/lib/search-page-prop';
import type { Employee } from '@/types';

type EmployeeSearchFieldProps = {
    selected: Employee | undefined;
    onSelectedChange: (employee: Employee | undefined) => void;
};

const searchEmployees = searchPageProp<Employee>('employee', 'employeeOptions');

/**
 * Employee of a form, found by part of the name or of the id card. The page
 * must offer the optional `employeeOptions` prop, which answers the
 * `employee` query.
 */
export default function EmployeeSearchField({
    selected,
    onSelectedChange,
}: EmployeeSearchFieldProps) {
    return (
        <SearchField
            label="Empleado"
            placeholder="Nombre o cédula"
            search={searchEmployees}
            selected={selected}
            onSelectedChange={onSelectedChange}
            itemKey={(employee) => employee.id}
            renderItem={(employee) => (
                <span className="grid gap-0.5 text-left">
                    <span className="text-sm font-medium">
                        {employee.full_name}
                    </span>
                    <span className="text-xs text-muted-foreground tabular-nums">
                        {employee.id_card} ·{' '}
                        {employee.workspace?.name ?? 'Sin área'}
                        {employee.position && ` · ${employee.position.name}`}
                    </span>
                </span>
            )}
            clearLabel="Cambiar empleado"
            noun="empleados"
        />
    );
}
