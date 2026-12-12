import CaseBoard from '@/components/sisat/case-board/case-board';
import type { CaseBoardPageProps } from '@/components/sisat/case-board/case-board';

/**
 * Page of the "new health services needs" activity of the "monitoring and
 * evaluation" SISAT module (literal 10.f): identified → proposed → approved →
 * implemented.
 */
export default function NewHealthServicesNeeds(props: CaseBoardPageProps) {
    return (
        <CaseBoard
            {...props}
            description="Necesidades de modificar o desarrollar servicios de salud en el trabajo."
        />
    );
}
