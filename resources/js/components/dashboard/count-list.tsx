import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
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

type CountListProps = {
    title: string;
    description: string;
    rows: { key: string; label: string; count: number }[];
    unit: [singular: string, plural: string];
    emptyMessage: string;
    link?: { label: string; href: InertiaLinkProps['href'] };
    className?: string;
};

/**
 * Counts by category as labelled bars, the largest first: the labels stay
 * readable however long they are, and the number is always written.
 */
export default function CountList({
    title,
    description,
    rows,
    unit,
    emptyMessage,
    link,
    className,
}: CountListProps) {
    const max = Math.max(1, ...rows.map((row) => row.count));

    return (
        <Card className={cn(className)}>
            <CardHeader className="flex-row items-start justify-between gap-4">
                <div className="grid gap-1.5">
                    <CardTitle>{title}</CardTitle>
                    <CardDescription>{description}</CardDescription>
                </div>
                {link && (
                    <div className="shrink-0">
                        <Button variant="outline" size="sm" asChild>
                            <Link href={link.href}>{link.label}</Link>
                        </Button>
                    </div>
                )}
            </CardHeader>
            <CardContent>
                {rows.length === 0 ? (
                    <Empty className="p-6 md:p-6">
                        <EmptyDescription>{emptyMessage}</EmptyDescription>
                    </Empty>
                ) : (
                    <ul className="flex flex-col gap-3">
                        {rows.map((row) => (
                            <li key={row.key} className="grid gap-1">
                                <span className="flex items-baseline justify-between gap-3 text-sm">
                                    <span className="line-clamp-1">
                                        {row.label}
                                    </span>
                                    <span className="text-muted-foreground tabular-nums">
                                        {row.count}{' '}
                                        {row.count === 1 ? unit[0] : unit[1]}
                                    </span>
                                </span>
                                <span className="h-2 overflow-hidden rounded-full bg-muted">
                                    <span
                                        className="block h-full rounded-full bg-(--scale-2)"
                                        style={{
                                            width: `${(row.count / max) * 100}%`,
                                        }}
                                    />
                                </span>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
