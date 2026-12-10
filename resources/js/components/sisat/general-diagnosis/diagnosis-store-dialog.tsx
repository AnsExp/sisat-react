import { TriangleAlert } from 'lucide-react';
import type { FormEvent } from 'react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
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
import EmployeeSummary from './employee-summary';
import { evaluationTypeLabels } from './types';
import type { DiagnosedEmployee, EvaluationType } from './types';

type DiagnosisStoreDialogProps = {
    /** Employee whose diagnosis is uploaded; closed while it is null. */
    employee: DiagnosedEmployee | null;
    onClose: () => void;
};

/**
 * Dialog to upload a diagnosis document of an employee with its exam type.
 *
 * Visual only: it closes without sending the file to the server yet.
 */
export default function DiagnosisStoreDialog({
    employee,
    onClose,
}: DiagnosisStoreDialogProps) {
    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        onClose();
    };

    return (
        <Dialog
            open={employee !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent className="sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>Subir documento de diagnóstico</DialogTitle>
                </DialogHeader>

                {employee && (
                    <form onSubmit={handleSubmit} className="grid gap-4">
                        <EmployeeSummary employee={employee} />

                        <Alert>
                            <TriangleAlert className="text-amber-500" />
                            <AlertDescription>
                                <p>
                                    Verifique que el documento corresponde a{' '}
                                    <span className="font-semibold">
                                        {employee.full_name}
                                    </span>{' '}
                                    (C.I. {employee.id_card}) antes de
                                    guardarlo.
                                </p>
                            </AlertDescription>
                        </Alert>

                        <Field>
                            <FieldLabel htmlFor="diagnosis-type">
                                Tipo de examen
                            </FieldLabel>
                            <Select name="type" required>
                                <SelectTrigger id="diagnosis-type">
                                    <SelectValue placeholder="Seleccione una opción..." />
                                </SelectTrigger>
                                <SelectContent>
                                    {(
                                        Object.entries(
                                            evaluationTypeLabels,
                                        ) as [EvaluationType, string][]
                                    ).map(([value, label]) => (
                                        <SelectItem key={value} value={value}>
                                            {label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </Field>

                        <Field>
                            <FieldLabel htmlFor="diagnosis-document">
                                Documento
                            </FieldLabel>
                            <Input
                                id="diagnosis-document"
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
                            <Button type="submit">
                                Guardar para {employee.full_name.split(' ')[0]}
                            </Button>
                        </DialogFooter>
                    </form>
                )}
            </DialogContent>
        </Dialog>
    );
}
