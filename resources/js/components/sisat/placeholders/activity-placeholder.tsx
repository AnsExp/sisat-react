import ActivityHeader from '@/components/sisat/activity-header';
import type { Company, SisatActivity, SisatModule } from '@/types';
import PendingImplementation from './pending-implementation';

export type ActivityPlaceholderProps = {
    company: Company;
    module: SisatModule;
    activity: SisatActivity;
};

/**
 * Page of a SISAT activity that is not implemented yet: its header and a
 * notice with the page file to implement.
 */
export default function ActivityPlaceholder({
    company,
    module,
    activity,
}: ActivityPlaceholderProps) {
    return (
        <div className="flex h-full flex-1 flex-col gap-4 p-4">
            <ActivityHeader
                company={company}
                module={module}
                activity={activity}
            />
            <PendingImplementation
                page={`sisat/modules/${module.slug}/${activity.slug}`}
            />
        </div>
    );
}
