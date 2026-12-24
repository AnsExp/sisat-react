import { X } from 'lucide-react';
import { useEffect, useId, useState } from 'react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import {
    Command,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
} from '@/components/ui/command';
import { Field, FieldLabel } from '@/components/ui/field';
import { Item, ItemActions, ItemContent } from '@/components/ui/item';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';

const DEBOUNCE_MS = 250;

/**
 * Results of a search that runs while the user types. `search` must be
 * stable (declared outside the component).
 */
export function useSearch<T>(
    term: string,
    search: (term: string, signal: AbortSignal) => Promise<T[]>,
) {
    const query = term.trim();
    const [found, setFound] = useState<{ query: string; items: T[] }>({
        query: '',
        items: [],
    });

    useEffect(() => {
        if (query === '') {
            return;
        }

        const controller = new AbortController();
        const timeout = window.setTimeout(() => {
            void search(query, controller.signal)
                .catch(() => [])
                .then((items) => {
                    if (!controller.signal.aborted) {
                        setFound({ query, items });
                    }
                });
        }, DEBOUNCE_MS);

        return () => {
            window.clearTimeout(timeout);
            controller.abort();
        };
    }, [query, search]);

    return {
        query,
        items: query === '' ? [] : found.items,
        isLoading: query !== '' && found.query !== query,
    };
}

type SearchFieldProps<T> = {
    label: string;
    placeholder: string;
    search: (term: string, signal: AbortSignal) => Promise<T[]>;
    selected: T | null | undefined;
    onSelectedChange: (item: T | undefined) => void;
    itemKey: (item: T) => string | number;
    renderItem: (item: T) => ReactNode;
    /** Accessible name of the button that removes the chosen one. */
    clearLabel: string;
    /** What is searched, in plural: "No hay {noun} que coincidan". */
    noun: string;
    invalid?: boolean;
    /** Hidden inputs, hints or errors, under the field. */
    children?: ReactNode;
};

/**
 * Field that searches on the server while the user types and keeps one of
 * the matches. Enter chooses the active match and never submits the form.
 */
export default function SearchField<T>({
    label,
    placeholder,
    search,
    selected,
    onSelectedChange,
    itemKey,
    renderItem,
    clearLabel,
    noun,
    invalid,
    children,
}: SearchFieldProps<T>) {
    const id = useId();
    const [term, setTerm] = useState('');
    const { query, items, isLoading } = useSearch(term, search);

    return (
        <Field>
            <FieldLabel htmlFor={id}>{label}</FieldLabel>

            {selected ? (
                <Item variant="outline" size="sm" className="p-2.5">
                    <ItemContent>{renderItem(selected)}</ItemContent>
                    <ItemActions>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            onClick={() => onSelectedChange(undefined)}
                            aria-label={clearLabel}
                            className="size-6 text-muted-foreground hover:text-destructive"
                        >
                            <X />
                        </Button>
                    </ItemActions>
                </Item>
            ) : (
                <Command
                    shouldFilter={false}
                    label={label}
                    className={cn(
                        'h-auto border shadow-xs focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50',
                        query === '' &&
                            '**:data-[slot=command-input-wrapper]:border-b-0',
                        invalid && 'border-destructive',
                    )}
                >
                    <CommandInput
                        id={id}
                        value={term}
                        onValueChange={setTerm}
                        placeholder={placeholder}
                        aria-invalid={invalid || undefined}
                    />
                    <CommandList
                        className={cn('max-h-60', query === '' && 'hidden')}
                    >
                        {items.length > 0 ? (
                            <CommandGroup>
                                {items.map((item) => (
                                    <CommandItem
                                        key={itemKey(item)}
                                        value={String(itemKey(item))}
                                        onSelect={() => {
                                            onSelectedChange(item);
                                            setTerm('');
                                        }}
                                    >
                                        {renderItem(item)}
                                    </CommandItem>
                                ))}
                            </CommandGroup>
                        ) : (
                            <p className="flex justify-center px-3 py-4 text-center text-sm text-muted-foreground">
                                {isLoading ? (
                                    <Spinner />
                                ) : (
                                    `No hay ${noun} que coincidan con “${query}”.`
                                )}
                            </p>
                        )}
                    </CommandList>
                </Command>
            )}

            {children}
        </Field>
    );
}
