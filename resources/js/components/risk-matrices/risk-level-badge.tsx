import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type { HazardRiskLevel } from '@/types';
import { riskLevelClasses } from './risk-level';

type RiskLevelBadgeProps = {
    level: HazardRiskLevel;
    label: string;
    className?: string;
};

export default function RiskLevelBadge({
    level,
    label,
    className,
}: RiskLevelBadgeProps) {
    return (
        <Badge
            variant="outline"
            className={cn(
                'border-transparent',
                riskLevelClasses[level],
                className,
            )}
        >
            {label}
        </Badge>
    );
}
