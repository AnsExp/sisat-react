import { Download } from 'lucide-react';
import ActivityHeader from '@/components/sisat/activity-header';
import { Button } from '@/components/ui/button';
import type { Company, SisatActivity, SisatModule } from '@/types';

type ProcessMappingProps = {
    company: Company;
    module: SisatModule;
    activity: SisatActivity;
    can_export: boolean;
};

/**
 * Page of the "process mapping" activity of the "guidance and planning"
 * SISAT module. Its data comes from App\Http\Sisat\GuidancePlanning\ProcessMapping.
 */
export default function ProcessMapping({
    company,
    module,
    activity,
    can_export,
}: ProcessMappingProps) {
    return (
        <div className="flex h-full flex-1 flex-col gap-4 p-4">
            <ActivityHeader
                company={company}
                module={module}
                activity={activity}
                description={`Procesos de ${company.name} con los riesgos identificados en cada uno.`}
                actions={
                    can_export && (
                        <Button variant="outline">
                            <Download />
                            Exportar
                        </Button>
                    )
                }
            />
        </div>
    );
}
