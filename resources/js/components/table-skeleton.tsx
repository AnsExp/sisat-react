import { Skeleton } from '@/components/ui/skeleton';

export default function CompaniesTableSkeleton({
    rows = 8,
}: {
    rows?: number;
}) {
    return (
        <div className="flex flex-col gap-4">
            <div className="flex flex-col gap-3 rounded-xl border p-4">
                <Skeleton className="h-5 w-full" />
                {Array.from({ length: rows }, (_, index) => (
                    <Skeleton key={index} className="h-8 w-full" />
                ))}
            </div>
            <Skeleton className="h-9 w-64 self-end" />
        </div>
    );
}
