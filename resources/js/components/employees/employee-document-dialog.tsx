import { Form } from '@inertiajs/react';
import { Upload } from 'lucide-react';
import { useState } from 'react';
import EmployeeDocumentController from '@/actions/App/Http/Controllers/EmployeeDocumentController';
import DatePicker from '@/components/date-picker';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { isoDate } from '@/components/vulnerability-groups/date-range';
import type { Employee } from '@/types';

export type EmployeeDocumentType = {
    value: string;
    label: string;
    is_medical: boolean;
};

/**
 * Uploads a document to the record of the employee, with its type and date.
 */
export default function EmployeeDocumentDialog({
    employee,
    types,
}: {
    employee: Employee;
    /** The types the user can upload. */
    types: EmployeeDocumentType[];
}) {
    const [open, setOpen] = useState(false);
    const [type, setType] = useState('');
    const selected = types.find(({ value }) => value === type);

    const changeOpen = (next: boolean) => {
        setOpen(next);
        setType('');
    };

    return (
        <Dialog open={open} onOpenChange={changeOpen}>
            <DialogTrigger asChild>
                <Button type="button" variant="outline" size="sm">
                    <Upload />
                    Subir documento
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Subir documento</DialogTitle>
                    <DialogDescription>
                        Se guardará en la ficha de {employee.full_name} (C.I.{' '}
                        {employee.id_card}).
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...EmployeeDocumentController.store.form(employee.key)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => changeOpen(false)}
                    className="grid gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <Field>
                                <FieldLabel htmlFor="document-type">
                                    Tipo de documento
                                </FieldLabel>
                                <Select value={type} onValueChange={setType}>
                                    <SelectTrigger
                                        id="document-type"
                                        aria-invalid={
                                            !!errors.type || undefined
                                        }
                                    >
                                        <SelectValue placeholder="Selecciona el tipo" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {types.map(({ value, label }) => (
                                            <SelectItem
                                                key={value}
                                                value={value}
                                            >
                                                {label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <input type="hidden" name="type" value={type} />
                                {selected?.is_medical && (
                                    <FieldDescription>
                                        Documento médico: solo lo verá quien
                                        tenga permiso para datos de salud.
                                    </FieldDescription>
                                )}
                                <InputError message={errors.type} />
                            </Field>

                            <Field>
                                <FieldLabel htmlFor="document-date">
                                    Fecha del documento
                                </FieldLabel>
                                <DatePicker
                                    id="document-date"
                                    name="date"
                                    required
                                    defaultValue={isoDate(new Date())}
                                    max={isoDate(new Date())}
                                    aria-invalid={!!errors.date || undefined}
                                />
                                <FieldDescription>
                                    La que consta en el documento, no la de hoy.
                                </FieldDescription>
                                <InputError message={errors.date} />
                            </Field>

                            <Field>
                                <FieldLabel htmlFor="document-file">
                                    Archivo
                                </FieldLabel>
                                <Input
                                    id="document-file"
                                    name="document"
                                    type="file"
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    required
                                    aria-invalid={
                                        !!errors.document || undefined
                                    }
                                />
                                <FieldDescription>
                                    PDF, JPG o PNG de hasta 5 MB.
                                </FieldDescription>
                                <InputError message={errors.document} />
                            </Field>

                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button type="button" variant="outline">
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
