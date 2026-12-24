import { Download, FileUp } from 'lucide-react';
import { formatReachedAt } from '@/components/sisat/case-board/format';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { document } from '@/routes';
import type { DocumentVersion } from './types';

/** Uploaded versions of the document, newest first. */
export default function DocumentVersions({
    versions,
}: {
    versions: DocumentVersion[];
}) {
    return (
        <Card className="gap-0 py-0">
            <CardHeader className="border-b px-5 py-4">
                <CardTitle>Documentos y versiones</CardTitle>
            </CardHeader>
            <CardContent className="px-0">
                {versions.length === 0 ? (
                    <Empty>
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <FileUp />
                            </EmptyMedia>
                            <EmptyTitle>Aún no hay versiones</EmptyTitle>
                            <EmptyDescription>
                                Usa «Subir versión» para adjuntar la primera.
                            </EmptyDescription>
                        </EmptyHeader>
                    </Empty>
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="px-5">
                                    Documento
                                </TableHead>
                                <TableHead>Versión</TableHead>
                                <TableHead>Fecha</TableHead>
                                <TableHead>Cambios</TableHead>
                                <TableHead className="px-5">
                                    <span className="sr-only">Acciones</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {versions.map((version) => (
                                <TableRow key={version.number}>
                                    <TableCell className="px-5 font-medium whitespace-normal">
                                        {version.name}
                                    </TableCell>
                                    <TableCell className="tabular-nums">
                                        v{version.number}.0
                                    </TableCell>
                                    <TableCell className="tabular-nums">
                                        {formatReachedAt(version.uploaded_at)}
                                    </TableCell>
                                    <TableCell className="whitespace-pre-line text-muted-foreground">
                                        {version.notes ?? '—'}
                                    </TableCell>
                                    <TableCell className="px-5 text-right">
                                        <Button
                                            asChild
                                            variant="ghost"
                                            size="sm"
                                            title={version.document.filename}
                                        >
                                            <a
                                                href={
                                                    document(version.document)
                                                        .url
                                                }
                                            >
                                                <Download />
                                                <span className="sr-only">
                                                    Descargar versión{' '}
                                                    {version.number}
                                                </span>
                                            </a>
                                        </Button>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </CardContent>
        </Card>
    );
}
