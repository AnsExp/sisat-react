import type { ReactNode } from 'react';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Empty, EmptyDescription } from '@/components/ui/empty';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

type RankingTableProps = {
    title: string;
    description: string;
    /** Header of the name, then those of the numbers. */
    columns: [string, ...string[]];
    rows: { key: string; name: ReactNode; detail?: string; values: number[] }[];
    emptyText: string;
};

/** A name and its numbers, already sorted, in a card. */
export default function RankingTable({
    title,
    description,
    columns: [nameColumn, ...valueColumns],
    rows,
    emptyText,
}: RankingTableProps) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>{title}</CardTitle>
                <CardDescription>{description}</CardDescription>
            </CardHeader>
            <CardContent>
                {rows.length === 0 ? (
                    <Empty className="p-6 md:p-6">
                        <EmptyDescription>{emptyText}</EmptyDescription>
                    </Empty>
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{nameColumn}</TableHead>
                                {valueColumns.map((column) => (
                                    <TableHead
                                        key={column}
                                        className="text-right"
                                    >
                                        {column}
                                    </TableHead>
                                ))}
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {rows.map((row) => (
                                <TableRow key={row.key}>
                                    <TableCell className="whitespace-normal">
                                        {row.name}
                                        {row.detail && (
                                            <span className="block text-xs text-muted-foreground">
                                                {row.detail}
                                            </span>
                                        )}
                                    </TableCell>
                                    {row.values.map((value, index) => (
                                        <TableCell
                                            key={valueColumns[index]}
                                            className="text-right tabular-nums"
                                        >
                                            {value}
                                        </TableCell>
                                    ))}
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </CardContent>
        </Card>
    );
}
