import { useEffect, useState } from 'react';
import {
    ComplianceStatusLabel,
    formatPercentage,
} from '@/components/sisat/compliance-status';
import { Card, CardContent } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import type { ComplianceStatus } from '@/types';

type ActivityProgressProps = {
    /**
     * Progress of the activity, from 0 (nothing done) to 1 (completed).
     * Undefined while the deferred prop loads: a skeleton is shown.
     */
    progress?: number;
};

/** Hue of the bar at 0 % (red) and at 100 % (green), in OKLCH. */
const EMPTY_HUE = 25;
const FULL_HUE = 145;

/** Status of a percentage, with the same limits as SisatProgressService. */
function statusOf(percentage: number): ComplianceStatus {
    if (percentage >= 100) {
        return 'completed';
    }

    return percentage > 0 ? 'in_progress' : 'pending';
}

/**
 * Color of the bar for a percentage: from red, through amber, to green.
 */
function barColor(percentage: number): string {
    const hue = EMPTY_HUE + ((FULL_HUE - EMPTY_HUE) * percentage) / 100;

    return `oklch(0.68 0.17 ${hue})`;
}

/**
 * Bar that fills from its previous value (0 on mount) to the percentage,
 * changing its color as it fills. Without animation when the user prefers
 * reduced motion.
 */
function AnimatedProgressBar({ percentage }: { percentage: number }) {
    const [shownPercentage, setShownPercentage] = useState(0);

    useEffect(() => {
        // Two frames, so the empty bar is painted before it starts to fill.
        let frame = requestAnimationFrame(() => {
            frame = requestAnimationFrame(() =>
                setShownPercentage(percentage),
            );
        });

        return () => cancelAnimationFrame(frame);
    }, [percentage]);

    return (
        <div
            role="progressbar"
            aria-valuenow={percentage}
            aria-valuemin={0}
            aria-valuemax={100}
            className="h-1 w-full overflow-hidden rounded-full bg-muted"
        >
            <div
                className="h-full rounded-full transition-[width,background-color] duration-1000 ease-out motion-reduce:transition-none"
                style={{
                    width: `${shownPercentage}%`,
                    backgroundColor: barColor(shownPercentage),
                }}
            />
        </div>
    );
}

/**
 * Progress of a SISAT activity, shared by every activity page.
 */
export default function ActivityProgress({ progress }: ActivityProgressProps) {
    if (progress === undefined) {
        return <Skeleton className="h-28 rounded-xl" />;
    }

    const percentage =
        Math.round(Math.min(Math.max(progress, 0), 1) * 1000) / 10;
    const status = statusOf(percentage);

    return (
        <Card className="py-5">
            <CardContent className="flex flex-col gap-4 px-5">
                <div className="flex flex-wrap items-end justify-between gap-2">
                    <div className="flex flex-col">
                        <span className="text-sm text-muted-foreground">
                            Avance de la actividad
                        </span>
                        <span className="font-semibold tabular-nums">
                            {formatPercentage(percentage)}
                        </span>
                    </div>
                    <ComplianceStatusLabel
                        status={status}
                        className="text-sm"
                    />
                </div>
                <AnimatedProgressBar percentage={percentage} />
            </CardContent>
        </Card>
    );
}
