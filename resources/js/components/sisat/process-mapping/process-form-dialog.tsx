import type { ReactNode, SubmitEvent } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Field, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import sisat from '@/routes/sisat';
import { Company, SisatActivity, SisatModule } from '@/types';
import { Form } from '@inertiajs/react';

type ProcessFormDialogProps = {
    company: Company;
    module: SisatModule;
    activity: SisatActivity;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Optional element that opens the dialog (e.g. a button). */
    trigger?: ReactNode;
};

/**
 * Dialog to register a new process of the company.
 *
 * Visual only: it closes without sending the data to the server yet.
 */
export default function ProcessFormDialog({
    open,
    onOpenChange,
    trigger,
    company,
    module,
    activity,
}: ProcessFormDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            {trigger && <DialogTrigger asChild>{trigger}</DialogTrigger>}

            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Nuevo proceso</DialogTitle>
                    <DialogDescription>
                        Describe la actividad o método de trabajo que se
                        mapeará.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    action={sisat.result({
                        company,
                        module,
                        activity,
                    })}
                    onSuccess={(e) => {
                        onOpenChange(false);
                    }}
                    className="grid gap-4"
                >
                    <input name="step" type="hidden" value="store" />
                    <Field>
                        <FieldLabel htmlFor="process-name">
                            Nombre del proceso
                        </FieldLabel>
                        <Input
                            id="process-name"
                            name="name"
                            placeholder="Ej.: Mover producto"
                            required
                            minLength={3}
                            maxLength={255}
                        />
                    </Field>

                    <DialogFooter>
                        <DialogClose asChild>
                            <Button type="button" variant="ghost">
                                Cancelar
                            </Button>
                        </DialogClose>
                        <Button type="submit">Guardar</Button>
                    </DialogFooter>
                </Form>
            </DialogContent>
        </Dialog>
    );
}
