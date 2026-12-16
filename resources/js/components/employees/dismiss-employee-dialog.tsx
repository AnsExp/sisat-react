import { Form } from '@inertiajs/react';
import { TriangleAlert, UserX } from 'lucide-react';
import EmployeeController from '@/actions/App/Http/Controllers/EmployeeController';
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
    DialogTrigger,
} from '@/components/ui/dialog';
import { Field, FieldDescription, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import type { Employee } from '@/types';

/** Today as YYYY-MM-DD in the user's time zone. */
function today(): string {
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());

    return now.toISOString().slice(0, 10);
}

/**
 * Dismisses the employee on the chosen day. They leave the company's list
 * and metrics; their record and history are kept.
 */
export default function DismissEmployeeDialog({
    employee,
}: {
    employee: Employee;
}) {
    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button type="button" variant="outline" size="sm">
                    <UserX />
                    Despedir
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-2">
                        <TriangleAlert className="size-5 text-destructive" />
                        Despedir a {employee.full_name}
                    </DialogTitle>
                    <DialogDescription>
                        Dejará de aparecer en la lista de empleados y de contar
                        en las métricas desde esa fecha. Su ficha e historial
                        se conservan, y se puede readmitir desde el filtro
                        «Despedidos».
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...EmployeeController.dismiss.form(employee.key)}
                    className="grid gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <Field>
                                <FieldLabel htmlFor="fired-at">
                                    Fecha de despido
                                </FieldLabel>
                                <Input
                                    id="fired-at"
                                    name="fired_at"
                                    type="date"
                                    required
                                    defaultValue={today()}
                                    min={employee.hired_at ?? undefined}
                                    max={today()}
                                    aria-invalid={
                                        !!errors.fired_at || undefined
                                    }
                                />
                                <FieldDescription>
                                    Último día en la empresa.
                                </FieldDescription>
                                <InputError message={errors.fired_at} />
                            </Field>

                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button type="button" variant="outline">
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button
                                    type="submit"
                                    variant="destructive"
                                    disabled={processing}
                                >
                                    {processing && <Spinner />}
                                    Despedir
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
