import { useCanRecordActivity } from '@/hooks/use-can-record-activity';
import { Deferred } from '@inertiajs/react';
import { Upload } from 'lucide-react';
import { useState } from 'react';
import ActivityHeader from '@/components/sisat/activity-header';
import ActivityProgress from '@/components/sisat/activity-progress';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import type { Company, SisatActivity, SisatModule } from '@/types';
import DocumentContents from './document-contents';
import DocumentStages from './document-stages';
import DocumentVersionDialog from './document-version-dialog';
import DocumentVersions from './document-versions';
import type { DocumentLifecycle } from './types';

/** Props the server sends to every "document" board page (DocumentBoardData). */
export type DocumentBoardPageProps = {
    currentCompany: Company;
    module: SisatModule;
    activity: SisatActivity;
    suggestions: string[];
    progress?: number;
    lifecycle?: DocumentLifecycle;
};

type DocumentBoardProps = DocumentBoardPageProps & {
    /** Text under the title: what the activity is about. */
    description: string;
};

/**
 * Whole page of a "document" activity: a plan or evaluation the company
 * keeps current. Its minimum contents are marked one by one, and all of them
 * are needed to approve it. The progress is marked ÷ minimum contents.
 */
export default function DocumentBoard({
    currentCompany: company,
    module,
    activity,
    suggestions,
    progress,
    lifecycle,
    description,
}: DocumentBoardProps) {
    const canRecord = useCanRecordActivity();
    const [isUploadOpen, setIsUploadOpen] = useState(false);

    return (
        <div className="flex h-full flex-1 flex-col gap-4 p-4">
            <ActivityHeader
                company={company}
                module={module}
                activity={activity}
                description={description}
                actions={
                    canRecord && (
                        <Button onClick={() => setIsUploadOpen(true)}>
                            <Upload />
                            Subir versión
                        </Button>
                    )
                }
            />

            <ActivityProgress progress={progress} />

            <Deferred
                data="lifecycle"
                fallback={
                    <>
                        <Skeleton className="h-44 rounded-xl" />
                        <Skeleton className="h-72 rounded-xl" />
                    </>
                }
            >
                {lifecycle && (
                    <>
                        <DocumentStages
                            module={module}
                            activity={activity}
                            lifecycle={lifecycle}
                        />
                        <DocumentContents
                            module={module}
                            activity={activity}
                            lifecycle={lifecycle}
                        />
                        <DocumentVersions versions={lifecycle.versions} />
                    </>
                )}
            </Deferred>

            <DocumentVersionDialog
                module={module}
                activity={activity}
                suggestions={suggestions}
                open={isUploadOpen}
                onOpenChange={setIsUploadOpen}
            />
        </div>
    );
}
