import CaseBoard from '@/components/sisat/case-board/case-board';
import type { CaseBoardPageProps } from '@/components/sisat/case-board/case-board';
import RegisteredCasesCard from '@/components/sisat/case-board/registered-cases-card';

/**
 * Page of the "occupational diseases records" activity of the "records
 * maintenance" SISAT module (literal 9.d): registered → documented →
 * reconciled with the cases investigated in 7.d.
 */
export default function OccupationalDiseasesRecords(
    props: CaseBoardPageProps & { identified?: number },
) {
    return (
        <CaseBoard
            {...props}
            description="Registro de las presuntas enfermedades profesionales y de las calificadas."
            indicators={
                <RegisteredCasesCard
                    registered={props.totals?.[props.stages[0].value]}
                    identified={props.identified}
                    source="la investigación de enfermedades profesionales (7.d)"
                />
            }
        />
    );
}
