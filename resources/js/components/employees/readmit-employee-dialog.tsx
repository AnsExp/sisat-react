import { Form } from '@inertiajs/react';
import { UserCheck } from 'lucide-react';
import EmployeeController from '@/actions/App/Http/Controllers/EmployeeController';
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
import { Spinner } from '@/components/ui/spinner';
import type { Employee } from '@/types';

/**
 * Asks for confirmation and readmits a dismissed employee: the date of
 * dismissal is cleared and they work in the company again.
 */
export default function ReadmitEmployeeDialog({
    employee,
}: {
    employee: Employee;
}) {
    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button type="button" variant="outline" size="sm">
                    <UserCheck />
                    Readmitir
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Readmitir a {employee.full_name}</DialogTitle>
                    <DialogDescription>
                        Se borra la fecha de despido: vuelve a aparecer en la
                        lista de empleados y a contar en las métricas. Su
                        historial se mantiene.
                    </DialogDescription>
                </DialogHeader>

                <Form {...EmployeeController.readmit.form(employee.key)}>
                    {({ processing }) => (
                        <DialogFooter>
                            <DialogClose asChild>
                                <Button type="button" variant="outline">
                                    Cancelar
                                </Button>
                            </DialogClose>
                            <Button type="submit" disabled={processing}>
                                {processing && <Spinner />}
                                Readmitir
                            </Button>
                        </DialogFooter>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
