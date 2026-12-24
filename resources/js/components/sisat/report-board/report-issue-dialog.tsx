import { Form } from '@inertiajs/react';
import DatePicker from '@/components/date-picker';
import InputError from '@/components/input-error';
import { today } from '@/components/sisat/case-board/format';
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
import { Spinner } from '@/components/ui/spinner';
import sisat from '@/routes/sisat';
import type { SisatActivity, SisatModule } from '@/types';
import type { Report } from './types';

type ReportIssueDialogProps = {
    module: SisatModule;
    activity: SisatActivity;
    report: Report;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Issues a report: when, to whom and the proof of its reception. */
export default function ReportIssueDialog({
    module,
    activity,
    report,
    open,
    onOpenChange,
}: ReportIssueDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Emitir «{report.period}»</DialogTitle>
                    <DialogDescription>
                        Una vez emitido, el informe ya no se puede cambiar ni
                        eliminar.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    action={sisat.result({ module, activity })}
                    transform={(data) => ({
                        ...data,
                        step: 'issue',
                        result: { id: report.id },
                    })}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <InputError message={errors['result.id']} />

                            <Field>
                                <FieldLabel htmlFor="report-date">
                                    Fecha de emisión
                                </FieldLabel>
                                <DatePicker
                                    id="report-date"
                                    name="date"
                                    required
                                    max={today()}
                                    defaultValue={today()}
                                    aria-invalid={!!errors.date || undefined}
                                />
                                <InputError message={errors.date} />
                            </Field>

                            <Field>
                                <FieldLabel htmlFor="report-to">
                                    Entregado a
                                </FieldLabel>
                                <Input
                                    id="report-to"
                                    name="to"
                                    required
                                    maxLength={160}
                                    placeholder="Ej.: Gerencia general"
                                    aria-invalid={!!errors.to || undefined}
                                />
                                <InputError message={errors.to} />
                            </Field>

                            <Field>
                                <FieldLabel htmlFor="report-document">
                                    Constancia de recepción (PDF, opcional)
                                </FieldLabel>
                                <Input
                                    id="report-document"
                                    name="document"
                                    type="file"
                                    accept="application/pdf"
                                    aria-invalid={
                                        !!errors.document || undefined
                                    }
                                />
                                <p className="text-xs text-muted-foreground">
                                    Tamaño máximo: 4 MB.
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
                                    Emitir
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
