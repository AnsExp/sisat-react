import { Fragment } from 'react';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

type RiskGroup = {
    name: string;
    /** Risks with a subgroup, as the safety risks (locativos, mecánicos...). */
    subgroups: { name?: string; risks: string[] }[];
};

/** Risk factors of section G, grouped as in the state form. "Otros" rows are free text. */
const riskGroups: RiskGroup[] = [
    {
        name: 'Físico',
        subgroups: [
            {
                risks: [
                    'Temperaturas altas',
                    'Temperaturas bajas',
                    'Radiación ionizante',
                    'Radiación no ionizante',
                    'Ruido',
                    'Vibración',
                    'Iluminación',
                    'Ventilación',
                    'Fluido eléctrico',
                    'Otros',
                ],
            },
        ],
    },
    {
        name: 'De seguridad',
        subgroups: [
            {
                name: 'Locativos',
                risks: ['Falta de señalización, aseo, desorden'],
            },
            {
                name: 'Mecánicos',
                risks: [
                    'Atrapamiento entre máquinas y/o superficies',
                    'Atrapamiento entre objetos',
                    'Caída de objetos',
                    'Caídas al mismo nivel',
                    'Caídas a diferente nivel',
                    'Pinchazos',
                    'Cortes',
                    'Choques / colisión vehicular',
                    'Atropellamientos por vehículos',
                    'Proyección de fluidos',
                    'Proyección de partículas – fragmentos',
                    'Contacto con superficies de trabajo',
                ],
            },
            { name: 'Eléctricos', risks: ['Contacto eléctrico'] },
            { name: 'Otros', risks: ['Otros'] },
        ],
    },
    {
        name: 'Químico',
        subgroups: [
            {
                risks: [
                    'Polvos',
                    'Sólidos',
                    'Humos',
                    'Líquidos',
                    'Vapores',
                    'Aerosoles',
                    'Neblinas',
                    'Gaseosos',
                    'Otros',
                ],
            },
        ],
    },
    {
        name: 'Biológico',
        subgroups: [
            {
                risks: [
                    'Virus',
                    'Hongos',
                    'Bacterias',
                    'Parásitos',
                    'Exposición a vectores',
                    'Exposición a animales selváticos',
                    'Otros',
                ],
            },
        ],
    },
    {
        name: 'Ergonómico',
        subgroups: [
            {
                risks: [
                    'Manejo manual de cargas',
                    'Movimientos repetitivos',
                    'Posturas forzadas',
                    'Trabajos con PVD',
                    'Diseño inadecuado del puesto',
                    'Otros',
                ],
            },
        ],
    },
    {
        name: 'Psicosocial',
        subgroups: [
            {
                risks: [
                    'Monotonía del trabajo',
                    'Sobrecarga laboral',
                    'Minuciosidad de la tarea',
                    'Alta responsabilidad',
                    'Autonomía en la toma de decisiones',
                    'Supervisión y estilos de dirección deficiente',
                    'Conflicto de rol',
                    'Falta de claridad en las funciones',
                    'Incorrecta distribución del trabajo',
                    'Turnos rotativos',
                    'Relaciones interpersonales',
                    'Inestabilidad laboral',
                    'Amenaza delincuencial',
                    'Otros',
                ],
            },
        ],
    },
];

/** The state form has room for 7 important activities of the work day. */
const activityNumbers = [1, 2, 3, 4, 5, 6, 7];

/** Example activities, until they come from the position. */
const demoActivities = [
    'Atención al cliente',
    'Digitación de documentos',
    'Archivo físico',
];

const slug = (text: string): string =>
    text
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '_')
        .replace(/^_|_$/g, '');

/**
 * Section G: a matrix of risk factors against the important activities of
 * the work day. Each cell is marked when the activity exposes the worker to
 * the risk.
 */
