import { router } from '@inertiajs/react';
import { Search, X } from 'lucide-react';
import { useState } from 'react';
import type { KeyboardEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Field, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import type { Employee } from '@/types';

type EmployeeSearchFieldProps = {
    selected: Employee | undefined;
    onSelectedChange: (employee: Employee | undefined) => void;
};

function EmployeeSummary({ employee }: { employee: Employee }) {
    return (
        <span className="grid gap-0.5 text-left">
            <span className="text-sm font-medium">{employee.full_name}</span>
            <span className="text-xs text-muted-foreground tabular-nums">
                {employee.id_card} · {employee.workspace?.name ?? 'Sin área'}
                {employee.position && ` · ${employee.position.name}`}
            </span>
        </span>
    );
}

/**
 * Employee of the absence form. The user types part of a name or an id
 * card, searches and picks one of the matches. The page must offer the
 * optional `employeeOptions` prop, which answers the `employee` query.
 */
export default function EmployeeSearchField({
    selected,
    onSelectedChange,
}: EmployeeSearchFieldProps) {
    const [term, setTerm] = useState('');
    const [results, setResults] = useState<Employee[]>([]);
    const [searchedTerm, setSearchedTerm] = useState<string | null>(null);
    const [searching, setSearching] = useState(false);

    const search = () => {
        const trimmedTerm = term.trim();

        if (trimmedTerm === '') {
            setResults([]);
            setSearchedTerm(null);

            return;
        }

        router.reload({
            data: { employee: trimmedTerm },
            only: ['employeeOptions'],
            onStart: () => setSearching(true),
            onFinish: () => setSearching(false),
            onSuccess: (page) => {
                setResults(page.props.employeeOptions as Employee[]);
                setSearchedTerm(trimmedTerm);
            },
        });
    };

    const handleKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            search();
        }
    };

    const select = (employee: Employee) => {
        onSelectedChange(employee);
        setResults([]);
        setSearchedTerm(null);
        setTerm('');
    };

    return (
        <Field>
            <FieldLabel htmlFor="absence-employee">Empleado</FieldLabel>

            {selected ? (
                <Card className="flex-row items-start justify-between gap-2 rounded-lg p-2.5">
                    <EmployeeSummary employee={selected} />
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        onClick={() => onSelectedChange(undefined)}
                        aria-label="Cambiar empleado"
                        className="h-6 w-6 shrink-0 rounded-full text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                    >
                        <X className="h-3.5 w-3.5" />
                    </Button>
                </Card>
            ) : (
                <>
                    <div className="flex gap-2">
                        <Input
                            id="absence-employee"
                            value={term}
                            onChange={(event) => setTerm(event.target.value)}
                            onKeyDown={handleKeyDown}
                            placeholder="Nombre o cédula"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            onClick={search}
                            disabled={searching}
                        >
                            {searching ? <Spinner /> : <Search />}
                            Buscar
                        </Button>
                    </div>

                    {searchedTerm !== null && results.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            No hay empleados que coincidan con “{searchedTerm}
                            ”.
                        </p>
                    )}

                    {results.length > 0 && (
                        <ul
                            role="listbox"
                            aria-label="Empleados encontrados"
                            className="flex max-h-60 flex-col gap-1.5 overflow-y-auto"
                        >
                            {results.map((employee) => (
                                <li key={employee.id} role="option">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => select(employee)}
                                        className="h-auto w-full justify-start rounded-lg p-2.5 font-normal whitespace-normal hover:bg-accent"
                                    >
                                        <EmployeeSummary employee={employee} />
                                    </Button>
                                </li>
                            ))}
                        </ul>
                    )}
                </>
            )}
        </Field>
    );
}
