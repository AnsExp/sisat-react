import { Form } from "@inertiajs/react";
import type { ReactNode } from "react";
import EmployeeVitalSignController from "@/actions/App/Http/Controllers/EmployeeVitalSignController";
import InputError from "@/components/input-error";
import { Button } from "@/components/ui/button";
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from "@/components/ui/dialog";
import { Field, FieldLabel } from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import { Spinner } from "@/components/ui/spinner";
import type { BloodType, Employee, Laterality } from "@/types";

type EmployeeVitalSignsDialogProps = {
    employee: Employee;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Optional element that opens the dialog (e.g. a button). */
    trigger?: ReactNode;
};

const lateralityOptions: { value: Laterality; label: string }[] = [
    { value: "right", label: "Diestro" },
    { value: "left", label: "Zurdo" },
    { value: "both", label: "Ambidiestro" },
];

const bloodTypeOptions: BloodType[] = [
    "O+",
    "O-",
    "A+",
    "A-",
    "B+",
    "B-",
    "AB+",
    "AB-",
];

/**
 * Dialog with the medical information of the employee (height, weight,
 * laterality and blood type). It closes itself once the server saves it.
 */
export default function EmployeeVitalSignsDialog({
    employee,
    open,
    onOpenChange,
    trigger,
}: EmployeeVitalSignsDialogProps) {
    const vitalSigns = employee.vital_signs;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            {trigger && <DialogTrigger asChild>{trigger}</DialogTrigger>}

            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Información médica</DialogTitle>
                    <DialogDescription>
                        Actualiza las medidas y datos médicos del empleado.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...EmployeeVitalSignController.form(employee)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field>
                                    <FieldLabel htmlFor="employee-height">
                                        Altura (cm)
                                    </FieldLabel>
                                    <Input
                                        id="employee-height"
                                        name="height"
                                        type="number"
                                        inputMode="decimal"
                                        step="0.1"
                                        min={30}
                                        max={250}
                                        placeholder="170"
                                        defaultValue={vitalSigns?.height ?? ""}
                                        aria-invalid={
                                            !!errors.height || undefined
                                        }
                                    />
                                    <InputError message={errors.height} />
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="employee-weight">
                                        Peso (kg)
                                    </FieldLabel>
                                    <Input
                                        id="employee-weight"
                                        name="weight"
                                        type="number"
                                        inputMode="decimal"
                                        step="0.1"
                                        min={1}
                                        max={400}
                                        placeholder="70"
                                        defaultValue={vitalSigns?.weight ?? ""}
                                        aria-invalid={
                                            !!errors.weight || undefined
                                        }
                                    />
                                    <InputError message={errors.weight} />
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="employee-laterality">
                                        Lateralidad
                                    </FieldLabel>
                                    <Select
                                        name="laterality"
                                        defaultValue={
                                            vitalSigns?.laterality ?? ""
                                        }
                                    >
                                        <SelectTrigger
                                            id="employee-laterality"
                                            className="w-full"
                                            aria-invalid={
                                                !!errors.laterality || undefined
                                            }
                                        >
                                            <SelectValue placeholder="Selecciona" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {lateralityOptions.map((option) => (
                                                <SelectItem
                                                    key={option.value}
                                                    value={option.value}
                                                >
                                                    {option.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.laterality} />
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="employee-blood-type">
                                        Tipo de sangre
                                    </FieldLabel>
                                    <Select
                                        name="blood_type"
                                        defaultValue={
                                            vitalSigns?.blood_type ?? ""
                                        }
                                    >
                                        <SelectTrigger
                                            id="employee-blood-type"
                                            className="w-full"
                                            aria-invalid={
                                                !!errors.blood_type || undefined
                                            }
                                        >
                                            <SelectValue placeholder="Selecciona" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {bloodTypeOptions.map(
                                                (bloodType) => (
                                                    <SelectItem
                                                        key={bloodType}
                                                        value={bloodType}
                                                    >
                                                        {bloodType}
                                                    </SelectItem>
                                                ),
                                            )}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.blood_type} />
                                </Field>
                            </div>

                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button type="button" variant="outline">
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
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
