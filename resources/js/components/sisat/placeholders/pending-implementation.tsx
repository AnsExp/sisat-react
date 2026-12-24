import { Construction } from 'lucide-react';
import { Card, CardContent } from '@/components/ui/card';

type PendingImplementationProps = {
    /** Page file that implements the view, relative to resources/js/pages. */
    page: string;
};

/**
 * Notice of a SISAT page that is not implemented yet, with the file to edit.
 */
export default function PendingImplementation({
    page,
}: PendingImplementationProps) {
    return (
        <Card className="border-dashed">
            <CardContent className="flex flex-col items-center gap-3 px-6 py-12 text-center">
                <div className="rounded-lg bg-muted p-3 text-muted-foreground">
                    <Construction className="size-6" />
                </div>
                <p className="font-medium">Vista en construcción</p>
                <p className="max-w-md text-sm text-muted-foreground">
                    Esta sección del SISAT todavía no está implementada.
                </p>
                <code className="rounded-sm bg-muted px-2 py-1 font-mono text-xs text-muted-foreground">
                    resources/js/pages/{page}.tsx
                </code>
            </CardContent>
        </Card>
    );
}
