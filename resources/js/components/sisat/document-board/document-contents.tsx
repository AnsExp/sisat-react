import { useCanRecordActivity } from '@/hooks/use-can-record-activity';
import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import sisat from '@/routes/sisat';
import type { SisatActivity, SisatModule } from '@/types';
import type { DocumentLifecycle } from './types';

type DocumentContentsProps = {
    module: SisatModule;
    activity: SisatActivity;
    lifecycle: DocumentLifecycle;
};

/** Minimum contents of the document; each change is saved at once. */
export default function DocumentContents({
    module,
    activity,
    lifecycle: { contents },
}: DocumentContentsProps) {
    const canRecord = useCanRecordActivity();
    const [isSaving, setIsSaving] = useState(false);
    const checkedCount = contents.filter((item) => item.is_checked).length;

    const toggle = (content: string, checked: boolean) => {
        router.post(
            sisat.result({ module, activity }).url,
            { step: 'check', content, checked },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setIsSaving(true),
                onFinish: () => setIsSaving(false),
                onError: (errors) =>
                    toast.error(
                        errors.content ?? 'No se pudo guardar el contenido.',
                    ),
            },
        );
    };

    return (
        <Card className="gap-4 py-5">
            <CardHeader className="px-5">
                <CardTitle>Contenidos mínimos</CardTitle>
                <CardDescription>
                    {checkedCount} de {contents.length}
                    {canRecord &&
                        ' · marca cada contenido cuando esté incluido en el documento.'}
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-3 px-5">
                {contents.map((item) => (
                    <div key={item.key} className="flex items-center gap-3">
                        <Checkbox
                            id={`content-${item.key}`}
                            checked={item.is_checked}
                            disabled={isSaving || !canRecord}
                            onCheckedChange={(checked) =>
                                toggle(item.key, checked === true)
                            }
                        />
                        <Label
                            htmlFor={`content-${item.key}`}
                            className="font-normal"
                        >
                            {item.label}
                        </Label>
                    </div>
                ))}
            </CardContent>
        </Card>
    );
}
