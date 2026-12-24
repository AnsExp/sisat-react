import type { ReactNode } from 'react';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { formatDate } from '@/components/vulnerability-groups/date-range';
import type { DispensaryCare } from '@/types';
import { vitalSignFields } from './vital-signs';

function Detail({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div>
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="text-sm whitespace-pre-line">{children}</dd>
        </div>
    );
}

/** Everything registered in a care, read only. */
export default function CareDetailDialog({
    care,
    onClose,
}: {
    care: DispensaryCare;
    onClose: () => void;
}) {
    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>{care.employee.full_name}</DialogTitle>
                    <DialogDescription>
                        {care.employee.id_card} ·{' '}
                        {care.employee.workspace?.name ?? 'Sin área'} ·{' '}
                        {formatDate(care.date)}
                    </DialogDescription>
                </DialogHeader>

                <dl className="grid gap-4">
                    <Detail label="Tipo de atención">{care.type_label}</Detail>
                    <Detail label="Motivo de consulta">{care.reason}</Detail>
                    <Detail label="Signos vitales">
                        {vitalSignFields
                            .map(
                                (field) =>
                                    `${field.label}: ${care.vital_signs[field.name]} ${field.unit}`,
                            )
                            .join('\n')}
                    </Detail>
                    <Detail label="Evaluación física">
                        {care.evaluation_physical}
                    </Detail>
                    <Detail label="Diagnóstico">
                        {care.diagnosis.code} · {care.diagnosis.description}
                    </Detail>
                    <Detail label="Medicamentos entregados">
                        {care.medications.length > 0
                            ? care.medications
                                  .map(
                                      (item) =>
                                          `${item.medication} ${item.presentation}: ${item.quantity} (${item.unit})`,
                                  )
                                  .join('\n')
                            : 'Ninguno.'}
                    </Detail>
                    <Detail label="Indicaciones al empleado">
                        {care.instructions ?? 'Sin indicaciones.'}
                    </Detail>
                    <Detail label="Disposición">
                        {care.disposition_label}
                    </Detail>
                    <Detail label="Próximo control">
                        {care.next_date
                            ? formatDate(care.next_date)
                            : 'Sin programar.'}
                    </Detail>
                </dl>
            </DialogContent>
        </Dialog>
    );
}