export default function FemoRiskFactors() {
    return (
        <div className="overflow-hidden rounded-lg border">
            <Table className="w-full min-w-[56rem] border-collapse text-sm">
                <TableHeader className="bg-muted/50">
                    <TableRow>
                        <TableHead
                            scope="col"
                            className="h-auto w-28 border-b p-2 text-left text-xs font-medium whitespace-normal text-muted-foreground"
                        >
                            Factor
                        </TableHead>
                        <TableHead
                            scope="col"
                            className="h-auto border-b p-2 text-left text-xs font-medium whitespace-normal text-muted-foreground"
                        >
                            Riesgo
                        </TableHead>
                        {activityNumbers.map((number) => (
                            <TableHead
                                key={number}
                                scope="col"
                                className="h-auto w-28 border-b border-l p-1.5 align-bottom whitespace-normal"
                            >
                                <span className="mb-1 block text-center text-xs font-medium text-muted-foreground">
                                    Actividad {number}
                                </span>
                                <Input
                                    name={`activities[${number}]`}
                                    defaultValue={demoActivities[number - 1]}
                                    aria-label={`Actividad ${number}`}
                                    placeholder="—"
                                    className="h-8 px-2 text-xs"
                                />
                            </TableHead>
                        ))}
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {riskGroups.map((group) => {
                        const groupRowCount = group.subgroups.reduce(
                            (count, subgroup) => count + subgroup.risks.length,
                            0,
                        );

                        return group.subgroups.map(
                            (subgroup, subgroupIndex) => (
                                <Fragment
                                    key={`${group.name}-${subgroupIndex}`}
                                >
                                    {subgroup.risks.map((risk, riskIndex) => {
                                        const isFirstOfGroup =
                                            subgroupIndex === 0 &&
                                            riskIndex === 0;
                                        const riskKey = `${slug(group.name)}_${slug(subgroup.name ?? '')}_${slug(risk)}`;

                                        return (
                                            <TableRow
                                                key={risk}
                                                className={
                                                    isFirstOfGroup
                                                        ? 'border-t-2'
                                                        : undefined
                                                }
                                            >
                                                {isFirstOfGroup && (
                                                    <TableHead
                                                        scope="rowgroup"
                                                        rowSpan={groupRowCount}
                                                        className="h-auto bg-muted/30 p-2 text-left align-top text-xs font-semibold tracking-wide whitespace-normal uppercase"
                                                    >
                                                        {group.name}
                                                    </TableHead>
                                                )}
                                                <TableHead
                                                    scope="row"
                                                    className="h-auto p-2 text-left font-normal whitespace-normal"
                                                >
                                                    {subgroup.name &&
                                                        riskIndex === 0 && (
                                                            <span className="block text-xs text-muted-foreground">
                                                                {subgroup.name}
                                                            </span>
                                                        )}
                                                    {risk === 'Otros' ? (
                                                        <Input
                                                            name={`risks[${riskKey}][description]`}
                                                            placeholder="Otros: ¿cuál?"
                                                            aria-label={`Otro riesgo ${group.name.toLowerCase()}`}
                                                            className="h-8 text-sm"
                                                        />
                                                    ) : (
                                                        risk
                                                    )}
                                                </TableHead>
                                                {activityNumbers.map(
                                                    (number) => (
                                                        <TableCell
                                                            key={number}
                                                            className="border-l p-2 text-center"
                                                        >
                                                            <Checkbox
                                                                name={`risks[${riskKey}][${number}]`}
                                                                aria-label={`${risk}, actividad ${number}`}
                                                            />
                                                        </TableCell>
                                                    ),
                                                )}
                                            </TableRow>
                                        );
                                    })}
                                </Fragment>
                            ),
                        );
                    })}
                    <TableRow className="border-t-2 bg-muted/30">
                        <TableHead
                            scope="row"
                            colSpan={2}
                            className="h-auto p-2 text-left text-xs font-semibold tracking-wide whitespace-normal uppercase"
                        >
                            Medidas preventivas
                        </TableHead>
                        {activityNumbers.map((number) => (
                            <TableCell key={number} className="border-l p-1.5">
                                <Input
                                    name={`preventive_measures[${number}]`}
                                    aria-label={`Medidas preventivas, actividad ${number}`}
                                    placeholder="—"
                                    className="h-8 px-2 text-xs"
                                />
                            </TableCell>
                        ))}
                    </TableRow>
                </TableBody>
            </Table>
        </div>
    );
}
