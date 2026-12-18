import { X } from 'lucide-react';
import { useEffect, useId, useState } from 'react';
import type { KeyboardEvent, ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Field, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import { search as searchCies } from '@/routes/cies';

export type Cie = { code: string; description: string };

type CieSearchFieldProps = {
    label: string;
    /** Name of the hidden input with the chosen code. */
    name: string;
    /** Name of the hidden input with its description, when the form keeps it. */
    descriptionName?: string;
    /** Code already saved, shown chosen with its description. */
    defaultCode?: string | null;
    /** Content under the field, such as a hint or an error. */
    children?: ReactNode;
    invalid?: boolean;
};

const DEBOUNCE_MS = 250;

/**
 * Fetches the diagnoses that match a term; an empty list on any failure.
 */
async function fetchCies(term: string, signal?: AbortSignal): Promise<Cie[]> {
    const response = await fetch(searchCies.url({ query: { q: term } }), {
        headers: { Accept: 'application/json' },
        signal,
    });

    return response.ok ? response.json() : [];
}

/**
 * Diagnosis field: the user types part of an ICD-10 (CIE-10) code or of its
 * description, without worrying about accents, and picks one of the
 * matches. Only codes of the catalog can be chosen; the chosen code (and its
 * description, with `descriptionName`) goes in hidden inputs.
 */
export default function CieSearchField({
    label,
    name,
    descriptionName,
    defaultCode,
    children,
    invalid,
}: CieSearchFieldProps) {
    const id = useId();
    const [selected, setSelected] = useState<Cie | null>(
        defaultCode ? { code: defaultCode, description: '' } : null,
    );
    const [term, setTerm] = useState('');
    const [results, setResults] = useState<Cie[]>([]);
    const [active, setActive] = useState(0);
    const [isLoading, setIsLoading] = useState(false);
    const query = term.trim();

    // A saved code arrives without its description: look it up once.
    useEffect(() => {
        if (!defaultCode) {
            return;
        }

        const controller = new AbortController();

        fetchCies(defaultCode, controller.signal)
            .then((cies) => {
                const cie = cies.find((cie) => cie.code === defaultCode);

                if (cie) {
                    setSelected((current) =>
                        current?.code === cie.code ? cie : current,
                    );
                }
            })
            .catch(() => {});

        return () => controller.abort();
    }, [defaultCode]);

    useEffect(() => {
        if (query === '') {
            setResults([]);
            setIsLoading(false);

            return;
        }

        const controller = new AbortController();
        const timeout = window.setTimeout(() => {
            setIsLoading(true);
            fetchCies(query, controller.signal)
                .then((cies) => {
                    setResults(cies);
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
    }, [query]);

    const choose = (cie: Cie) => {
        setSelected(cie);
        setTerm('');
        setResults([]);
    };

    // Enter never submits the form around it: it chooses the active match.
    const handleKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
        if (event.key === 'Enter') {
            event.preventDefault();

            if (results[active]) {
                choose(results[active]);
            }
        } else if (event.key === 'ArrowDown') {
            event.preventDefault();
            setActive((index) => Math.min(index + 1, results.length - 1));
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            setActive((index) => Math.max(index - 1, 0));
        } else if (event.key === 'Escape' && term !== '') {
            event.preventDefault();
            setTerm('');
        }
    };

    return (
        <Field>
            <FieldLabel htmlFor={id}>{label}</FieldLabel>

            <input type="hidden" name={name} value={selected?.code ?? ''} />
            {descriptionName && (
                <input
                    type="hidden"
                    name={descriptionName}
                    value={selected?.description ?? ''}
                />
            )}

            {selected ? (
                <Card className="flex-row items-start justify-between gap-2 rounded-lg p-2.5 shadow-none">
                    <div className="grid gap-0.5">
                        <span className="font-mono text-xs font-semibold text-primary">
                            {selected.code}
                        </span>
                        {selected.description && (
                            <span className="text-xs leading-snug text-muted-foreground">
                                {selected.description}
                            </span>
                        )}
                    </div>

                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        onClick={() => setSelected(null)}
                        aria-label="Quitar diagnóstico"
                        className="size-6 shrink-0 rounded-full text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                    >
                        <X className="size-3.5" />
                    </Button>
                </Card>
            ) : (
                <>
                    <div className="relative">
                        <Input
                            id={id}
                            value={term}
                            onChange={(event) => setTerm(event.target.value)}
                            onKeyDown={handleKeyDown}
                            placeholder="Código o descripción, p. ej. J06.9 o faringitis"
                            autoComplete="off"
                            role="combobox"
                            aria-expanded={results.length > 0}
                            aria-controls={`${id}-results`}
                            aria-invalid={invalid || undefined}
                        />
                        {isLoading && (
                            <Spinner className="absolute top-1/2 right-2.5 -translate-y-1/2 text-muted-foreground" />
                        )}
                    </div>

                    {query !== '' && !isLoading && results.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            No hay diagnósticos que coincidan con “{query}”.
                        </p>
                    )}

                    {results.length > 0 && (
                        <ul
                            id={`${id}-results`}
                            role="listbox"
                            aria-label="Diagnósticos encontrados"
                            className="flex max-h-60 flex-col gap-1 overflow-y-auto rounded-lg border p-1"
                        >
                            {results.map((cie, index) => (
                                <li
                                    key={cie.code}
                                    role="option"
                                    aria-selected={index === active}
                                >
                                    <button
                                        type="button"
                                        onClick={() => choose(cie)}
                                        onMouseEnter={() => setActive(index)}
                                        className={cn(
                                            'flex w-full gap-2 rounded-md px-2 py-1.5 text-left text-xs',
                                            index === active && 'bg-accent',
                                        )}
                                    >
                                        <span className="w-12 shrink-0 font-mono font-semibold text-primary">
                                            {cie.code}
                                        </span>
                                        <span className="leading-snug text-muted-foreground">
                                            {cie.description}
                                        </span>
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}
                </>
            )}

            {children}
        </Field>
    );
}
