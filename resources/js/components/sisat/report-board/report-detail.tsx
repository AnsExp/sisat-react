import { useCanRecordActivity } from '@/hooks/use-can-record-activity';
import { router } from '@inertiajs/react';
import { CircleCheck, FileText, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { formatCaseDate } from '@/components/sisat/case-board/format';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { document } from '@/routes';
import sisat from '@/routes/sisat';
import type { SisatActivity, SisatModule } from '@/types';
import type { Report } from './types';

type ReportDetailProps = {
    module: SisatModule;
    activity: SisatActivity;
    report: Report;
    onIssue: () => void;
    onDelete: () => void;
};

/** Sections of a report; each change is saved at once until it is issued. */
export default function ReportDetail({
    module,
    activity,
    report,
    onIssue,
    onDelete,
}: ReportDetailProps) {
    const canRecord = useCanRecordActivity();
    const [isSaving, setIsSaving] = useState(false);
    const { sections, issued } = report;
    const doneCount = sections.filter((section) => section.is_done).length;

    const toggle = (section: string, checked: boolean) => {
        router.post(
            sisat.result({ module, activity }).url,
            { step: 'section', result: { id: report.id }, section, checked },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setIsSaving(true),
                onFinish: () => setIsSaving(false),
                onError: (errors) =>
                    toast.error(
                        errors['result.id'] ??
                            errors.section ??
                            'No se pudo guardar la sección.',
                    ),
            },
        );
    };

    return (
        <Card className="gap-4 py-5">
            <CardHeader className="flex flex-row flex-wrap items-start justify-between gap-4 px-5">
                <div className="flex min-w-0 flex-col gap-1">
                    <CardTitle className="break-words">
                        {report.period}
                    </CardTitle>
                    <CardDescription>
                        {doneCount} de {sections.length} secciones
                        {canRecord &&
                            !issued &&
                            ' · con todas listas se puede emitir'}
                    </CardDescription>
                </div>
                {canRecord && !issued && (
                    <div className="flex items-center gap-2">
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={onDelete}
                            aria-label={`Eliminar ${report.period}`}
                        >
                            <Trash2 />
                        </Button>
                        <Button
                            size="sm"
                            onClick={onIssue}
                            disabled={isSaving || doneCount < sections.length}
                        >
                            Emitir informe
                        </Button>
                    </div>
                )}
            </CardHeader>

            <CardContent className="grid gap-3 px-5">
                {sections.map((section) => {
                    const id = `section-${report.id}-${section.key}`;

                    return (
                        <div
                            key={section.key}
                            className="flex items-center gap-3"
                        >
                            <Checkbox
                                id={id}
                                checked={section.is_done}
                                disabled={
                                    isSaving || issued !== null || !canRecord
                                }
                                onCheckedChange={(checked) =>
                                    toggle(section.key, checked === true)
                                }
                            />
                            <Label htmlFor={id} className="font-normal">
                                {section.label}
                            </Label>
                        </div>
                    );
                })}

                {issued && (
                    <div className="mt-2 flex items-start gap-2 rounded-lg border border-success/40 bg-success/10 px-3 py-2 text-sm">
                        <CircleCheck className="mt-0.5 size-4 shrink-0 text-success" />
                        <div className="min-w-0">
                            <p className="break-words">
                                Emitido el {formatCaseDate(issued.date)} ·
                                entregado a {issued.to}
                            </p>
                            {issued.document && (
                                <a
                                    href={document(issued.document).url}
                                    className="inline-flex max-w-full items-center gap-1 underline underline-offset-4"
                                >
                                    <FileText className="size-4 shrink-0" />
                                    <span className="truncate">
                                        {issued.document.filename}
                                    </span>
                                </a>
                            )}
                        </div>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
