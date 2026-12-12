import { Form } from '@inertiajs/react';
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
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import sisat from '@/routes/sisat';
import type { SisatActivity, SisatModule } from '@/types';

type DocumentVersionDialogProps = {
    module: SisatModule;
    activity: SisatActivity;
    suggestions: string[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Uploads a new version of the document; the previous ones are kept. */
export default function DocumentVersionDialog({
    module,
    activity,
    suggestions,
    open,
    onOpenChange,
}: DocumentVersionDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Subir nueva versión</DialogTitle>
                    <DialogDescription>
                        Las versiones anteriores se conservan.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    action={sisat.result({ module, activity })}
                    transform={(data) => ({ ...data, step: 'version' })}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <Field>
                                <FieldLabel htmlFor="version-name">
                                    Documento
                                </FieldLabel>
                                <Input
                                    id="version-name"
                                    name="name"
                                    required
                                    maxLength={160}
                                    list="version-suggestions"
                                    placeholder="Escribe o elige una sugerencia"
                                    aria-invalid={!!errors.name || undefined}
                                />
                                <datalist id="version-suggestions">
                                    {suggestions.map((suggestion) => (
                                        <option
                                            key={suggestion}
                                            value={suggestion}
                                        />
                                    ))}
                                </datalist>
                                <InputError message={errors.name} />
                            </Field>

                            <Field>
                                <FieldLabel htmlFor="version-notes">
                                    Cambios de esta versión (opcional)
                                </FieldLabel>
                                <Textarea
                                    id="version-notes"
                                    name="notes"
                                    rows={3}
                                    maxLength={1000}
                                    aria-invalid={!!errors.notes || undefined}
                                />
                                <InputError message={errors.notes} />
                            </Field>

                            <Field>
                                <FieldLabel htmlFor="version-document">
                                    Archivo (PDF)
                                </FieldLabel>
                                <Input
                                    id="version-document"
                                    name="document"
                                    type="file"
                                    required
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
                                    Subir
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
