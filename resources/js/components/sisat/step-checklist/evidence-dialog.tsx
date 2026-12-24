import { useCanRecordActivity } from '@/hooks/use-can-record-activity';
import { Form } from '@inertiajs/react';
import { FileText } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Field, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { document } from '@/routes';
import sisat from '@/routes/sisat';
import type { SisatActivity, SisatModule } from '@/types';
import type { ChecklistItem, ChecklistStep } from './types';

type EvidenceDialogProps = {
    module: SisatModule;
    activity: SisatActivity;
    steps: ChecklistStep[];
    /** Item whose evidences are shown; the dialog is closed while it is null. */
    item: ChecklistItem | null;
    onClose: () => void;
};

/**
 * Evidences of an item: the documents already attached, to download, and
 * a form to attach a new one to one of its steps.
 */
export default function EvidenceDialog({
    module,
    activity,
    steps,
    item,
    onClose,
}: EvidenceDialogProps) {
    const canRecord = useCanRecordActivity();
    const stepLabel = (value: string): string =>
        steps.find((step) => step.value === value)?.label ?? value;

    return (
        <Dialog
            open={item !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Evidencias</DialogTitle>
                    <DialogDescription>{item?.name}</DialogDescription>
                </DialogHeader>

                {item && item.evidences.length > 0 && (
                    <ul className="divide-y rounded-lg border">
                        {item.evidences.map((evidence) => (
                            <li
                                key={`${evidence.step}-${evidence.id}`}
                                className="flex items-center gap-3 px-3 py-2 text-sm"
                            >
                                <FileText className="size-4 shrink-0 text-muted-foreground" />
                                <a
                                    href={document(evidence).url}
                                    className="min-w-0 flex-1 truncate underline-offset-4 hover:underline"
                                >
                                    {evidence.filename}
                                </a>
                                <span className="shrink-0 text-xs text-muted-foreground">
                                    {stepLabel(evidence.step)}
                                </span>
                            </li>
                        ))}
                    </ul>
                )}

                {canRecord && item && (
                    <Form
                        action={sisat.result({ module, activity })}
                        options={{ preserveScroll: true }}
                        onSuccess={onClose}
                        className="grid gap-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <input
                                    type="hidden"
                                    name="step"
                                    value="evidence"
                                />
                                <input
                                    type="hidden"
                                    name="result[id]"
                                    value={item.id}
                                />
                                <InputError message={errors['result.id']} />

                                <Field>
                                    <FieldLabel htmlFor="evidence-step">
                                        Evidencia de
                                    </FieldLabel>
                                    <Select name="stage" required>
                                        <SelectTrigger
                                            id="evidence-step"
                                            className="w-full"
                                            aria-invalid={
                                                !!errors.stage || undefined
                                            }
                                        >
                                            <SelectValue placeholder="Selecciona el paso" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {steps.map((step) => (
                                                <SelectItem
                                                    key={step.value}
                                                    value={step.value}
                                                >
                                                    {step.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.stage} />
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="evidence-document">
                                        Archivo
                                    </FieldLabel>
                                    <Input
                                        id="evidence-document"
                                        name="document"
                                        type="file"
                                        required
                                        aria-invalid={
                                            !!errors.document || undefined
                                        }
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        Tamaño máximo: 2 MB.
                                    </p>
                                    <InputError message={errors.document} />
                                </Field>

                                <DialogFooter>
                                    <DialogClose asChild>
                                        <Button type="button" variant="ghost">
                                            Cancelar
                                        </Button>
                                    </DialogClose>
                                    <Button type="submit" disabled={processing}>
                                        {processing && <Spinner />}
                                        Guardar evidencia
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                )}
            </DialogContent>
        </Dialog>
    );
}
