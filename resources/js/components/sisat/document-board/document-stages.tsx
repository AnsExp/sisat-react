import { useCanRecordActivity } from '@/hooks/use-can-record-activity';
import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { formatReachedAt } from '@/components/sisat/case-board/format';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import sisat from '@/routes/sisat';
import type { SisatActivity, SisatModule } from '@/types';
import type { DocumentLifecycle } from './types';

type DocumentStagesProps = {
    module: SisatModule;
    activity: SisatActivity;
    lifecycle: DocumentLifecycle;
};

/** Life cycle of the document, with the button to its next stage. */
export default function DocumentStages({
    module,
    activity,
    lifecycle: { stage, stages, next },
}: DocumentStagesProps) {
    const canRecord = useCanRecordActivity();
    const currentIndex = stages.findIndex(({ value }) => value === stage);

    return (
        <Card className="gap-4 py-5">
            <CardHeader className="flex flex-col gap-4 px-5 md:flex-row md:items-start md:justify-between">
                <div className="flex flex-col gap-1">
                    <CardTitle>Estado del documento</CardTitle>
                    <CardDescription>
                        {canRecord && next && !next.is_allowed
                            ? 'Marca todos los contenidos mínimos para poder continuar.'
                            : 'Un documento aprobado vuelve a revisión si se desmarca un contenido.'}
                    </CardDescription>
                </div>

                {next ? (
                    canRecord && (
                        <Form
                            action={sisat.result({ module, activity })}
                            transform={() => ({ step: 'advance', from: stage })}
                            options={{ preserveScroll: true }}
                            className="flex flex-col gap-1 md:items-end"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <Button
                                        type="submit"
                                        disabled={
                                            processing || !next.is_allowed
                                        }
                                    >
                                        {processing && <Spinner />}
                                        {next.label}
                                    </Button>
                                    <InputError message={errors.from} />
                                </>
                            )}
                        </Form>
                    )
                ) : (
                    <Badge
                        variant="outline"
                        className="border-success/40 bg-success/10 text-success"
                    >
                        Vigente
                    </Badge>
                )}
            </CardHeader>

            <CardContent className="px-5">
                <ol className="grid grid-cols-2 gap-2 md:grid-cols-4">
                    {stages.map((step, index) => {
                        const isDone = index < currentIndex || next === null;
                        const isCurrent = index === currentIndex && !isDone;

                        return (
                            <li
                                key={step.value}
                                aria-current={
                                    index === currentIndex ? 'step' : undefined
                                }
                                className={cn(
                                    'min-h-16 rounded-lg border px-3 py-2 text-sm',
                                    isDone && 'border-success/40 bg-success/10',
                                    isCurrent && 'border-primary',
                                    !isDone &&
                                        !isCurrent &&
                                        'text-muted-foreground',
                                )}
                            >
                                <p className="font-medium">{step.label}</p>
                                {step.reached_at && (
                                    <p className="text-xs text-muted-foreground tabular-nums">
                                        {formatReachedAt(step.reached_at)}
                                    </p>
                                )}
                            </li>
                        );
                    })}
                </ol>
            </CardContent>
        </Card>
    );
}
