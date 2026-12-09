import DataPagination from '@/components/data-pagination';
import { Badge } from '@/components/ui/badge';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { usePaginatedProp } from '@/hooks/use-paginated-prop';
import { cn } from '@/lib/utils';
import type { Company, Paginated } from '@/types';
import { Link } from '@inertiajs/react';
import companiesRoutes from '@/routes/companies';
import { Eye } from 'lucide-react';

type CompaniesTableProps = {
    companies: Paginated<Company>;
    propName?: string;
    pageName?: string;
};

export default function CompaniesTable({
    companies,
    propName = 'companies',
    pageName = 'companies_page',
}: CompaniesTableProps) {
    const { goToPage, pageUrl, isLoading } = usePaginatedProp(
        propName,
        pageName,
    );

    return (
        <div className="flex flex-col gap-4">
            <div
                className={cn(
                    'rounded-xl border transition-opacity',
                    isLoading && 'opacity-50',
                )}
                aria-busy={isLoading}
            >
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Nombre</TableHead>
                            <TableHead>RUC</TableHead>
                            <TableHead>CIIU</TableHead>
                            <TableHead>Email</TableHead>
                            <TableHead>Empleados</TableHead>
                            <TableHead></TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {companies.data.length === 0 ? (
                            <TableRow>
                                <TableCell
                                    colSpan={5}
                                    className="h-24 text-center text-muted-foreground"
                                >
                                    No hay empresas registradas.
                                </TableCell>
                            </TableRow>
                        ) : (
                            companies.data.map((company) => (
                                <TableRow key={company.id}>
                                    <TableCell className="px-4 font-medium">
                                        {company.name}
                                    </TableCell>
                                    <TableCell className="px-4 tabular-nums">
                                        {company.ruc}
                                    </TableCell>
                                    <TableCell className="px-4">
                                        {company.ciiu ? (
                                            <div className="flex items-center gap-2">
                                                <span>{company.ciiu.code}</span>
                                                {company.ciiu.level_label && (
                                                    <Badge variant="outline">
                                                        {
                                                            company.ciiu
                                                                .level_label
                                                        }
                                                    </Badge>
                                                )}
                                            </div>
                                        ) : (
                                            '—'
                                        )}
                                    </TableCell>
                                    <TableCell className="px-4">
                                        {company.email || '—'}
                                    </TableCell>
                                    <TableCell className="px-4 tabular-nums">
                                        {company.employees_count ?? 0}
                                    </TableCell>
                                    <TableCell className="px-4 text-right tabular-nums">
                                        <Link href={companiesRoutes.show(company.id)}>
                                            <Eye size={16} />
                                        </Link>
                                    </TableCell>
                                </TableRow>
                            ))
                        )}
                    </TableBody>
                </Table>
            </div>

            <DataPagination
                meta={companies.meta}
                pageUrl={pageUrl}
                onPageChange={goToPage}
                disabled={isLoading}
            />
        </div>
    );
}
