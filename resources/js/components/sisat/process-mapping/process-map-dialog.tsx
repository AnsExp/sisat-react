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
import { Field, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import type { MappedProcess } from './types';

type ProcessMapDialogProps = {
    /** Process whose map is uploaded; the dialog is closed while it is null. */
    process: MappedProcess | null;
    onClose: () => void;
};

/**
 * Dialog to upload the document with the map of a process.
 *
 * Visual only: it closes without sending the file to the server yet.
 */
export default function ProcessMapDialog({
    process,
    onClose,
}: ProcessMapDialogProps) {
    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        onClose();
    };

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

                <form onSubmit={handleSubmit} className="grid gap-4">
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
                    </Field>

                    <DialogFooter>
                        <DialogClose asChild>
                            <Button type="button" variant="ghost">
                                Cancelar
                            </Button>
                        </DialogClose>
                        <Button type="submit">Guardar</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
