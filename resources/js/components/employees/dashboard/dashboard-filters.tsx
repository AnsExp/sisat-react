import { X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type {
    EmployeeDashboardFilters,
    Gender,
    VulnerabilityGroupOption,
    Workspace,
} from '@/types';

/** Value of the "all" option: Radix Select items can not use ''. */
const allOption = 'all';

const typingDelay = 400;

const genderOptions: { value: Gender; label: string }[] = [
    { value: 'male', label: 'Masculino' },
    { value: 'female', label: 'Femenino' },
    { value: 'other', label: 'Otro' },
];

export const emptyDashboardFilters: EmployeeDashboardFilters = {
    workspace_id: null,
    position_id: null,
    gender: null,
    min_age: null,
    max_age: null,
    vulnerability_group_id: null,
};

export function hasDashboardFilters(
    filters: EmployeeDashboardFilters,
): boolean {
    return Object.values(filters).some((value) => value !== null);
}

function parseAge(value: string): number | null {
    if (value.trim() === '') {
        return null;
    }

    const age = Number.parseInt(value, 10);

    return Number.isNaN(age) ? null : Math.min(Math.max(age, 0), 120);
}

function toSelectValue(value: number | string | null): string {
    return value === null ? allOption : String(value);
}

type DashboardFiltersProps = {
    filters: EmployeeDashboardFilters;
    workspaces: Workspace[];
    vulnerabilityGroups: VulnerabilityGroupOption[];
    onChange: (filters: EmployeeDashboardFilters) => void;
};

/**
 * General filters of the employees dashboard. They define the group of
 * people every chart and indicator is calculated for.
 */
export default function DashboardFilters({
    filters,
    workspaces,
    vulnerabilityGroups,
    onChange,
}: DashboardFiltersProps) {
    const [minAge, setMinAge] = useState(filters.min_age?.toString() ?? '');
    const [maxAge, setMaxAge] = useState(filters.max_age?.toString() ?? '');

    // Keeps the inputs in step when a chart click changes the age range.
    useEffect(() => {
        setMinAge(filters.min_age?.toString() ?? '');
        setMaxAge(filters.max_age?.toString() ?? '');
    }, [filters.min_age, filters.max_age]);

    useEffect(() => {
        const typedMinAge = parseAge(minAge);
        const typedMaxAge = parseAge(maxAge);

        if (
            typedMinAge === filters.min_age &&
            typedMaxAge === filters.max_age
        ) {
            return;
        }

        const timeout = setTimeout(
            () =>
                onChange({
                    ...filters,
                    min_age: typedMinAge,
                    max_age: typedMaxAge,
                }),
            typingDelay,
        );

        return () => clearTimeout(timeout);
    }, [minAge, maxAge, filters, onChange]);

    const selectedWorkspace = workspaces.find(
        (workspace) => workspace.id === filters.workspace_id,
    );

    const numberOrNull = (value: string): number | null =>
        value === allOption ? null : Number(value);

    return (
        <div className="flex flex-col gap-3 rounded-xl border p-3 lg:flex-row lg:flex-wrap lg:items-center">
            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:flex lg:flex-wrap lg:items-center">
                <Select
                    value={toSelectValue(filters.workspace_id)}
                    onValueChange={(value) =>
                        onChange({
                            ...filters,
                            workspace_id: numberOrNull(value),
                            position_id: null,
                        })
                    }
                >
                    <SelectTrigger
                        className="w-full lg:w-44"
                        aria-label="Área de trabajo"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={allOption}>
                            Todas las áreas
                        </SelectItem>
                        {workspaces.map((workspace) => (
                            <SelectItem
                                key={workspace.id}
                                value={String(workspace.id)}
                            >
                                {workspace.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Select
                    value={toSelectValue(filters.position_id)}
                    onValueChange={(value) =>
                        onChange({
                            ...filters,
                            position_id: numberOrNull(value),
                        })
                    }
                    disabled={!selectedWorkspace}
                >
                    <SelectTrigger
                        className="w-full lg:w-44"
                        aria-label="Cargo"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={allOption}>
                            {selectedWorkspace
                                ? 'Todos los cargos'
                                : 'Cargo: elige un área'}
                        </SelectItem>
                        {(selectedWorkspace?.positions ?? []).map(
                            (position) => (
                                <SelectItem
                                    key={position.id}
                                    value={String(position.id)}
                                >
                                    {position.name}
                                </SelectItem>
                            ),
                        )}
                    </SelectContent>
                </Select>

                <Select
                    value={toSelectValue(filters.gender)}
                    onValueChange={(value) =>
                        onChange({
                            ...filters,
                            gender:
                                value === allOption ? null : (value as Gender),
                        })
                    }
                >
                    <SelectTrigger className="w-full lg:w-40" aria-label="Sexo">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={allOption}>
                            Todos los sexos
                        </SelectItem>
                        {genderOptions.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Select
                    value={toSelectValue(filters.vulnerability_group_id)}
                    onValueChange={(value) =>
                        onChange({
                            ...filters,
                            vulnerability_group_id: numberOrNull(value),
                        })
                    }
                >
                    <SelectTrigger
                        className="w-full lg:w-52"
                        aria-label="Grupo vulnerable"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={allOption}>
                            Todos los grupos
                        </SelectItem>
                        {vulnerabilityGroups.map((group) => (
                            <SelectItem key={group.id} value={String(group.id)}>
                                {group.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <div className="col-span-2 flex items-center gap-2 sm:col-span-1">
                    <span className="shrink-0 text-sm text-muted-foreground">
                        Edad
                    </span>
                    <Input
                        type="number"
                        inputMode="numeric"
                        min={0}
                        max={120}
                        value={minAge}
                        onChange={(event) => setMinAge(event.target.value)}
                        placeholder="Mín."
                        aria-label="Edad mínima"
                        className="w-20"
                    />
                    <span className="text-muted-foreground">–</span>
                    <Input
                        type="number"
                        inputMode="numeric"
                        min={0}
                        max={120}
                        value={maxAge}
                        onChange={(event) => setMaxAge(event.target.value)}
                        placeholder="Máx."
                        aria-label="Edad máxima"
                        className="w-20"
                    />
                </div>
            </div>

            {hasDashboardFilters(filters) && (
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={() => onChange(emptyDashboardFilters)}
                    className="self-start lg:ml-auto lg:self-center"
                >
                    <X />
                    Limpiar filtros
                </Button>
            )}
        </div>
    );
}
