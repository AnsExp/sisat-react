import ProgramBoard from '@/components/sisat/program-board/program-board';
import type { ProgramBoardPageProps } from '@/components/sisat/program-board/program-board';

/**
 * Page of the "public health programs" activity of the "general health care"
 * SISAT module (literal 8.b): the yearly program of screenings and campaigns.
 */
export default function PublicHealthPrograms(props: ProgramBoardPageProps) {
    return (
        <ProgramBoard
            {...props}
            description="Tamizajes y campañas de los programas de salud pública aplicables a los centros de trabajo."
        />
    );
}
