import { ArrowRight, CircleCheck, Clock, Paperclip } from 'lucide-react';
import type { ReactNode } from 'react';
import DataPagination from '@/components/data-pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { usePaginatedProp } from '@/hooks/use-paginated-prop';
import { cn } from '@/lib/utils';
import { document } from '@/routes';
import type { Paginated } from '@/types';
import { formatCaseDate, formatReachedAt } from './format';
import type { BoardCase, BoardStage } from './types';

type StageColumnProps<TCase extends BoardCase> = {
    /** Every stage of the flow, for the timeline of each case. */
    stages: BoardStage[];
    /** Stage whose cases the column lists. */
    stage: BoardStage;
    cases: Paginated<TCase>;
    /** Name of the paginated prop, reloaded alone when the page changes. */
    propName: string;
    /** Main content of a case: its type, its worker... */
    renderCase: (boardCase: TCase) => ReactNode;
    /** Called with the case to move to the next stage. */
    onAdvance: (boardCase: TCase) => void;
    /** Whether the case can move to the next stage; all can by default. */
    canAdvance?: (boardCase: TCase) => boolean;
    /** Other actions of a case, next to the button to advance it. */
    renderActions?: (boardCase: TCase) => ReactNode;
};

/**
 * Column of a board: the cases in one stage, each with the moment it
 * reached every stage and a button to move it to the next one.
 */
export default function StageColumn<TCase extends BoardCase>({
    stages,
    stage,
    cases,
    propName,
    renderCase,
    onAdvance,
    canAdvance = () => true,
    renderActions,
}: StageColumnProps<TCase>) {
    const { goToPage, pageUrl, isLoading } = usePaginatedProp(
        propName,
        `${propName}_page`,
    );
    const stageIndex = stages.findIndex(({ value }) => value === stage.value);
    const nextStage = stages[stageIndex + 1] ?? null;

    return (
        <Card
            className={cn(
                'gap-0 bg-muted/40 py-0 transition-opacity',
                isLoading && 'opacity-50',
            )}
            aria-busy={isLoading}
        >
            <CardHeader className="flex flex-row items-center justify-between gap-2 border-b px-4 py-3">
                <CardTitle className="text-base">{stage.label}</CardTitle>
                <Badge variant="secondary" className="tabular-nums">
                    {cases.meta.total}
                </Badge>
            </CardHeader>

            <CardContent className="flex flex-col gap-3 p-3">
                {cases.data.length === 0 ? (
                    <div className="rounded-lg border border-dashed px-3 py-6 text-center text-xs text-muted-foreground">
                        Sin casos en esta etapa
                    </div>
                ) : (
                    cases.data.map((boardCase) => (
                        <article
                            key={boardCase.id}
                            className="flex flex-col gap-3 rounded-lg border bg-card p-3 shadow-xs"
                        >
                            <div className="flex items-center justify-between gap-2 text-xs text-muted-foreground">
                                <span className="font-mono">
                                    #{boardCase.id}
                                </span>
                                <span title="Fecha del suceso">
                                    {formatCaseDate(boardCase.date)}
                                </span>
                            </div>

                            <div className="text-sm">
                                {renderCase(boardCase)}
                            </div>

                            <ul className="flex flex-col gap-1 text-xs text-muted-foreground">
                                {stages.map((timelineStage) => {
                                    const record =
                                        boardCase.stages[timelineStage.value];

                                    return (
                                        <li
                                            key={timelineStage.value}
                                            className={cn(
                                                'flex items-center gap-1.5',
                                                !record && 'opacity-50',
                                            )}
                                        >
                                            {record ? (
                                                <CircleCheck className="size-3 text-emerald-600 dark:text-emerald-400" />
                                            ) : (
                                                <Clock className="size-3" />
                                            )}
                                            <span>{timelineStage.label}:</span>
                                            <span className="tabular-nums">
                                                {record
                                                    ? formatReachedAt(
                                                          record.reached_at,
                                                      )
                                                    : 'pendiente'}
                                            </span>
                                            {record?.document && (
                                                <a
                                                    href={
                                                        document(
                                                            record.document,
                                                        ).url
                                                    }
                                                    className="ms-auto hover:text-foreground"
                                                    title={`Evidencia: ${record.document.filename}`}
                                                >
                                                    <Paperclip className="size-3" />
                                                    <span className="sr-only">
                                                        Descargar evidencia de{' '}
                                                        {timelineStage.label}
                                                    </span>
                                                </a>
                                            )}
                                        </li>
                                    );
                                })}
                            </ul>

                            {((nextStage && canAdvance(boardCase)) ||
                                renderActions) && (
                                <div className="flex flex-wrap justify-end gap-1">
                                    {renderActions?.(boardCase)}
                                    {nextStage && canAdvance(boardCase) && (
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            onClick={() => onAdvance(boardCase)}
                                        >
                                            {nextStage.label}
                                            <ArrowRight />
                                        </Button>
                                    )}
                                </div>
                            )}
                        </article>
                    ))
                )}

                {cases.meta.last_page > 1 && (
                    <DataPagination
                        meta={cases.meta}
                        pageUrl={pageUrl}
                        onPageChange={goToPage}
                        disabled={isLoading}
                    />
                )}
            </CardContent>
        </Card>
    );
}

/** Placeholder of a column while its cases load. */
export function StageColumnSkeleton() {
    return (
        <div className="flex flex-col gap-3 rounded-xl border p-3">
            <Skeleton className="h-6 w-32" />
            {Array.from({ length: 3 }, (_, index) => (
                <Skeleton key={index} className="h-32 w-full" />
            ))}
        </div>
    );
}
