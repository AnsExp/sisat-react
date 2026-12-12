import type { ReactNode } from 'react';
import CaseBoardLayout from './case-board-layout';
import type { CasesPageProps } from './case-board-layout';
import type { CaseTypeOption, ConfiguredCase } from './types';

/** Props the server sends to every "cases" board page (CaseBoardData). */
export type CaseBoardPageProps = CasesPageProps<ConfiguredCase> & {
    /** Settings of the board, from config/sisat_boards.php. */
    board: {
        /** What a case is: "Hallazgo", "Caso sospechoso"... */
        item: string;
        employee: boolean;
        /** What the employee is in the case: "Trabajador", "Responsable"... */
        employee_label: string;
        types: CaseTypeOption[];
    };
};

type CaseBoardProps = CaseBoardPageProps & {
    /** Text under the title: what the activity is about. */
    description: string;
    /** Indicators of the activity, under the totals of the stages. */
    indicators?: ReactNode;
};

/** "Presunta EP" → "presunta EP": only the first letter, to keep acronyms. */
function lowerFirst(text: string): string {
    return text.charAt(0).toLowerCase() + text.slice(1);
}

/**
 * Whole page of a "cases" activity, whose types and stages come from
 * config/sisat_boards.php. The progress is cases in the last stage ÷ cases.
 */
export default function CaseBoard({
    description,
    indicators,
    ...page
}: CaseBoardProps) {
    const { item, employee, employee_label, types } = page.board;

    return (
        <CaseBoardLayout
            page={page}
            description={description}
            indicators={indicators}
            types={types}
            typeField="type"
            caseTypeLabel={(boardCase) => boardCase.type_label}
            hasEmployee={employee}
            employeeLabel={employee_label}
            storeTitle={`Registrar ${lowerFirst(item)}`}
            storeDescription={`El registro empieza en la etapa «${page.stages[0]?.label}».`}
            renderExtra={({ description: details }) =>
                details && (
                    <p
                        className="mt-1 line-clamp-3 text-xs whitespace-pre-line text-muted-foreground"
                        title={details}
                    >
                        {details}
                    </p>
                )
            }
        />
    );
}
