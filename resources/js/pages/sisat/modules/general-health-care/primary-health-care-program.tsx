import CaseBoard from '@/components/sisat/case-board/case-board';
import type { CaseBoardPageProps } from '@/components/sisat/case-board/case-board';
import type { StageTotals } from '@/components/sisat/case-board/types';
import { Card, CardContent } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';

/**
 * Page of the "primary health care program" activity of the "general health
 * care" SISAT module (literal 8.c): attended → referred → counter-referral →
 * follow-up closed.
 */
export default function PrimaryHealthCareProgram(props: CaseBoardPageProps) {
    return (
        <CaseBoard
            {...props}
            description="Atención primaria en salud y seguimiento de los trabajadores referidos a otros servicios."
            indicators={<ReferralsCard totals={props.totals} />}
        />
    );
}

/**
 * Referred cases with a counter-referral (indicator 8.c.1). The totals are
 * cumulative: a closed case also counts as referred and counter-referred.
 */
function ReferralsCard({ totals }: { totals?: StageTotals }) {
    const referred = totals?.referido ?? 0;
    const answered = totals?.contrarreferencia ?? 0;

    return (
        <Card className="py-3">
            <CardContent className="flex flex-wrap items-baseline gap-x-2 gap-y-1 px-4 text-sm">
                <span className="text-muted-foreground">
                    Referidos con contrarreferencia
                </span>
                {totals === undefined ? (
                    <Skeleton className="h-5 w-24" />
                ) : (
                    <span className="font-semibold tabular-nums">
                        {answered} de {referred}
                        {referred > 0 &&
                            ` (${Math.round((answered / referred) * 100)} %)`}
                    </span>
                )}
                <span className="text-xs text-muted-foreground sm:ms-auto">
                    Meta: 90 %
                </span>
            </CardContent>
        </Card>
    );
}
