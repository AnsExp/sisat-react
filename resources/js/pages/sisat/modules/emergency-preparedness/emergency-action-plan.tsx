import DocumentBoard from '@/components/sisat/document-board/document-board';
import type { DocumentBoardPageProps } from '@/components/sisat/document-board/document-board';

/**
 * Page of the "emergency action plan" activity of the "emergency
 * preparedness" SISAT module (literal 6.c): the plan of prehospital care and
 * medical evacuation.
 */
export default function EmergencyActionPlan(props: DocumentBoardPageProps) {
    return (
        <DocumentBoard
            {...props}
            description="Plan de acción ante una emergencia, atención prehospitalaria y evacuación médica."
        />
    );
}
