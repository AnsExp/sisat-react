import { useCanRecordActivity } from '@/hooks/use-can-record-activity';
import { Deferred, router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Plus } from 'lucide-react';
import { useState } from 'react';
import ConfirmDeleteDialog from '@/components/confirm-delete-dialog';
import ActivityHeader from '@/components/sisat/activity-header';
import ActivityProgress from '@/components/sisat/activity-progress';
import TableSkeleton from '@/components/table-skeleton';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import sisat from '@/routes/sisat';
import type { Company, SisatActivity, SisatModule } from '@/types';
import ScheduleStoreDialog from './schedule-store-dialog';
import ScheduleTable from './schedule-table';
import type {
    Schedule,
    ScheduleBoardConfig,
    ScheduleItem,
    ScheduleMonth,
} from './types';
import VerificationDialog from './verification-dialog';

/** Props the server sends to every "schedule" board page (ScheduleBoardData). */
export type ScheduleBoardPageProps = {
    currentCompany: Company;
    module: SisatModule;
    activity: SisatActivity;
    board: ScheduleBoardConfig;
    year: number;
    /** YYYY-MM */
    current_month: string;
    progress?: number;
    schedule?: Schedule;
};

type ScheduleBoardProps = ScheduleBoardPageProps & {
    /** Text under the title: what the activity is about. */
    description: string;
};

/**
 * Whole page of a "schedule" activity: the items to verify and the months of
 * the year each one is due. A month that already arrived opens its
 * verification. The progress is executed ÷ due verifications of this year.
 */
export default function ScheduleBoard({
    currentCompany: company,
    module,
    activity,
    board,
    year,
    current_month: currentMonth,
    progress,
    schedule,
    description,
}: ScheduleBoardProps) {
    const canRecord = useCanRecordActivity();
    const [isStoreOpen, setIsStoreOpen] = useState(false);
    const [opened, setOpened] = useState<{
        item: ScheduleItem;
        month: ScheduleMonth;
    } | null>(null);
    const [deletingItem, setDeletingItem] = useState<ScheduleItem | null>(null);
    const [isChangingYear, setIsChangingYear] = useState(false);

    const changeYear = (nextYear: number) => {
        router.reload({
            only: ['year', 'schedule'],
            data: { year: nextYear },
            onStart: () => setIsChangingYear(true),
            onFinish: () => setIsChangingYear(false),
        });
    };

    const totals = schedule?.totals;

    return (
        <div className="flex h-full flex-1 flex-col gap-4 p-4">
            <ActivityHeader
                company={company}
                module={module}
                activity={activity}
                description={description}
                actions={
                    canRecord && (
                        <Button onClick={() => setIsStoreOpen(true)}>
                            <Plus />
                            Agregar {board.item.toLowerCase()}
                        </Button>
                    )
                }
            />

            <ActivityProgress progress={progress} />

            <Card
                className={cn(
                    'gap-0 py-0 transition-opacity',
                    isChangingYear && 'opacity-50',
                )}
                aria-busy={isChangingYear}
            >
                <CardHeader className="flex flex-col gap-4 border-b px-5 py-4 md:flex-row md:items-center md:justify-between">
                    <div className="flex items-center gap-1">
                        <Button
                            variant="ghost"
                            size="icon"
                            onClick={() => changeYear(year - 1)}
                            disabled={isChangingYear}
                            aria-label="Año anterior"
                        >
                            <ChevronLeft />
                        </Button>
                        <CardTitle className="tabular-nums">
                            Cronograma {year}
                        </CardTitle>
                        <Button
                            variant="ghost"
                            size="icon"
                            onClick={() => changeYear(year + 1)}
                            disabled={isChangingYear}
                            aria-label="Año siguiente"
                        >
                            <ChevronRight />
                        </Button>
                    </div>

                    {totals && (
                        <div className="flex flex-wrap gap-6 text-sm">
                            <Total
                                label="Verificaciones ejecutadas"
                                hint="Ejecutadas ÷ programadas hasta la fecha. El mes en curso solo cuenta si ya se ejecutó."
                                done={totals.executed}
                                total={totals.due}
                            />
                            <Total
                                label="Conformes"
                                hint="Ítems cuya última verificación fue conforme ÷ ítems registrados"
                                done={totals.conforming}
                                total={totals.items}
                            />
                        </div>
                    )}
                </CardHeader>

                <CardContent className="px-0">
                    <Deferred
                        data="schedule"
                        fallback={<TableSkeleton rows={5} />}
                    >
                        {schedule && (
                            <ScheduleTable
                                items={schedule.items}
                                itemLabel={board.item}
                                currentMonth={currentMonth}
                                onOpen={(item, month) =>
                                    setOpened({ item, month })
                                }
                                onDelete={setDeletingItem}
                            />
                        )}
                    </Deferred>
                </CardContent>
            </Card>

            <ScheduleStoreDialog
                module={module}
                activity={activity}
                board={board}
                currentMonth={currentMonth}
                open={isStoreOpen}
                onOpenChange={setIsStoreOpen}
            />

            <VerificationDialog
                module={module}
                activity={activity}
                outcomes={board.outcomes}
                item={opened?.item ?? null}
                month={opened?.month ?? null}
                onClose={() => setOpened(null)}
            />

            <ConfirmDeleteDialog
                form={sisat.result.form({ module, activity })}
                open={deletingItem !== null}
                onOpenChange={(open) => !open && setDeletingItem(null)}
                title={`Eliminar ${board.item.toLowerCase()}`}
                description={`¿Eliminar «${deletingItem?.name ?? ''}» del cronograma? Se pierden también todas sus verificaciones.`}
            >
                <input type="hidden" name="step" value="delete" />
                <input
                    type="hidden"
                    name="result[id]"
                    value={deletingItem?.id ?? ''}
                />
            </ConfirmDeleteDialog>
        </div>
    );
}

type TotalProps = { label: string; hint: string; done: number; total: number };

/** "Label 3 de 4 (75 %)"; without percentage when there is nothing to count. */
function Total({ label, hint, done, total }: TotalProps) {
    return (
        <div title={hint}>
            <span className="text-muted-foreground">{label} </span>
            <span className="font-semibold tabular-nums">
                {done} de {total}
            </span>
            {total > 0 && (
                <span className="text-xs text-muted-foreground tabular-nums">
                    {' '}
                    ({Math.round((done / total) * 100)} %)
                </span>
            )}
        </div>
    );
}
