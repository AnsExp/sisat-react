import { router } from '@inertiajs/react';
import { Search, X } from 'lucide-react';
import { useState } from 'react';
import type { KeyboardEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Field, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import type { Ciuo } from '@/types';

type CiuoSearchFieldProps = {
    /** Occupation selected, or undefined when there is none. */
    selected: Ciuo | undefined;
    onSelectedChange: (ciuo: Ciuo | undefined) => void;
    error?: string;
};

/**
 * CIUO occupation field of the employee form. The user types part of a code
 * or a title, searches, and picks one of the matches; the chosen code is
 * sent as `ciuo[code]`. The page must offer the optional `ciuos` prop, which
 * answers the `ciuo` query.
 */
export default function CiuoSearchField({
    selected,
    onSelectedChange,
    error,
}: CiuoSearchFieldProps) {
    const [term, setTerm] = useState('');
    const [results, setResults] = useState<Ciuo[]>([]);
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
            data: { ciuo: trimmedTerm },
            only: ['ciuos'],
            onStart: () => setSearching(true),
            onFinish: () => setSearching(false),
            onSuccess: (page) => {
                setResults(page.props.ciuos as Ciuo[]);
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

    const select = (ciuo: Ciuo) => {
        onSelectedChange(ciuo);
        setResults([]);
        setSearchedTerm(null);
        setTerm('');
    };

    return (
        <Field>
            <FieldLabel htmlFor="employee-ciuo">Ocupación (CIUO)</FieldLabel>

            {selected ? (
                <Card className="flex-row items-start justify-between gap-2 rounded-lg p-2.5">
                    <div className="grid gap-1">
                        <span className="font-mono text-xs font-semibold text-primary">
                            {selected.code}
                        </span>
                        <span className="text-xs leading-snug text-muted-foreground">
                            {selected.title}
                        </span>
                    </div>

                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        onClick={() => onSelectedChange(undefined)}
                        aria-label="Quitar ocupación"
                        className="h-6 w-6 shrink-0 rounded-full text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                    >
                        <X className="h-3.5 w-3.5" />
                    </Button>

                    <input
                        type="hidden"
                        name="ciuo[code]"
                        value={selected.code}
                    />
                </Card>
            ) : (
                <>
                    <div className="flex gap-2">
                        <Input
                            id="employee-ciuo"
                            value={term}
                            onChange={(event) => setTerm(event.target.value)}
                            onKeyDown={handleKeyDown}
                            placeholder="Código o título, p. ej. 2211 o médico"
                            aria-invalid={!!error || undefined}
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
                            No hay ocupaciones que coincidan con “{searchedTerm}
                            ”.
                        </p>
                    )}

                    {results.length > 0 && (
                        <ul
                            role="listbox"
                            aria-label="Ocupaciones encontradas"
                            className="flex max-h-60 flex-col gap-1.5 overflow-y-auto"
                        >
                            {results.map((ciuo) => (
                                <li key={ciuo.id} role="option">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => select(ciuo)}
                                        className="h-auto w-full flex-col items-start gap-1 rounded-lg p-2.5 text-left font-normal whitespace-normal hover:bg-accent"
                                    >
                                        <span className="font-mono text-xs font-semibold text-primary">
                                            {ciuo.code}
                                        </span>
                                        <span className="text-xs leading-snug text-muted-foreground">
                                            {ciuo.title}
                                        </span>
                                    </Button>
                                </li>
                            ))}
                        </ul>
                    )}
                </>
            )}

            <InputError message={error} />
        </Field>
    );
}
