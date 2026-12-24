import { Form } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import RiskMatrixController from '@/actions/App/Http/Controllers/RiskMatrixController';
import DatePicker from '@/components/date-picker';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Empty, EmptyDescription } from '@/components/ui/empty';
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
import { Textarea } from '@/components/ui/textarea';
import type {
    Hazard,
    HazardConsequence,
    Probability,
    RiskMatrix,
    RiskMatrixOption,
    RiskMatrixOptions,
    RiskMatrixWorkspace,
} from '@/types';
import { assessRisk } from './risk-level';
import RiskLevelBadge from './risk-level-badge';

type HazardFormDialogProps = {
    matrix: RiskMatrix;
    /** Hazard to edit; without one, the dialog registers a new hazard. */
    hazard: Hazard | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    workspaces: RiskMatrixWorkspace[];
    options: RiskMatrixOptions;
};

type HazardFormProps = Omit<HazardFormDialogProps, 'open' | 'onOpenChange'> & {
    onClose: () => void;
};

/** Value of the "none" option: Radix Select items can not use ''. */
const noneOption = 'none';

type ControlRow = { key: number; type: string; description: string };

/**
 * Registers or edits a hazard of the matrix: where it is, what it is, its
 * probability and consequence (the level is shown as they change; the server
 * computes it again), the controls by hierarchy and their follow-up.
 */
export default function HazardFormDialog({
    open,
    onOpenChange,
    ...props
}: HazardFormDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-3xl">
                {open && (
                    <HazardForm
                        key={props.hazard?.id ?? 'new'}
                        onClose={() => onOpenChange(false)}
                        {...props}
                    />
                )}
            </DialogContent>
        </Dialog>
    );
}

/**
 * A select of options whose value is sent in a hidden input, as the Radix
 * select does not send it by itself.
 */
