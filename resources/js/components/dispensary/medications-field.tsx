import { X } from 'lucide-react';
import { useId, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Command,
    CommandEmpty,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
} from '@/components/ui/command';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import type { DispensedMedication, MedicalKit } from '@/types';

type MedicationsFieldProps = {
    kits: MedicalKit[];
    /** What the care already handed out, when it is edited. */
    handedOut?: DispensedMedication[];
    errors: Record<string, string>;
};

type Row = Omit<DispensedMedication, 'quantity'> & { quantity: string };

const normalize = (text: string) =>
    text
        .normalize('NFD')
        .replace(/\p{Diacritic}/gu, '')
        .toLowerCase();

/**
 * Medications handed out in a care: the user searches the medical kit and
 * writes how many units of each. Only the kit and the quantity are sent.
 */
export default function MedicationsField({
    kits,
    handedOut = [],
    errors,
}: MedicationsFieldProps) {
    const id = useId();
    const [term, setTerm] = useState('');
    const [rows, setRows] = useState<Row[]>(() =>
        handedOut.map((item) => ({ ...item, quantity: String(item.quantity) })),
    );

    /** Units the care can have: the stock plus those it already took. */
    const available = (kitId: number) =>
        (kits.find((kit) => kit.id === kitId)?.stock ?? 0) +
        (handedOut.find((item) => item.medical_kit_id === kitId)?.quantity ??
            0);

    const words = normalize(term).split(/\s+/).filter(Boolean);
    const matches =
        words.length === 0
            ? []
            : kits.filter((kit) => {
                  const name = normalize(
                      `${kit.medication} ${kit.presentation}`,
                  );

                  return (
                      !rows.some((row) => row.medical_kit_id === kit.id) &&
                      words.every((word) => name.includes(word))
                  );
              });

    const add = (kit: MedicalKit) => {
        // A medication removed and added again keeps the name it had.
        const { medication, presentation, unit } =
            handedOut.find((item) => item.medical_kit_id === kit.id) ?? kit;

        setRows([
            ...rows,
            {
                medical_kit_id: kit.id,
                medication,
                presentation,
                unit,
                quantity: '1',
            },
        ]);
        setTerm('');
    };

    return (
        <fieldset className="grid gap-3 rounded-lg border p-3">
            <legend className="px-1 text-sm font-medium">
                Medicamentos entregados (opcional)
            </legend>

            {rows.map((row, index) => {
                const name = `${row.medication} ${row.presentation}`;
                const quantityId = `${id}-${row.medical_kit_id}`;
                const error =
                    errors[`medications.${index}.quantity`] ??
                    errors[`medications.${index}.medical_kit_id`];

                return (
                    <div key={row.medical_kit_id} className="grid gap-1">
                        <div className="flex items-center gap-2">
                            <input
                                type="hidden"
                                name={`medications[${index}][medical_kit_id]`}
                                value={row.medical_kit_id}
                            />
                            <Label
                                htmlFor={quantityId}
                                className="grid min-w-0 flex-1 gap-0.5 leading-normal font-normal"
                            >
                                <span className="text-sm">{name}</span>
                                <span className="text-xs text-muted-foreground">
                                    {row.unit} · Disponible:{' '}
                                    {available(row.medical_kit_id)}
                                </span>
                            </Label>
                            <Input
                                id={quantityId}
                                name={`medications[${index}][quantity]`}
                                type="number"
                                required
                                min={1}
                                max={available(row.medical_kit_id)}
                                value={row.quantity}
                                onChange={(event) =>
                                    setRows(
                                        rows.map((other) =>
                                            other === row
                                                ? {
                                                      ...row,
                                                      quantity:
                                                          event.target.value,
                                                  }
                                                : other,
                                        ),
                                    )
                                }
                                aria-invalid={!!error || undefined}
                                className="w-24"
                            />
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                aria-label={`Quitar ${name}`}
                                onClick={() =>
                                    setRows(
                                        rows.filter((other) => other !== row),
                                    )
                                }
                            >
                                <X />
                            </Button>
                        </div>
                        <InputError message={error} />
                    </div>
                );
            })}

            <Command
                shouldFilter={false}
                label="Buscar medicamento del botiquín"
                className={cn(
                    'h-auto border shadow-xs focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50',
                    words.length === 0 &&
                        '**:data-[slot=command-input-wrapper]:border-b-0',
                )}
            >
                <CommandInput
                    value={term}
                    onValueChange={setTerm}
                    placeholder={
                        kits.length === 0
                            ? 'El botiquín no tiene medicamentos registrados'
                            : 'Buscar en el botiquín, p. ej. paracetamol'
                    }
                    disabled={kits.length === 0}
                />
                <CommandList
                    className={cn('max-h-48', words.length === 0 && 'hidden')}
                >
                    <CommandEmpty className="py-4 text-muted-foreground">
                        No hay más medicamentos que coincidan con “{term.trim()}
                        ”.
                    </CommandEmpty>
                    <CommandGroup>
                        {matches.map((kit) => (
                            <CommandItem
                                key={kit.id}
                                value={String(kit.id)}
                                disabled={available(kit.id) === 0}
                                onSelect={() => add(kit)}
                                className="justify-between"
                            >
                                <span>
                                    {kit.medication} {kit.presentation}
                                </span>
                                <span className="shrink-0 text-xs text-muted-foreground tabular-nums">
                                    {available(kit.id) === 0
                                        ? 'Sin stock'
                                        : `${available(kit.id)} · ${kit.unit}`}
                                </span>
                            </CommandItem>
                        ))}
                    </CommandGroup>
                </CommandList>
            </Command>

            <InputError message={errors.medications} />
        </fieldset>
    );
}
