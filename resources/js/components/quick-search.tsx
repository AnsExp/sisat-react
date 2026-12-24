import { router } from '@inertiajs/react';
import { ClipboardList, Search, UserRound } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Kbd } from '@/components/ui/kbd';
import { Spinner } from '@/components/ui/spinner';
import { useCan } from '@/hooks/use-can';
import { cn } from '@/lib/utils';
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

/** Wait after the last key before searching. */
const DEBOUNCE_MS = 200;

const emptyResults: QuickSearchResults = { employees: [], activities: [] };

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

/**
 * Quick access menu: Ctrl+K (or Cmd+K) or the header button opens a search
 * of employees and SISAT activities; arrows choose, Enter opens.
 */
export default function QuickSearch() {
    const can = useCan();
    const [open, setOpen] = useState(false);
    const [term, setTerm] = useState('');
    const [results, setResults] = useState(emptyResults);
    const [isLoading, setIsLoading] = useState(false);
    const [active, setActive] = useState(0);
    const listRef = useRef<HTMLUListElement>(null);
    const enabled = can('read.employees') || can('read.sisat');
    const items = toItems(results);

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

    useEffect(() => {
        const query = term.trim();

        if (!open || query === '') {
            setResults(emptyResults);
            setIsLoading(false);

            return;
        }

        const controller = new AbortController();
        const timeout = window.setTimeout(() => {
            setIsLoading(true);
            fetch(quickSearch.url({ query: { q: query } }), {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            })
                .then((response) =>
                    response.ok ? response.json() : emptyResults,
                )
                .then((data: QuickSearchResults) => {
                    setResults(data);
                    setActive(0);
                })
                .catch(() => {})
                .finally(() => {
                    if (!controller.signal.aborted) {
                        setIsLoading(false);
                    }
                });
        }, DEBOUNCE_MS);

        return () => {
            window.clearTimeout(timeout);
            controller.abort();
        };
    }, [term, open]);

    useEffect(() => {
        listRef.current
            ?.querySelector(`[data-index="${active}"]`)
            ?.scrollIntoView({ block: 'nearest' });
    }, [active]);

    if (!enabled) {
        return null;
    }

    const handleOpenChange = (isOpen: boolean) => {
        setOpen(isOpen);

        if (!isOpen) {
            setTerm('');
        }
    };

    const go = (item: ResultItem | undefined) => {
        if (!item) {
            return;
        }

        handleOpenChange(false);
        router.visit(item.url);
    };

    const onInputKeyDown = (event: React.KeyboardEvent<HTMLInputElement>) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setActive((index) => Math.min(index + 1, items.length - 1));
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            setActive((index) => Math.max(index - 1, 0));
        } else if (event.key === 'Enter') {
            event.preventDefault();
            go(items[active]);
        }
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

            <Dialog open={open} onOpenChange={handleOpenChange}>
                <DialogContent
                    showCloseButton={false}
                    className="top-[20%] translate-y-0 gap-0 overflow-hidden p-0 sm:max-w-xl"
                >
                    <DialogTitle className="sr-only">Acceso rápido</DialogTitle>
                    <DialogDescription className="sr-only">
                        Busca empleados por nombre o cédula, o actividades
                        SISAT.
                    </DialogDescription>

                    <div className="flex items-center gap-2 border-b px-3">
                        <Search className="size-4 shrink-0 text-muted-foreground" />
                        <input
                            autoFocus
                            value={term}
                            onChange={(event) => setTerm(event.target.value)}
                            onKeyDown={onInputKeyDown}
                            placeholder="Busca un empleado (nombre o cédula) o una actividad…"
                            className="h-12 flex-1 bg-transparent text-sm outline-none placeholder:text-muted-foreground"
                            role="combobox"
                            aria-expanded={items.length > 0}
                            aria-controls="quick-search-results"
                            aria-activedescendant={items[active]?.id}
                        />
                        {isLoading && <Spinner />}
                    </div>

                    <ul
                        ref={listRef}
                        id="quick-search-results"
                        role="listbox"
                        className="max-h-96 overflow-y-auto p-2"
                    >
                        {term.trim() === '' ? (
                            <li className="px-3 py-6 text-center text-sm text-muted-foreground">
                                Escribe para buscar empleados o actividades.
                            </li>
                        ) : items.length === 0 && !isLoading ? (
                            <li className="px-3 py-6 text-center text-sm text-muted-foreground">
                                Sin resultados para «{term.trim()}».
                            </li>
                        ) : (
                            items.map((item, index) => (
                                <li key={item.id} role="presentation">
                                    {(index === 0 ||
                                        items[index - 1].group !==
                                            item.group) && (
                                        <div className="px-2 pt-2 pb-1 text-xs font-medium text-muted-foreground">
                                            {item.group}
                                        </div>
                                    )}
                                    <button
                                        type="button"
                                        id={item.id}
                                        role="option"
                                        aria-selected={index === active}
                                        data-index={index}
                                        onMouseMove={() => setActive(index)}
                                        onClick={() => go(item)}
                                        className={cn(
                                            'flex w-full items-center gap-3 rounded-md px-2 py-2 text-left',
                                            index === active && 'bg-accent',
                                        )}
                                    >
                                        <item.icon className="size-4 shrink-0 text-muted-foreground" />
                                        <span className="flex min-w-0 flex-1 flex-col">
                                            <span className="truncate text-sm font-medium">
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
                                    </button>
                                </li>
                            ))
                        )}
                    </ul>
                </DialogContent>
            </Dialog>
        </>
    );
}
