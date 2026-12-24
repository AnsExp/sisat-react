import { router } from '@inertiajs/react';
import { ClipboardList, Search, UserRound } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useSearch } from '@/components/search-field';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    CommandDialog,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
} from '@/components/ui/command';
import { Kbd } from '@/components/ui/kbd';
import { Spinner } from '@/components/ui/spinner';
import { useCan } from '@/hooks/use-can';
import { quickSearch } from '@/routes';

type QuickSearchResults = {
    employees: {
        key: string;
        full_name: string;
        id_card: string;
        workspace: string | null;
        fired: boolean;
        url: string;
    }[];
    activities: { name: string; module: string; url: string }[];
};

type ResultItem = {
    id: string;
    group: string;
    icon: LucideIcon;
    title: string;
    detail: string;
    fired?: boolean;
    url: string;
};

function toItems(results: QuickSearchResults): ResultItem[] {
    return [
        ...results.employees.map((employee) => ({
            id: `employee-${employee.key}`,
            group: 'Empleados',
            icon: UserRound,
            title: employee.full_name,
            detail: `C.I. ${employee.id_card} · ${employee.workspace ?? 'Sin área'}`,
            fired: employee.fired,
            url: employee.url,
        })),
        ...results.activities.map((activity) => ({
            id: `activity-${activity.url}`,
            group: 'Actividades SISAT',
            icon: ClipboardList,
            title: activity.name,
            detail: activity.module,
            url: activity.url,
        })),
    ];
}

async function searchEverything(
    term: string,
    signal: AbortSignal,
): Promise<ResultItem[]> {
    const response = await fetch(quickSearch.url({ query: { q: term } }), {
        headers: { Accept: 'application/json' },
        signal,
    });

    return response.ok ? toItems(await response.json()) : [];
}

/**
 * Quick access menu: Ctrl+K (or Cmd+K) or the header button opens a search
 * of employees and SISAT activities; arrows choose, Enter opens.
 */
export default function QuickSearch() {
    const can = useCan();
    const [open, setOpen] = useState(false);
    const [term, setTerm] = useState('');
    const enabled = can('read.employees') || can('read.sisat');
    const { query, items, isLoading } = useSearch(term, searchEverything);
    const groups = [...new Set(items.map((item) => item.group))];

    useEffect(() => {
        if (!enabled) {
            return;
        }

        const onKeyDown = (event: KeyboardEvent) => {
            if (
                (event.ctrlKey || event.metaKey) &&
                event.key.toLowerCase() === 'k'
            ) {
                event.preventDefault();
                setOpen((isOpen) => !isOpen);
            }
        };

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    }, [enabled]);

    if (!enabled) {
        return null;
    }

    const handleOpenChange = (isOpen: boolean) => {
        setOpen(isOpen);

        if (!isOpen) {
            setTerm('');
        }
    };

    const go = (item: ResultItem) => {
        handleOpenChange(false);
        router.visit(item.url);
    };

    return (
        <>
            <Button
                type="button"
                variant="outline"
                size="sm"
                className="gap-2 text-muted-foreground sm:w-64 sm:justify-start"
                onClick={() => setOpen(true)}
                aria-label="Buscar"
            >
                <Search />
                <span className="hidden flex-1 text-left sm:inline">
                    Buscar…
                </span>
                <Kbd className="hidden sm:inline-flex">Ctrl K</Kbd>
            </Button>

            <CommandDialog
                open={open}
                onOpenChange={handleOpenChange}
                title="Acceso rápido"
                description="Busca empleados por nombre o cédula, o actividades SISAT."
                showCloseButton={false}
                shouldFilter={false}
                className="top-[20%] translate-y-0 sm:max-w-xl"
            >
                <CommandInput
                    value={term}
                    onValueChange={setTerm}
                    placeholder="Busca un empleado (nombre o cédula) o una actividad…"
                />
                <CommandList className="max-h-96">
                    {items.length === 0 && (
                        <p className="flex justify-center py-6 text-sm text-muted-foreground">
                            {query === '' ? (
                                'Escribe para buscar empleados o actividades.'
                            ) : isLoading ? (
                                <Spinner />
                            ) : (
                                `Sin resultados para «${query}».`
                            )}
                        </p>
                    )}
                    {groups.map((group) => (
                        <CommandGroup key={group} heading={group}>
                            {items
                                .filter((item) => item.group === group)
                                .map((item) => (
                                    <CommandItem
                                        key={item.id}
                                        value={item.id}
                                        onSelect={() => go(item)}
                                    >
                                        <item.icon />
                                        <span className="flex min-w-0 flex-1 flex-col">
                                            <span className="truncate font-medium">
                                                {item.title}
                                            </span>
                                            <span className="truncate text-xs text-muted-foreground">
                                                {item.detail}
                                            </span>
                                        </span>
                                        {item.fired && (
                                            <Badge variant="outline">
                                                Despedido
                                            </Badge>
                                        )}
                                    </CommandItem>
                                ))}
                        </CommandGroup>
                    ))}
                </CommandList>
            </CommandDialog>
        </>
    );
}
