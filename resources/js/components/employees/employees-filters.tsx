import { Search, X } from 'lucide-react';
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
import type { EmployeeFilters, FemoFilter, Gender, Workspace } from '@/types';

/** Value of the "all" option: Radix Select items can not use ''. */
const allOption = 'all';

const typingDelay = 400;

const genderOptions: { value: Gender; label: string }[] = [
    { value: 'male', label: 'Masculino' },
    { value: 'female', label: 'Femenino' },
    { value: 'other', label: 'Otro' },
];

const femoOptions: { value: FemoFilter; label: string }[] = [
    { value: 'pending', label: 'FEMO pendiente (sin evaluación)' },
    { value: 'expired', label: 'FEMO vencida' },
    { value: 'up_to_date', label: 'FEMO al día' },
    { value: 'expiring', label: 'FEMO por vencer' },
];

/** Default and choices of months ahead for "FEMO por vencer". */
const defaultFemoMonths = 2;
const femoMonthOptions = Array.from({ length: 12 }, (_, index) => index + 1);

type EmployeesFiltersProps = {
    filters: EmployeeFilters;
    workspaces: Workspace[];
    onChange: (filters: EmployeeFilters) => void;
};

function parseAge(value: string): number | null {
    if (value.trim() === '') {
        return null;
    }

    const age = Number.parseInt(value, 10);

    return Number.isNaN(age) ? null : Math.min(Math.max(age, 0), 120);
}

/**
 * Filters of the employees list: search by name or id card, workspace,
 * position, gender, age range and FEMO status. Typed values are sent after
 * a short pause.
 */
export default function EmployeesFilters({
    filters,
    workspaces,
    onChange,
}: EmployeesFiltersProps) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [minAge, setMinAge] = useState(filters.min_age?.toString() ?? '');
    const [maxAge, setMaxAge] = useState(filters.max_age?.toString() ?? '');

    useEffect(() => {
        const typedFilters = {
            search: search.trim() || null,
            min_age: parseAge(minAge),
            max_age: parseAge(maxAge),
        };

        if (
            typedFilters.search === filters.search &&
            typedFilters.min_age === filters.min_age &&
            typedFilters.max_age === filters.max_age
        ) {
            return;
        }

        const timeout = setTimeout(
            () => onChange({ ...filters, ...typedFilters }),
            typingDelay,
        );

        return () => clearTimeout(timeout);
    }, [search, minAge, maxAge, filters, onChange]);

    const selectedWorkspace = workspaces.find(
        (workspace) => workspace.id === filters.workspace_id,
    );
    const positions = selectedWorkspace?.positions ?? [];

    const hasActiveFilters =
        !!filters.search ||
        filters.workspace_id !== null ||
        filters.position_id !== null ||
        filters.gender !== null ||
        filters.min_age !== null ||
        filters.max_age !== null ||
        filters.femo !== null ||
        filters.status !== null;

    const clearFilters = () => {
        setSearch('');
        setMinAge('');
        setMaxAge('');
        onChange({
            ...filters,
            search: null,
            workspace_id: null,
            position_id: null,
            gender: null,
            min_age: null,
            max_age: null,
            femo: null,
            femo_months: null,
            status: null,
        });
    };

    return (
        <div className="flex flex-col gap-3 rounded-xl border p-3 lg:flex-row lg:flex-wrap lg:items-center">
            <div className="relative lg:w-72">
                <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                <Input
                    type="search"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    placeholder="Buscar por nombre o cédula"
                    aria-label="Buscar por nombre o cédula"
                    className="pl-8"
                />
            </div>

            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:flex lg:flex-wrap lg:items-center">
                <Select
                    value={filters.workspace_id?.toString() ?? allOption}
                    onValueChange={(value) =>
                        onChange({
                            ...filters,
                            workspace_id:
                                value === allOption ? null : Number(value),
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
                                value={workspace.id.toString()}
                            >
                                {workspace.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Select
                    value={filters.position_id?.toString() ?? allOption}
                    onValueChange={(value) =>
                        onChange({
                            ...filters,
                            position_id:
                                value === allOption ? null : Number(value),
                        })
                    }
                    disabled={!selectedWorkspace}
                >
                    <SelectTrigger
                        className="w-full lg:w-44"
                        aria-label="Cargo"
                        title={
                            selectedWorkspace
                                ? undefined
                                : 'Elige un área para filtrar por cargo'
                        }
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={allOption}>
                            {selectedWorkspace
                                ? 'Todos los cargos'
                                : 'Cargo: elige un área'}
                        </SelectItem>
                        {positions.map((position) => (
                            <SelectItem
                                key={position.id}
                                value={position.id.toString()}
                            >
                                {position.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Select
                    value={filters.gender ?? allOption}
                    onValueChange={(value) =>
                        onChange({
                            ...filters,
                            gender:
                                value === allOption ? null : (value as Gender),
                        })
                    }
                >
                    <SelectTrigger
                        className="w-full lg:w-40"
                        aria-label="Género"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={allOption}>
                            Todos los géneros
                        </SelectItem>
                        {genderOptions.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Select
                    value={filters.status ?? 'working'}
                    onValueChange={(value) =>
                        onChange({
                            ...filters,
                            status: value === 'dismissed' ? 'dismissed' : null,
                        })
                    }
                >
                    <SelectTrigger
                        className="w-full lg:w-36"
                        aria-label="Estado del empleado"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="working">Activos</SelectItem>
                        <SelectItem value="dismissed">Despedidos</SelectItem>
                    </SelectContent>
                </Select>

                <Select
                    value={filters.femo ?? allOption}
                    onValueChange={(value) =>
                        onChange({
                            ...filters,
                            femo:
                                value === allOption
                                    ? null
                                    : (value as FemoFilter),
                            femo_months:
                                value === 'expiring'
                                    ? (filters.femo_months ?? defaultFemoMonths)
                                    : null,
                        })
                    }
                >
                    <SelectTrigger
                        className="w-full lg:w-40"
                        aria-label="Evaluación FEMO"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={allOption}>
                            FEMO: todos
                        </SelectItem>
                        {femoOptions.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                {filters.femo === 'expiring' && (
                    <Select
                        value={String(filters.femo_months ?? defaultFemoMonths)}
                        onValueChange={(value) =>
                            onChange({ ...filters, femo_months: Number(value) })
                        }
                    >
                        <SelectTrigger
                            className="w-full lg:w-40"
                            aria-label="Vence dentro de"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {femoMonthOptions.map((months) => (
                                <SelectItem key={months} value={String(months)}>
                                    {months === 1
                                        ? 'Vence en 1 mes'
                                        : `Vence en ${months} meses`}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                )}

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

            {hasActiveFilters && (
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={clearFilters}
                    className="self-start lg:ml-auto lg:self-center"
                >
                    <X />
                    Limpiar filtros
                </Button>
            )}
        </div>
    );
}
