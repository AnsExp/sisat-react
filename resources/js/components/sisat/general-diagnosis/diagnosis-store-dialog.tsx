import { TriangleAlert } from 'lucide-react';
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
import type { EvaluationType } from './types';
import { Employee, SisatActivity, SisatModule } from '@/types';
import { Form } from '@inertiajs/react';
import sisat from '@/routes/sisat';

type DiagnosisStoreDialogProps = {
    employee: Employee | null;
    /** Name of the diagnosis in the title. */
    diagnosisName: string;
    module: SisatModule;
    activity: SisatActivity;
    onClose: () => void;
};

export default function DiagnosisStoreDialog({
    module,
    activity,
    employee,
    diagnosisName,
    onClose,
}: DiagnosisStoreDialogProps) {
    return (
        <Dialog
            open={employee !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent className="sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>
                        Subir documento de {diagnosisName}
                    </DialogTitle>
                </DialogHeader>

                {employee && (
                    <Form
                        action={sisat.result({ module, activity })}
                        className="grid gap-4"
                        onSuccess={() => onClose()}
                    >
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

                        <input
                            name="employee[id]"
                            type="hidden"
                            value={employee.id}
                        />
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
                    </Form>
                )}
            </DialogContent>
        </Dialog>
    );
}
