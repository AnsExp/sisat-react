import { useCan } from '@/hooks/use-can';
import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import {
    HardHat,
    HeartPulse,
    Inbox,
    ShieldAlert,
    Stethoscope,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Empty, EmptyDescription } from '@/components/ui/empty';
import { cn } from '@/lib/utils';
import { activity as eppActivity } from '@/routes/epp';
import { show as employeesShow } from '@/routes/employees';
import { index as femoIndex } from '@/routes/femo';
import { activity as sisatActivity } from '@/routes/sisat';
import { index as vulnerabilityGroupsIndex } from '@/routes/vulnerability-groups';
import type { DashboardStats, PendingItem, PendingKind } from '@/types';

/** Rows the tray shows at once. */
const ROWS = 8;

/** Days ahead from which a deadline is marked as close. */
const CLOSE_DAYS = 7;

const KINDS: Record<PendingKind, { label: string; icon: LucideIcon }> = {
    iess_notice: { label: 'Avisos IESS', icon: ShieldAlert },
    femo: { label: 'FEMO', icon: Stethoscope },
    vulnerability: { label: 'Vulnerabilidad', icon: HeartPulse },
    ppe: { label: 'EPP', icon: HardHat },
};

const dateFormatter = new Intl.DateTimeFormat('es', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

/** Formats a Y-m-d date without moving it to another day by the time zone. */
function formatDate(date: string): string {
    return dateFormatter.format(new Date(`${date}T00:00:00`));
}

/** Whole days from today to a Y-m-d date; negative when it has passed. */
function daysUntil(date: string): number {
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    return Math.round(
        (new Date(`${date}T00:00:00`).getTime() - today.getTime()) / 86_400_000,
    );
}

/** Badge of an employee never evaluated: pending, not overdue. */
function NeverEvaluatedBadge({ due }: { due: string }) {
    return (
        <span
            className="shrink-0 rounded-full border bg-muted px-2 py-0.5 text-xs font-medium whitespace-nowrap text-muted-foreground"
            title={`Ingreso: ${formatDate(due)}`}
        >
            Sin evaluación
        </span>
    );
}

function DueBadge({ due }: { due: string }) {
    const days = daysUntil(due);
    const label =
        days < 0
            ? `Venció hace ${-days} ${-days === 1 ? 'día' : 'días'}`
            : days === 0
              ? 'Vence hoy'
              : `Vence en ${days} ${days === 1 ? 'día' : 'días'}`;

    return (
        <span
            className={cn(
                'shrink-0 rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap tabular-nums',
                days <= 0
                    ? 'bg-destructive/10 text-destructive'
                    : days <= CLOSE_DAYS
                      ? 'bg-warning/10 text-warning'
                      : 'bg-muted text-muted-foreground',
            )}
            title={`Fecha límite: ${formatDate(due)}`}
        >
            {label}
        </span>
    );
}

/** Page of the item; null when it has none or the user cannot open it. */
function itemHref(
    item: PendingItem,
    can: (permission: string) => boolean,
): InertiaLinkProps['href'] | null {
    if (item.module_slug && item.activity_slug) {
        return !can('read.sisat')
            ? null
            : sisatActivity({
                  module: item.module_slug,
                  activity: item.activity_slug,
              });
    }

    return item.employee_key && can('read.employees')
        ? employeesShow(item.employee_key)
        : null;
}

function PendingRow({ item }: { item: PendingItem }) {
    const can = useCan();
    const { icon: Icon } = KINDS[item.kind];
    const href = itemHref(item, can);
    const content = (
        <>
            <Icon className="size-4 shrink-0 text-muted-foreground" />
            <span className="grid min-w-0 flex-1">
                <span className="line-clamp-1 text-sm">{item.title}</span>
                <span className="line-clamp-1 text-xs text-muted-foreground">
                    {item.detail}
                    {item.date && ` · ${formatDate(item.date)}`}
                </span>
            </span>
            {/* A FEMO item without a previous evaluation is pending, not overdue. */}
            {item.kind === 'femo' && item.date === null ? (
                <NeverEvaluatedBadge due={item.due} />
            ) : (
                <DueBadge due={item.due} />
            )}
        </>
    );

    return (
        <li>
            {href ? (
                <Link
                    href={href}
                    className="flex items-center gap-3 rounded-md px-2 py-1.5 hover:bg-muted/50"
                >
                    {content}
                </Link>
            ) : (
                <div className="flex items-center gap-3 px-2 py-1.5">
                    {content}
                </div>
            )}
        </li>
    );
}

function KindFilter({
    active,
    label,
    total,
    onClick,
}: {
    active: boolean;
    label: string;
    total: number;
    onClick: () => void;
}) {
    return (
        <Button
            size="sm"
            variant={active ? 'default' : 'outline'}
            type="button"
            onClick={onClick}
            aria-pressed={active}
            className="h-7 gap-1.5 rounded-full text-xs"
        >
            {label}
            <span className="tabular-nums opacity-70">{total}</span>
        </Button>
    );
}

/**
 * Pending items sorted by their deadline, the overdue ones first: IESS
 * notices of accidents, FEMO evaluations, vulnerability conditions and PPE
 * replacements.
 */
export default function PendingCard({
    pending,
    className,
}: {
    pending: DashboardStats['pending'];
    className?: string;
}) {
    const can = useCan();
    const [kind, setKind] = useState<PendingKind | null>(null);
    const total = Object.values(pending.totals).reduce((a, b) => a + b, 0);
    const items = pending.items
        .filter((item) => kind === null || item.kind === kind)
        .slice(0, ROWS);
    const kinds = (Object.keys(KINDS) as PendingKind[]).filter(
        (key) => pending.totals[key] !== undefined,
    );
    const shownTotal = kind === null ? total : (pending.totals[kind] ?? 0);
    const notice = pending.items.find((item) => item.kind === 'iess_notice');
    const listHref: Record<PendingKind, InertiaLinkProps['href'] | null> = {
        iess_notice: notice ? itemHref(notice, can) : null,
        femo: can('read.femo') ? femoIndex() : null,
        vulnerability: can('read.vulnerability-groups')
            ? vulnerabilityGroupsIndex()
            : null,
        ppe: can('read.sisat') ? eppActivity() : null,
    };

    return (
        <Card className={cn(className)}>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <Inbox className="size-5 text-muted-foreground" />
                    Pendientes
                </CardTitle>
                <CardDescription>
                    Por fecha límite: avisos de accidente al IESS, evaluaciones
                    FEMO pendientes, vencidas o que vencen en{' '}
                    {pending.femo_months} meses
                    {pending.totals.vulnerability !== undefined &&
                        `, condiciones de vulnerabilidad que terminan en ${pending.vulnerability_days} días`}{' '}
                    y reposiciones de EPP vencidas o que vencen en{' '}
                    {pending.ppe_days} días
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-4">
                <div className="flex flex-wrap gap-2">
                    <KindFilter
                        active={kind === null}
                        label="Todos"
                        total={total}
                        onClick={() => setKind(null)}
                    />
                    {kinds.map((key) => (
                        <KindFilter
                            key={key}
                            active={kind === key}
                            label={KINDS[key].label}
                            total={pending.totals[key] ?? 0}
                            onClick={() => setKind(key)}
                        />
                    ))}
                </div>

                {items.length === 0 ? (
                    <Empty className="p-6 md:p-6">
                        <EmptyDescription>No hay pendientes.</EmptyDescription>
                    </Empty>
                ) : (
                    <ul className="grid gap-0.5">
                        {items.map((item) => (
                            <PendingRow key={item.key} item={item} />
                        ))}
                    </ul>
                )}

                {shownTotal > items.length && (
                    <div className="flex flex-wrap justify-end gap-x-4 gap-y-1 text-xs text-muted-foreground">
                        <span className="mr-auto">
                            {items.length} de {shownTotal}
                        </span>
                        {kinds
                            .filter(
                                (key) =>
                                    (kind === null || kind === key) &&
                                    (pending.totals[key] ?? 0) > 0 &&
                                    listHref[key] !== null,
                            )
                            .map((key) => (
                                <Link
                                    key={key}
                                    href={listHref[key]!}
                                    className="underline-offset-4 hover:underline"
                                >
                                    Ver {KINDS[key].label.toLowerCase()} (
                                    {pending.totals[key]})
                                </Link>
                            ))}
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
