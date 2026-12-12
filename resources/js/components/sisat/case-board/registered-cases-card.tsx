import { Card, CardContent } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';

type RegisteredCasesCardProps = {
    /** Undefined while the deferred props load. */
    registered?: number;
    identified?: number;
    /** Where the cases are identified, after "en". */
    source: string;
};

/**
 * Cases registered here next to the ones identified in another activity.
 * They are only counts: a record is not linked to its case, so there is no
 * percentage that could hide a missing one behind a repeated one.
 */
export default function RegisteredCasesCard({
    registered,
    identified,
    source,
}: RegisteredCasesCardProps) {
    const isLoading = registered === undefined || identified === undefined;
    const missing = isLoading ? 0 : identified - registered;

    return (
        <Card className="py-3">
            <CardContent className="flex flex-wrap items-baseline gap-x-2 gap-y-1 px-4 text-sm">
                <span className="text-muted-foreground">
                    Registrados / identificados
                </span>
                {isLoading ? (
                    <Skeleton className="h-5 w-24" />
                ) : (
                    <>
                        <span className="font-semibold tabular-nums">
                            {registered} / {identified}
                        </span>
                        {missing > 0 && (
                            <span className="font-medium text-red-700 dark:text-red-400">
                                · Faltan al menos {missing} por registrar
                            </span>
                        )}
                    </>
                )}
                <span className="text-xs text-muted-foreground sm:ms-auto">
                    Identificados en {source}
                </span>
            </CardContent>
        </Card>
    );
}
