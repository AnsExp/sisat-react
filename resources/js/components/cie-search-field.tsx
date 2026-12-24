import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import SearchField from '@/components/search-field';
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
    const [selected, setSelected] = useState<Cie | undefined>(
        defaultCode ? { code: defaultCode, description: '' } : undefined,
    );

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

    return (
        <SearchField
            label={label}
            placeholder="Código o descripción, p. ej. J06.9 o faringitis"
            search={fetchCies}
            selected={selected}
            onSelectedChange={setSelected}
            itemKey={(cie) => cie.code}
            renderItem={(cie) => (
                <span className="flex gap-2 text-xs">
                    <span className="w-12 shrink-0 font-mono font-semibold text-primary">
                        {cie.code}
                    </span>
                    <span className="leading-snug text-muted-foreground">
                        {cie.description}
                    </span>
                </span>
            )}
            clearLabel="Quitar diagnóstico"
            noun="diagnósticos"
            invalid={invalid}
        >
            <input type="hidden" name={name} value={selected?.code ?? ''} />
            {descriptionName && (
                <input
                    type="hidden"
                    name={descriptionName}
                    value={selected?.description ?? ''}
                />
            )}
            {children}
        </SearchField>
    );
}
