<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Catalogs of the occupational evaluation form (FEMO), numbered and grouped
 * as in the state form. They repeat the lists of
 * `components/femo/femo-physical-exam.tsx` and
 * `components/femo/femo-risk-factors.tsx`, and build the same field keys,
 * so the PDF can read what the form sends.
 */
final class FemoCatalog
{
    /**
     * Activities of section G.
     *
     * @var list<int>
     */
    public const ACTIVITY_NUMBERS = [1, 2, 3, 4, 5, 6, 7];

    /**
     * Regions of section F. Each item is sent as `physical_exam[{key}]`,
     * where the key is the region number and the item letter ("2c").
     *
     * @return list<array{number: int, name: string, items: array<string, string>}>
     */
    public static function physicalExamRegions(): array
    {
        $regions = [
            1 => ['Piel', ['Cicatrices', 'Piel y faneras']],
            2 => ['Ojos', ['Párpados', 'Conjuntivas', 'Pupilas', 'Córnea', 'Motilidad']],
            3 => ['Oído', ['C. auditivo externo', 'Pabellón', 'Tímpanos']],
            4 => ['Orofaringe', ['Labios', 'Lengua', 'Faringe', 'Amígdalas', 'Dentadura']],
            5 => ['Nariz', ['Tabique', 'Cornetes', 'Mucosas', 'Senos paranasales']],
            6 => ['Cuello', ['Tiroides / masas', 'Movilidad']],
            7 => ['Tórax', ['Mamas', 'Corazón']],
            8 => ['Tórax', ['Pulmones', 'Parrilla costal']],
            9 => ['Abdomen', ['Vísceras', 'Pared abdominal']],
            10 => ['Columna', ['Flexibilidad', 'Desviación', 'Dolor']],
            11 => ['Pelvis', ['Pelvis', 'Genitales']],
            12 => ['Extremidades', ['Vascular', 'Miembros superiores', 'Miembros inferiores']],
            13 => ['Neurológico', ['Fuerza', 'Sensibilidad', 'Marcha', 'Reflejos']],
        ];

        return collect($regions)
            ->map(fn (array $region, int $number): array => [
                'number' => $number,
                'name' => $region[0],
                'items' => collect($region[1])
                    ->mapWithKeys(fn (string $item, int $index): array => [$number.chr(97 + $index) => $item])
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Risk factors of section G. Each risk is sent as `risks[{key}]`, with
     * the activities where it is present ("1".."7") and, for the "Otros"
     * rows, a free `description`.
     *
     * @return list<array{name: string, subgroups: list<array{name: string|null, risks: array<string, string>}>}>
     */
    public static function riskGroups(): array
    {
        $groups = [
            'Físico' => ['' => ['Temperaturas altas', 'Temperaturas bajas', 'Radiación ionizante', 'Radiación no ionizante', 'Ruido', 'Vibración', 'Iluminación', 'Ventilación', 'Fluido eléctrico', 'Otros']],
            'De seguridad' => [
                'Locativos' => ['Falta de señalización, aseo, desorden'],
                'Mecánicos' => ['Atrapamiento entre máquinas y/o superficies', 'Atrapamiento entre objetos', 'Caída de objetos', 'Caídas al mismo nivel', 'Caídas a diferente nivel', 'Pinchazos', 'Cortes', 'Choques / colisión vehicular', 'Atropellamientos por vehículos', 'Proyección de fluidos', 'Proyección de partículas – fragmentos', 'Contacto con superficies de trabajo'],
                'Eléctricos' => ['Contacto eléctrico'],
                'Otros' => ['Otros'],
            ],
            'Químico' => ['' => ['Polvos', 'Sólidos', 'Humos', 'Líquidos', 'Vapores', 'Aerosoles', 'Neblinas', 'Gaseosos', 'Otros']],
            'Biológico' => ['' => ['Virus', 'Hongos', 'Bacterias', 'Parásitos', 'Exposición a vectores', 'Exposición a animales selváticos', 'Otros']],
            'Ergonómico' => ['' => ['Manejo manual de cargas', 'Movimientos repetitivos', 'Posturas forzadas', 'Trabajos con PVD', 'Diseño inadecuado del puesto', 'Otros']],
            'Psicosocial' => ['' => ['Monotonía del trabajo', 'Sobrecarga laboral', 'Minuciosidad de la tarea', 'Alta responsabilidad', 'Autonomía en la toma de decisiones', 'Supervisión y estilos de dirección deficiente', 'Conflicto de rol', 'Falta de claridad en las funciones', 'Incorrecta distribución del trabajo', 'Turnos rotativos', 'Relaciones interpersonales', 'Inestabilidad laboral', 'Amenaza delincuencial', 'Otros']],
        ];

        $result = [];

        foreach ($groups as $groupName => $subgroups) {
            $groupSubgroups = [];

            foreach ($subgroups as $subgroupName => $risks) {
                $subgroupName = $subgroupName === '' ? null : $subgroupName;
                $groupSubgroups[] = [
                    'name' => $subgroupName,
                    'risks' => collect($risks)
                        ->mapWithKeys(fn (string $risk): array => [self::riskKey($groupName, $subgroupName, $risk) => $risk])
                        ->all(),
                ];
            }

            $result[] = ['name' => $groupName, 'subgroups' => $groupSubgroups];
        }

        return $result;
    }

    /**
     * Key of a risk, as the form builds it: the slugs of the group, the
     * subgroup (empty when there is none) and the risk, joined by "_".
     */
    public static function riskKey(string $group, ?string $subgroup, string $risk): string
    {
        return self::slug($group).'_'.self::slug($subgroup ?? '').'_'.self::slug($risk);
    }

    private static function slug(string $text): string
    {
        return Str::of($text)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->value();
    }
}
