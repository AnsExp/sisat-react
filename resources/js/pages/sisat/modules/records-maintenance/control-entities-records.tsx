import CaseBoard from '@/components/sisat/case-board/case-board';
import type { CaseBoardPageProps } from '@/components/sisat/case-board/case-board';

/**
 * Page of the "control entities records" activity of the "records
 * maintenance" SISAT module (literal 9.h): received → in preparation →
 * answered.
 */
export default function ControlEntitiesRecords(props: CaseBoardPageProps) {
    return (
        <CaseBoard
            {...props}
            description="Registros de seguridad y salud en el trabajo solicitados por los entes de control."
        />
    );
}
