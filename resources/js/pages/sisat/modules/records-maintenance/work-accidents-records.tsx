import CaseBoard from '@/components/sisat/case-board/case-board';
import type { CaseBoardPageProps } from '@/components/sisat/case-board/case-board';
import RegisteredCasesCard from '@/components/sisat/case-board/registered-cases-card';

/**
 * Page of the "work accidents records" activity of the "records maintenance"
 * SISAT module (literal 9.e): registered → documented → reconciled with the
 * accidents investigated in 5.a.
 */
export default function WorkAccidentsRecords(
    props: CaseBoardPageProps & { identified?: number },
) {
    return (
        <CaseBoard
            {...props}
            description="Registro de los presuntos accidentes de trabajo y de los calificados."
            indicators={
                <RegisteredCasesCard
                    registered={props.totals?.[props.stages[0].value]}
                    identified={props.identified}
                    source="la investigación de accidentes (5.a), sin contar incidentes"
                />
            }
        />
    );
}