function OptionSelect({
    id,
    name,
    value,
    onChange,
    options,
    placeholder = 'Selecciona',
    error,
    disabled = false,
}: {
    id: string;
    name: string;
    value: string;
    onChange: (value: string) => void;
    options: RiskMatrixOption[];
    placeholder?: string;
    error?: string;
    disabled?: boolean;
}) {
    return (
        <>
            <Select value={value} onValueChange={onChange} disabled={disabled}>
                <SelectTrigger
                    id={id}
                    className="w-full"
                    aria-invalid={!!error || undefined}
                >
                    <SelectValue placeholder={placeholder} />
                </SelectTrigger>
                <SelectContent>
                    {options.map((option) => (
                        <SelectItem key={option.value} value={option.value}>
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            <input
                type="hidden"
                name={name}
                value={value === noneOption ? '' : value}
            />
            <InputError message={error} />
        </>
    );
}

function HazardForm({
    matrix,
    hazard,
    workspaces,
    options,
    onClose,
}: HazardFormProps) {
    const [workspaceId, setWorkspaceId] = useState(
        hazard?.workspace_id ? String(hazard.workspace_id) : noneOption,
    );
    const [positionId, setPositionId] = useState(
        hazard?.position_id ? String(hazard.position_id) : noneOption,
    );
    const [hazardType, setHazardType] = useState(hazard?.hazard_type ?? '');
    const [probability, setProbability] = useState<string>(
        hazard?.probability ?? '',
    );
    const [consequence, setConsequence] = useState<string>(
        hazard?.consequence ?? '',
    );
    const [status, setStatus] = useState<string>(hazard?.status ?? 'pending');
    const [controls, setControls] = useState<ControlRow[]>(() =>
        (hazard?.controls ?? []).map((control, index) => ({
            key: index,
            type: control.type,
            description: control.description,
        })),
    );
    const [nextKey, setNextKey] = useState(hazard?.controls.length ?? 0);

    const workspaceOptions: RiskMatrixOption[] = [
        { value: noneOption, label: 'Toda la empresa' },
        ...workspaces.map((workspace) => ({
            value: String(workspace.id),
            label: workspace.name,
        })),
    ];
    const positionOptions: RiskMatrixOption[] = [
        { value: noneOption, label: 'Todos los puestos' },
        ...(
            workspaces.find((workspace) => String(workspace.id) === workspaceId)
                ?.positions ?? []
        ).map((position) => ({
            value: String(position.id),
            label: position.name,
        })),
    ];
    const level =
        probability && consequence
            ? options.levels.find(
                  (option) =>
                      option.value ===
                      assessRisk(
                          probability as Probability,
                          consequence as HazardConsequence,
                      ),
              )
            : undefined;

    const addControl = () => {
        setControls([
            ...controls,
            { key: nextKey, type: options.controls[0].value, description: '' },
        ]);
        setNextKey(nextKey + 1);
    };

    const changeControl = (key: number, changes: Partial<ControlRow>) =>
        setControls(
            controls.map((control) =>
                control.key === key ? { ...control, ...changes } : control,
            ),
        );

    const form = hazard
        ? RiskMatrixController.updateHazard.form({
              riskMatrix: matrix.id,
              hazard: hazard.id,
          })
        : RiskMatrixController.storeHazard.form(matrix.id);

    return (
        <>
            <DialogHeader>
                <DialogTitle>
                    {hazard ? 'Editar peligro' : 'Registrar peligro'}
                </DialogTitle>
                <DialogDescription>
                    Versión {matrix.version}. El nivel de riesgo se calcula con
                    la probabilidad y la consecuencia (método general del
                    INSHT).
                </DialogDescription>
            </DialogHeader>

            <Form
                {...form}
                options={{ preserveScroll: true }}
                onSuccess={onClose}
                className="grid gap-4"
            >
                {({ errors, processing }) => (
                    <>
                        <div className="grid gap-4 sm:grid-cols-3">
                            <Field>
                                <FieldLabel htmlFor="hazard-workspace">
                                    Área
                                </FieldLabel>
                                <OptionSelect
                                    id="hazard-workspace"
                                    name="workspace_id"
                                    value={workspaceId}
                                    onChange={(value) => {
                                        setWorkspaceId(value);
                                        setPositionId(noneOption);
                                    }}
                                    options={workspaceOptions}
                                    error={errors.workspace_id}
                                />
                            </Field>
                            <Field>
                                <FieldLabel htmlFor="hazard-position">
                                    Puesto expuesto
                                </FieldLabel>
                                <OptionSelect
                                    id="hazard-position"
                                    name="position_id"
                                    value={positionId}
                                    onChange={setPositionId}
                                    options={positionOptions}
                                    error={errors.position_id}
                                    disabled={workspaceId === noneOption}
                                />
                            </Field>
                            <Field>
                                <FieldLabel htmlFor="hazard-process">
                                    Proceso (opcional)
                                </FieldLabel>
                                <Input
                                    id="hazard-process"
                                    name="process"
                                    maxLength={255}
                                    defaultValue={hazard?.process ?? ''}
                                />
                                <InputError message={errors.process} />
                            </Field>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-3">
                            <Field>
                                <FieldLabel htmlFor="hazard-type">
                                    Tipo de peligro
                                </FieldLabel>
                                <OptionSelect
                                    id="hazard-type"
                                    name="hazard_type"
                                    value={hazardType}
                                    onChange={setHazardType}
                                    options={options.hazard_types}
                                    placeholder="Selecciona el tipo"
                                    error={errors.hazard_type}
                                />
                            </Field>
                            <Field>
                                <FieldLabel htmlFor="hazard-risk-factor">
                                    Factor de riesgo
                                </FieldLabel>
                                <Input
                                    id="hazard-risk-factor"
                                    name="risk_factor"
                                    required
                                    maxLength={255}
                                    placeholder="p. ej. Ruido, atrapamiento"
                                    defaultValue={hazard?.risk_factor}
                                    aria-invalid={
                                        !!errors.risk_factor || undefined
                                    }
                                />
                                <InputError message={errors.risk_factor} />
                            </Field>
                            <Field>
                                <FieldLabel htmlFor="hazard-exposed-workers">
                                    Trabajadores expuestos
                                </FieldLabel>
                                <Input
                                    id="hazard-exposed-workers"
                                    name="exposed_workers"
                                    type="number"
                                    required
                                    min={1}
                                    defaultValue={hazard?.exposed_workers ?? 1}
                                    aria-invalid={
                                        !!errors.exposed_workers || undefined
                                    }
                                />
                                <InputError message={errors.exposed_workers} />
                            </Field>
                        </div>

                        <Field>
                            <FieldLabel htmlFor="hazard-description">
                                Descripción del peligro
                            </FieldLabel>
                            <Textarea
                                id="hazard-description"
                                name="description"
                                required
                                rows={2}
                                maxLength={2000}
                                defaultValue={hazard?.description}
                                aria-invalid={!!errors.description || undefined}
                            />
                            <InputError message={errors.description} />
                        </Field>

                        <div className="grid gap-4 sm:grid-cols-3">
                            <Field>
                                <FieldLabel htmlFor="hazard-probability">
                                    Probabilidad
                                </FieldLabel>
                                <OptionSelect
                                    id="hazard-probability"
                                    name="probability"
                                    value={probability}
                                    onChange={setProbability}
                                    options={options.probabilities}
                                    error={errors.probability}
                                />
                            </Field>
                            <Field>
                                <FieldLabel htmlFor="hazard-consequence">
                                    Consecuencia
                                </FieldLabel>
                                <OptionSelect
                                    id="hazard-consequence"
                                    name="consequence"
                                    value={consequence}
                                    onChange={setConsequence}
                                    options={options.consequences}
                                    error={errors.consequence}
                                />
                            </Field>
                            <Field>
                                <FieldLabel>Nivel de riesgo</FieldLabel>
                                <div className="flex min-h-9 items-center">
                                    {level ? (
                                        <RiskLevelBadge
                                            level={level.value}
                                            label={level.label}
                                            className="text-sm"
                                        />
                                    ) : (
                                        <span className="text-sm text-muted-foreground">
                                            Elige probabilidad y consecuencia.
                                        </span>
                                    )}
                                </div>
                                {level && (
                                    <FieldDescription>
                                        {level.action}
                                    </FieldDescription>
                                )}
                            </Field>
                        </div>

                        <fieldset className="grid gap-2">
                            <div className="flex items-center justify-between">
                                <legend className="text-sm font-medium">
                                    Controles según la jerarquía
                                </legend>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={addControl}
                                >
                                    <Plus />
                                    Agregar control
                                </Button>
                            </div>
                            {controls.length === 0 && (
                                <Empty className="border p-4 md:p-4">
                                    <EmptyDescription>
                                        Sin controles registrados.
                                    </EmptyDescription>
                                </Empty>
                            )}
                            {controls.map((control, index) => (
                                <div
                                    key={control.key}
                                    className="grid gap-2 sm:grid-cols-[14rem_1fr_auto]"
                                >
                                    <Select
                                        value={control.type}
                                        onValueChange={(type) =>
                                            changeControl(control.key, { type })
                                        }
                                    >
                                        <SelectTrigger
                                            className="w-full"
                                            aria-label={`Tipo del control ${index + 1}`}
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {options.controls.map((option) => (
                                                <SelectItem
                                                    key={option.value}
                                                    value={option.value}
                                                >
                                                    {option.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <input
                                        type="hidden"
                                        name={`controls[${index}][type]`}
                                        value={control.type}
                                    />
                                    <div className="grid gap-1">
                                        <Input
                                            name={`controls[${index}][description]`}
                                            value={control.description}
                                            onChange={(event) =>
                                                changeControl(control.key, {
                                                    description:
                                                        event.target.value,
                                                })
                                            }
                                            maxLength={500}
                                            placeholder="Descripción del control"
                                            aria-label={`Descripción del control ${index + 1}`}
                                        />
                                        <InputError
                                            message={
                                                errors[
                                                    `controls.${index}.description`
                                                ] ??
                                                errors[`controls.${index}.type`]
                                            }
                                        />
                                    </div>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        aria-label={`Quitar el control ${index + 1}`}
                                        onClick={() =>
                                            setControls(
                                                controls.filter(
                                                    (row) =>
                                                        row.key !== control.key,
                                                ),
                                            )
                                        }
                                    >
                                        <Trash2 />
                                    </Button>
                                </div>
                            ))}
                            <InputError message={errors.controls} />
                        </fieldset>

                        <div className="grid gap-4 sm:grid-cols-3">
                            <Field>
                                <FieldLabel htmlFor="hazard-responsible">
                                    Responsable (opcional)
                                </FieldLabel>
                                <Input
                                    id="hazard-responsible"
                                    name="responsible"
                                    maxLength={255}
                                    defaultValue={hazard?.responsible ?? ''}
                                />
                                <InputError message={errors.responsible} />
                            </Field>
                            <Field>
                                <FieldLabel htmlFor="hazard-target-date">
                                    Fecha objetivo (opcional)
                                </FieldLabel>
                                <DatePicker
                                    id="hazard-target-date"
                                    name="target_date"
                                    defaultValue={hazard?.target_date}
                                />
                                <InputError message={errors.target_date} />
                            </Field>
                            <Field>
                                <FieldLabel htmlFor="hazard-status">
                                    Estado
                                </FieldLabel>
                                <OptionSelect
                                    id="hazard-status"
                                    name="status"
                                    value={status}
                                    onChange={setStatus}
                                    options={options.statuses}
                                    error={errors.status}
                                />
                            </Field>
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={onClose}
                            >
                                Cancelar
                            </Button>
                            <Button type="submit" disabled={processing}>
                                {processing && <Spinner />}
                                {hazard ? 'Guardar' : 'Registrar peligro'}
                            </Button>
                        </DialogFooter>
                    </>
                )}
            </Form>
        </>
    );
}
