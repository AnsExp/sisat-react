import InputError from '@/components/input-error';
import SearchField from '@/components/search-field';
import { searchPageProp } from '@/lib/search-page-prop';
import type { Ciuo } from '@/types';

type CiuoSearchFieldProps = {
    /** Occupation selected, or undefined when there is none. */
    selected: Ciuo | undefined;
    onSelectedChange: (ciuo: Ciuo | undefined) => void;
    error?: string;
};

const searchCiuos = searchPageProp<Ciuo>('ciuo', 'ciuos');

/**
 * CIUO occupation field of the employee form. The chosen code is sent as
 * `ciuo[code]`. The page must offer the optional `ciuos` prop, which answers
 * the `ciuo` query.
 */
export default function CiuoSearchField({
    selected,
    onSelectedChange,
    error,
}: CiuoSearchFieldProps) {
    return (
        <SearchField
            label="Ocupación (CIUO)"
            placeholder="Código o título, p. ej. 2211 o médico"
            search={searchCiuos}
            selected={selected}
            onSelectedChange={onSelectedChange}
            itemKey={(ciuo) => ciuo.code}
            renderItem={(ciuo) => (
                <span className="flex gap-2 text-xs">
                    <span className="w-12 shrink-0 font-mono font-semibold text-primary">
                        {ciuo.code}
                    </span>
                    <span className="leading-snug text-muted-foreground">
                        {ciuo.title}
                    </span>
                </span>
            )}
            clearLabel="Quitar ocupación"
            noun="ocupaciones"
            invalid={!!error}
        >
            {selected && (
                <input type="hidden" name="ciuo[code]" value={selected.code} />
            )}
            <InputError message={error} />
        </SearchField>
    );
}
