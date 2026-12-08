import { useHttp } from '@inertiajs/react';
import { Check, Search, X } from 'lucide-react';
import { useEffect, useId, useState } from 'react';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import { search as searchCiius } from '@/routes/ciius';
import type { CIIU } from '@/types';

type CiiuComboboxProps = {
    /** Name of the hidden input that carries the selected CIIU id. */
    name: string;
    id?: string;
    defaultValue?: CIIU | null;
    invalid?: boolean;
    onChange?: (ciiu: CIIU | null) => void;
};

const SEARCH_DELAY_MS = 300;

/**
 * Searchable CIIU picker. Results are fetched from the server as the user
 * types, so the full CIIU catalog is never sent to the browser.
 */
export default function CiiuCombobox({
    name,
    id,
    defaultValue = null,
    invalid = false,
    onChange,
}: CiiuComboboxProps) {
    const generatedId = useId();
    const inputId = id ?? generatedId;
    const listId = `${inputId}-results`;

    const [selected, setSelected] = useState<CIIU | null>(defaultValue);
    const [term, setTerm] = useState('');
    const [isOpen, setIsOpen] = useState(false);
    const http = useHttp<Record<string, never>, { data: CIIU[] }>();
    const results = http.response?.data ?? [];

    useEffect(() => {
        if (!isOpen) {
            return;
        }

        const timeout = setTimeout(() => {
            http.cancel();
            http.get(searchCiius({ query: { search: term } }).url);
        }, SEARCH_DELAY_MS);

        return () => clearTimeout(timeout);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [term, isOpen]);

    const select = (ciiu: CIIU | null) => {
        setSelected(ciiu);
        setTerm('');
        setIsOpen(false);
        onChange?.(ciiu);
    };

    return (
        <div className="relative">
            <input type="hidden" name={name} value={selected?.id ?? ''} />

            {selected ? (
                <div
                    className={cn(
                        'flex min-h-9 items-center gap-2 rounded-md border px-3 py-1.5 text-sm shadow-xs',
                        invalid && 'border-destructive',
                    )}
                >
                    <span className="font-medium tabular-nums">
                        {selected.code}
                    </span>
                    <span className="line-clamp-2 flex-1 text-muted-foreground">
                        {selected.description}
                    </span>
                    <button
                        type="button"
                        aria-label="Quitar actividad seleccionada"
                        className="rounded-sm text-muted-foreground hover:text-foreground"
                        onClick={() => select(null)}
                    >
                        <X className="size-4" />
                    </button>
                </div>
            ) : (
                <div className="relative">
                    <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        id={inputId}
                        role="combobox"
                        aria-expanded={isOpen}
                        aria-controls={listId}
                        aria-invalid={invalid || undefined}
                        autoComplete="off"
                        placeholder="Buscar por código o descripción"
                        className="pl-9"
                        value={term}
                        onChange={(event) => setTerm(event.target.value)}
                        onFocus={() => setIsOpen(true)}
                        onBlur={() => setTimeout(() => setIsOpen(false), 150)}
                    />
                    {http.processing && (
                        <Spinner className="absolute top-1/2 right-3 -translate-y-1/2 text-muted-foreground" />
                    )}
                </div>
            )}

            {isOpen && !selected && (
                <ul
                    id={listId}
                    role="listbox"
                    className="absolute z-50 mt-1 max-h-60 w-full overflow-y-auto rounded-md border bg-popover p-1 text-popover-foreground shadow-md"
                >
                    {results.length === 0 ? (
                        <li className="px-2 py-1.5 text-sm text-muted-foreground">
                            {http.processing ? 'Buscando…' : 'Sin resultados'}
                        </li>
                    ) : (
                        results.map((ciiu) => (
                            <li
                                key={ciiu.id}
                                role="option"
                                aria-selected={false}
                            >
                                <button
                                    type="button"
                                    className="flex w-full items-start gap-2 rounded-sm px-2 py-1.5 text-left text-sm hover:bg-accent hover:text-accent-foreground focus:bg-accent focus:outline-none"
                                    onMouseDown={(event) =>
                                        event.preventDefault()
                                    }
                                    onClick={() => select(ciiu)}
                                >
                                    <span className="font-medium tabular-nums">
                                        {ciiu.code}
                                    </span>
                                    <span className="flex-1 text-muted-foreground">
                                        {ciiu.description}
                                    </span>
                                    <Check className="invisible size-4" />
                                </button>
                            </li>
                        ))
                    )}
                </ul>
            )}
        </div>
    );
}
