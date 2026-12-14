import { FileUp } from 'lucide-react';
import type { FormEvent } from 'react';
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
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import type { MappedProcess } from './types';
import { Form } from '@inertiajs/react';
import { Company, SisatActivity, SisatModule } from '@/types';
import sisat from '@/routes/sisat';

type ProcessMapDialogProps = {
    company: Company;
    module: SisatModule;
    activity: SisatActivity;
    /** Process whose map is uploaded; the dialog is closed while it is null. */
    process: MappedProcess | null;
    /** Closes the dialog: called on cancel and once the map is uploaded. */
    onClose: () => void;
};

/**
 * Dialog to upload the document with the map of a process. It closes itself
 * once the server accepts the file.
 */
export default function ProcessMapDialog({
    process,
    onClose,
    company,
    module,
    activity,
}: ProcessMapDialogProps) {
    return (
        <Dialog
            open={process !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Mapa del proceso</DialogTitle>
                    <DialogDescription>{process?.name}</DialogDescription>
                </DialogHeader>

                <Form
                    action={sisat.result({
                        company,
                        module,
                        activity,
                    })}
                    onSuccess={onClose}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <input
                                type="hidden"
                                name="result[id]"
                                value={process?.id}
                            />
                            <input type="hidden" name="step" value="map" />
                            <Field>
                                <FieldLabel htmlFor="process-map-document">
                                    <FileUp className="size-4" />
                                    Archivo
                                </FieldLabel>
                                <Input
                                    id="process-map-document"
                                    name="document"
                                    type="file"
                                    required
                                />
                                <p className="text-xs text-muted-foreground">
                                    Tamaño máximo: 2 MB.
                                </p>
                                <FieldError>{errors.document}</FieldError>
                            </Field>

                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button type="button" variant="ghost">
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    Guardar
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
