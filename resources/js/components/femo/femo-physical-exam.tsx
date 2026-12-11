import { Checkbox } from '@/components/ui/checkbox';

type ExamRegion = { number: number; name: string; items: string[] };

/** Regions of section F, numbered as in the state form. */
const examRegions: ExamRegion[] = [
    { number: 1, name: 'Piel', items: ['Cicatrices', 'Piel y faneras'] },
    {
        number: 2,
        name: 'Ojos',
        items: ['Párpados', 'Conjuntivas', 'Pupilas', 'Córnea', 'Motilidad'],
    },
    {
        number: 3,
        name: 'Oído',
        items: ['C. auditivo externo', 'Pabellón', 'Tímpanos'],
    },
    {
        number: 4,
        name: 'Orofaringe',
        items: ['Labios', 'Lengua', 'Faringe', 'Amígdalas', 'Dentadura'],
    },
    {
        number: 5,
        name: 'Nariz',
        items: ['Tabique', 'Cornetes', 'Mucosas', 'Senos paranasales'],
    },
    { number: 6, name: 'Cuello', items: ['Tiroides / masas', 'Movilidad'] },
    { number: 7, name: 'Tórax', items: ['Mamas', 'Corazón'] },
    { number: 8, name: 'Tórax', items: ['Pulmones', 'Parrilla costal'] },
    { number: 9, name: 'Abdomen', items: ['Vísceras', 'Pared abdominal'] },
    {
        number: 10,
        name: 'Columna',
        items: ['Flexibilidad', 'Desviación', 'Dolor'],
    },
    { number: 11, name: 'Pelvis', items: ['Pelvis', 'Genitales'] },
    {
        number: 12,
        name: 'Extremidades',
        items: ['Vascular', 'Miembros superiores', 'Miembros inferiores'],
    },
    {
        number: 13,
        name: 'Neurológico',
        items: ['Fuerza', 'Sensibilidad', 'Marcha', 'Reflejos'],
    },
];

const itemLetter = (index: number): string => String.fromCharCode(97 + index);

/**
 * Section F: the items with evidence of pathology are marked, and described
 * in the observation with their numeral (for example "2c").
 */
export default function FemoPhysicalExam() {
    return (
        <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            {examRegions.map((region) => (
                <fieldset key={region.number} className="rounded-lg border p-3">
                    <legend className="px-1 text-sm font-medium">
                        <span className="text-muted-foreground tabular-nums">
                            {region.number}.
                        </span>{' '}
                        {region.name}
                    </legend>
                    <div className="grid gap-2">
                        {region.items.map((item, index) => (
                            <label
                                key={item}
                                className="flex items-center gap-2 text-sm"
                            >
                                <Checkbox
                                    name={`physical_exam[${region.number}${itemLetter(index)}]`}
                                />
                                <span className="w-4 text-muted-foreground">
                                    {itemLetter(index)}.
                                </span>
                                {item}
                            </label>
                        ))}
                    </div>
                </fieldset>
            ))}
        </div>
    );
}
