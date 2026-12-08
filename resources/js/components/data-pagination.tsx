import type { MouseEvent } from 'react';
import {
    Pagination,
    PaginationContent,
    PaginationEllipsis,
    PaginationItem,
    PaginationLink,
    PaginationNext,
    PaginationPrevious,
} from '@/components/ui/pagination';
import { cn } from '@/lib/utils';
import type { PaginationMeta } from '@/types';

type DataPaginationProps = {
    meta: PaginationMeta;
    pageUrl: (page: number) => string;
    onPageChange: (page: number) => void;
    disabled?: boolean;
};

/**
 * Builds the visible page numbers, collapsing far pages into ellipses.
 */
function visiblePages(current: number, last: number): (number | 'ellipsis')[] {
    const pages = new Set([1, last, current - 1, current, current + 1]);
    const sorted = [...pages]
        .filter((page) => page >= 1 && page <= last)
        .sort((a, b) => a - b);

    return sorted.flatMap((page, index) =>
        index > 0 && page - sorted[index - 1] > 1
            ? (['ellipsis', page] as const)
            : [page],
    );
}

export default function DataPagination({
    meta,
    pageUrl,
    onPageChange,
    disabled = false,
}: DataPaginationProps) {
    const { current_page: currentPage, last_page: lastPage } = meta;

    /**
     * Props for a page link: a real href (open in new tab, accessibility)
     * whose click is handled as a partial reload.
     */
    const linkProps = (page: number, isUnavailable = false) => ({
        href: pageUrl(page),
        'aria-disabled': disabled || isUnavailable || undefined,
        tabIndex: disabled || isUnavailable ? -1 : undefined,
        className: cn(
            (disabled || isUnavailable) && 'pointer-events-none opacity-50',
        ),
        onClick: (event: MouseEvent<HTMLAnchorElement>) => {
            event.preventDefault();
            onPageChange(page);
        },
    });

    return (
        <div className="flex flex-col items-center justify-between gap-3 sm:flex-row">
            <p className="text-sm text-muted-foreground">
                {meta.total === 0
                    ? 'Sin resultados'
                    : `Mostrando ${meta.from}–${meta.to} de ${meta.total}`}
            </p>

            {lastPage > 1 && (
                <Pagination className="mx-0 w-auto">
                    <PaginationContent>
                        <PaginationItem>
                            <PaginationPrevious
                                {...linkProps(
                                    currentPage - 1,
                                    currentPage <= 1,
                                )}
                            />
                        </PaginationItem>

                        {visiblePages(currentPage, lastPage).map(
                            (page, index) => (
                                <PaginationItem
                                    key={
                                        page === 'ellipsis'
                                            ? `ellipsis-${index}`
                                            : page
                                    }
                                >
                                    {page === 'ellipsis' ? (
                                        <PaginationEllipsis />
                                    ) : (
                                        <PaginationLink
                                            {...linkProps(page)}
                                            isActive={page === currentPage}
                                        >
                                            {page}
                                        </PaginationLink>
                                    )}
                                </PaginationItem>
                            ),
                        )}

                        <PaginationItem>
                            <PaginationNext
                                {...linkProps(
                                    currentPage + 1,
                                    currentPage >= lastPage,
                                )}
                            />
                        </PaginationItem>
                    </PaginationContent>
                </Pagination>
            )}
        </div>
    );
}
