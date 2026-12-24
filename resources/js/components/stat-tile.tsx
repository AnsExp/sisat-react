import type { LucideIcon } from 'lucide-react';
import { Card, CardContent } from '@/components/ui/card';
import { cn } from '@/lib/utils';

type StatTileProps = {
    label: string;
    value: string | number;
    detail?: string;
    icon?: LucideIcon;
    iconClassName?: string;
};

/** A single figure of a dashboard, with what it means. */
export default function StatTile({
    icon: Icon,
    label,
    value,
    detail,
    iconClassName,
}: StatTileProps) {
    return (
        <Card className="py-4">
            <CardContent className="flex items-start gap-3 px-4">
                {Icon && (
                    <div className="rounded-lg bg-muted p-2 text-muted-foreground">
                        <Icon className={cn('size-4', iconClassName)} />
                    </div>
                )}
                <div className="flex min-w-0 flex-col">
                    <span className="text-sm text-muted-foreground">
                        {label}
                    </span>
                    <span className="text-2xl font-semibold tabular-nums">
                        {value}
                    </span>
                    {detail && (
                        <span className="text-xs text-muted-foreground">
                            {detail}
                        </span>
                    )}
                </div>
            </CardContent>
        </Card>
    );
}
