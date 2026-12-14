@use('App\Enums\EvaluationType')
@use('App\Enums\Gender')
@use('App\Enums\Laterality')
@use('App\Enums\WorkAptitude')
@use('App\Support\FemoCatalog')
@use('Illuminate\Support\Carbon')
@php
    /**
     * Occupational medical evaluation (state form, "FORMULARIO EVALUACIONES
     * OCUPACIONALES 2025"): sections A to P in three pages and the
     * certificate in the fourth one, filled with the FEMO form.
     *
     * @var App\Models\Employee $employee With company.ciiu, workspace, position, ciuo and vitalSigns.
     * @var array<string, mixed> $evaluation Validated data of App\Http\Requests\FemoRequest.
     * @var Illuminate\Support\Collection<int, App\Models\VulnerabilityGroup> $vulnerabilityGroups
     * @var list<int> $priorityCareGroupIds Groups of the employee in force on the attention day.
     * @var Carbon\CarbonInterface $issuedAt
     */


    $value = fn (string $key, mixed $default = '') => data_get($evaluation, $key) ?? $default;
    $box = fn (bool $checked): string => '<span class="box">'.($checked ? 'X' : '&nbsp;').'</span>';
    $checked = fn (string $key): bool => filled($value($key, null));
    $date = fn (?string $day): string => $day ? Carbon::parse($day)->format('Y/m/d') : '';

    /**
     * Rows of a repeatable table without the empty ones, padded with empty
     * rows to keep the shape of the printed form.
     */
    $rows = function (string $key, int $minimum) use ($value): array {
        $filled = collect($value($key, []))
            ->filter(fn ($row) => is_array($row) && collect($row)->filter(fn ($field) => filled($field))->isNotEmpty())
            ->values();

        return $filled->pad(max($minimum, $filled->count()), [])->all();
    };

    $attendedAt = Carbon::parse($value('attended_at'));
    $evaluationType = EvaluationType::from($value('evaluation_type'));
    $aptitude = WorkAptitude::from($value('aptitude'));
    $vitalSign = fn (string $key) => $employee->vitalSigns->firstWhere('key', $key)?->value;
    $laterality = Laterality::tryFrom((string) $vitalSign('laterality'));
    $weight = $value('weight', null);
    $height = $value('height', null);
    $bodyMassIndex = $weight && $height ? number_format($weight / (($height / 100) ** 2), 1) : '';
    $age = $employee->birthday ? (int) $employee->birthday->diffInYears($attendedAt) : null;

    $evaluationTypes = [
        EvaluationType::INCOME->value => 'INGRESO',
        EvaluationType::NEWSPAPER->value => 'PERIÓDICO',
        EvaluationType::REFOUND->value => 'REINTEGRO',
        EvaluationType::WITHDRAWAL->value => 'RETIRO',
    ];
    $aptitudes = [
        WorkAptitude::FIT->value => 'APTO',
        WorkAptitude::FIT_UNDER_OBSERVATION->value => 'APTO EN OBSERVACIÓN',
        WorkAptitude::FIT_WITH_RESTRICTIONS->value => 'APTO CON LIMITACIONES',
        WorkAptitude::UNFIT->value => 'NO APTO',
    ];
    $familyPlanning = [
        'yes' => 'Sí',
        'no' => 'No',
        'no_answer' => 'No responde',
    ];
    $substances = [
        'tobacco' => 'Tabaco',
        'alcohol' => 'Alcohol',
        'other' => 'Otras',
    ];
    $activities = FemoCatalog::ACTIVITY_NUMBERS;
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Evaluación médica ocupacional · {{ $employee->display_name(true) }}</title>
    <style>
        @page {
            margin: 9mm 10mm;
        }

        * {
            font-family: DejaVu Sans, sans-serif;
            font-size: 6.2pt;
        }

        h1 {
            font-size: 10pt;
            text-align: center;
            margin: 0 0 4pt;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            margin-bottom: 3pt;
        }

        td,
        th {
            border: 0.5pt solid #555;
            padding: 1pt 2.5pt;
            vertical-align: top;
        }

        th {
            background-color: #dbe5f1;
            font-weight: bold;
            text-align: left;
        }

        th.section {
            background-color: #1f3864;
            color: #fff;
            font-size: 7pt;
        }

        th.center,
        td.center {
            text-align: center;
        }

        td.value {
            min-height: 9pt;
        }

        .label {
            font-size: 6pt;
            color: #333;
            display: block;
        }

        .box {
            display: inline-block;
            width: 7pt;
            height: 7pt;
            line-height: 7pt;
            border: 0.5pt solid #333;
            text-align: center;
            font-size: 6pt;
            font-weight: bold;
            vertical-align: middle;
            margin-right: 2pt;
        }

        .note {
            font-size: 6pt;
            color: #555;
            font-style: italic;
        }

        .text {
            white-space: pre-line;
        }

        .tall {
            height: 22pt;
        }

        table.compact td,
        table.compact th {
            padding: 0.6pt 2pt;
        }

        .page-break {
            page-break-before: always;
        }

        .signature {
            height: 38pt;
        }
    </style>
</head>

<body>
    {{-- ===================== Página 1 ===================== --}}
    <h1>FORMULARIO DE EVALUACIÓN MÉDICA OCUPACIONAL</h1>

    <table>
        <tr>
            <th class="section" colspan="6">A. DATOS DEL ESTABLECIMIENTO - DATOS DEL USUARIO</th>
        </tr>
        <tr>
            <th>INSTITUCIÓN DEL SISTEMA</th>
            <th>RUC</th>
            <th>CIIU</th>
            <th>ESTABLECIMIENTO / CENTRO DE TRABAJO</th>
            <th>NÚMERO DE HISTORIA CLÍNICA</th>
            <th>NÚMERO DE ARCHIVO</th>
        </tr>
        <tr>
            <td>{{ $value('institution') }}</td>
            <td>{{ $employee->company->ruc }}</td>
            <td>{{ $employee->company->ciiu?->code }}</td>
            <td>{{ $value('establishment') }}</td>
            <td>{{ $value('clinical_history_number') }}</td>
            <td>{{ $value('file_number') }}</td>
        </tr>
    </table>

    <table>
        <tr>
            <th>PRIMER APELLIDO</th>
            <th>SEGUNDO APELLIDO</th>
            <th>PRIMER NOMBRE</th>
            <th>SEGUNDO NOMBRE</th>
        </tr>
        <tr>
            <td>{{ $employee->last_name }}</td>
            <td>{{ $employee->second_last_name }}</td>
            <td>{{ $employee->first_name }}</td>
            <td>{{ $employee->second_first_name }}</td>
        </tr>
    </table>

    <table>
        <tr>
            <th style="width: 34%;">ATENCIÓN PRIORITARIA</th>
            <th>SEXO</th>
            <th>FECHA DE NACIMIENTO (aaaa/mm/dd)</th>
            <th>EDAD</th>
            <th>GRUPO SANGUÍNEO</th>
            <th>LATERALIDAD</th>
        </tr>
        <tr>
            <td>
                @foreach ($vulnerabilityGroups as $group)
                    {!! $box(in_array($group->id, $priorityCareGroupIds, true)) !!}{{ $group->name }}<br>
                @endforeach
            </td>
            <td>
                {!! $box($employee->gender === Gender::MALE) !!}Hombre
                {!! $box($employee->gender === Gender::FEMALE) !!}Mujer
            </td>
            <td>{{ $employee->birthday?->format('Y/m/d') }}</td>
            <td>{{ $age !== null ? $age.' años' : '' }}</td>
            <td>{{ $vitalSign('blood_type') }}</td>
            <td>{{ $laterality?->label() }}</td>
        </tr>
    </table>

    <table>
        <tr>
            <th class="section" colspan="4">B. MOTIVO DE CONSULTA</th>
        </tr>
        <tr>
            <th colspan="2">PUESTO DE TRABAJO (CIUO)</th>
            <th colspan="2">FECHA DE ATENCIÓN (aaaa/mm/dd)</th>
        </tr>
        <tr>
            <td colspan="2">{{ $employee->ciuo ? $employee->ciuo->code.' · '.$employee->ciuo->title : '' }}</td>
            <td colspan="2">{{ $attendedAt->format('Y/m/d') }}</td>
        </tr>
        <tr>
            <th colspan="2">FECHA DE INGRESO AL TRABAJO (aaaa/mm/dd)</th>
            <th>FECHA DE REINTEGRO (aaaa/mm/dd)</th>
            <th>FECHA DEL ÚLTIMO DÍA LABORAL / SALIDA (aaaa/mm/dd)</th>
        </tr>
        <tr>
            <td colspan="2">{{ $date($value('admission_date', null)) }}</td>
            <td>{{ $date($value('return_date', null)) }}</td>
            <td>{{ $date($value('last_work_day', null)) }}</td>
        </tr>
        <tr>
            @foreach ($evaluationTypes as $type => $label)
                <td>{!! $box($evaluationType->value === $type) !!}{{ $label }}</td>
            @endforeach
        </tr>
        <tr>
            <td colspan="4"><strong>Observación:</strong> <span class="text">{{ $value('reason_observation') }}</span></td>
        </tr>
    </table>

    <table>
        <tr>
            <th class="section" colspan="4">C. ANTECEDENTES PERSONALES</th>
        </tr>
        <tr>
            <th style="width: 22%;">ANTECEDENTES CLÍNICOS Y QUIRÚRGICOS</th>
            <td colspan="3" class="text">{{ $value('clinical_history') }}</td>
        </tr>
        <tr>
            <th>ANTECEDENTES FAMILIARES</th>
            <td colspan="3" class="text">{{ $value('family_history') }}</td>
        </tr>
        <tr>
            <th rowspan="2">CONDICIÓN ESPECIAL PARA LAS ATENCIONES DE URGENCIA, EMERGENCIA Y TRATAMIENTO MÉDICO (referido por el paciente)</th>
            <td colspan="3">
                En caso de requerir transfusiones autoriza:
                {!! $box($value('authorizes_transfusions') === 'yes') !!}SÍ
                {!! $box($value('authorizes_transfusions') === 'no') !!}NO
            </td>
        </tr>
        <tr>
            <td colspan="3">
                Se encuentra bajo algún tratamiento hormonal:
                {!! $box($value('hormonal_treatment') === 'yes') !!}SÍ
                {!! $box($value('hormonal_treatment') === 'no') !!}NO
                @if (filled($value('hormonal_treatment_description')))
                    — ¿Cuál? {{ $value('hormonal_treatment_description') }}
                @endif
            </td>
        </tr>
    </table>

    <table>
        <tr>
            <th colspan="6">ANTECEDENTES GINECO OBSTÉTRICOS</th>
        </tr>
        <tr>
            <th>FECHA DE LA ÚLTIMA MENSTRUACIÓN (aaaa/mm/dd)</th>
            <th class="center">GESTAS</th>
            <th class="center">PARTOS</th>
            <th class="center">CESÁREAS</th>
            <th class="center">ABORTOS</th>
            <th>MÉTODO DE PLANIFICACIÓN FAMILIAR</th>
        </tr>
        <tr>
            <td>{{ $date($value('last_menstruation_date', null)) }}</td>
            <td class="center">{{ $value('pregnancies') }}</td>
            <td class="center">{{ $value('births') }}</td>
            <td class="center">{{ $value('cesareans') }}</td>
            <td class="center">{{ $value('abortions') }}</td>
            <td>
                @foreach ($familyPlanning as $option => $label)
                    {!! $box($value('gynecological.family_planning') === $option) !!}{{ $label }}
                @endforeach
                @if (filled($value('gynecological.family_planning_method')))
                    — ¿Cuál? {{ $value('gynecological.family_planning_method') }}
                @endif
            </td>
        </tr>
    </table>

    @php
        $gynecologicalExams = $rows('gynecological.exams', 1);
        $maleExams = $rows('male_reproductive.exams', 1);
    @endphp
    <table>
        <tr>
            <th colspan="3" style="width: 50%;">EXÁMENES GINECO OBSTÉTRICOS</th>
            <th colspan="3">ANTECEDENTES REPRODUCTIVOS MASCULINOS · EXÁMENES</th>
        </tr>
        <tr>
            <th>¿CUÁL?</th>
            <th class="center">TIEMPO (años)</th>
            <th>RESULTADO*</th>
            <th>¿CUÁL?</th>
            <th class="center">TIEMPO (años)</th>
            <th>RESULTADO*</th>
        </tr>
        @foreach (range(0, max(count($gynecologicalExams), count($maleExams)) - 1) as $index)
            <tr>
                <td>{{ $gynecologicalExams[$index]['name'] ?? '' }}&nbsp;</td>
                <td class="center">{{ $gynecologicalExams[$index]['years'] ?? '' }}</td>
                <td>{{ $gynecologicalExams[$index]['result'] ?? '' }}</td>
                <td>{{ $maleExams[$index]['name'] ?? '' }}</td>
                <td class="center">{{ $maleExams[$index]['years'] ?? '' }}</td>
                <td>{{ $maleExams[$index]['result'] ?? '' }}</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="3" class="note">* Registrar el resultado únicamente si interfiere con la actividad laboral y previa autorización del titular.</td>
            <td colspan="3">
                Planificación familiar:
                @foreach ($familyPlanning as $option => $label)
                    {!! $box($value('male_reproductive.family_planning') === $option) !!}{{ $label }}
                @endforeach
                @if (filled($value('male_reproductive.family_planning_method')))
                    — ¿Cuál? {{ $value('male_reproductive.family_planning_method') }}
                @endif
            </td>
        </tr>
    </table>

    @php
        $physicalActivities = $rows('physical_activities', 1);
        $medications = $rows('medications', 1);
        $lifestyleRows = max(count($substances), count($physicalActivities), count($medications));
        $substanceKeys = array_keys($substances);
    @endphp
    <table>
        <tr>
            <th colspan="5" style="width: 55%;">CONSUMO DE SUSTANCIAS</th>
            <th colspan="2">ESTILO DE VIDA · ACTIVIDAD FÍSICA</th>
            <th colspan="2">CONDICIÓN PREEXISTENTE · MEDICACIÓN HABITUAL</th>
        </tr>
        <tr>
            <th></th>
            <th class="center">CONSUMO (meses)</th>
            <th class="center">EX CONSUMIDOR</th>
            <th class="center">ABSTINENCIA (meses)</th>
            <th class="center">NO CONSUME</th>
            <th>¿CUÁL?</th>
            <th>TIEMPO</th>
            <th>¿CUÁL?</th>
            <th>CANTIDAD</th>
        </tr>
        @foreach (range(0, $lifestyleRows - 1) as $index)
            @php $key = $substanceKeys[$index] ?? null; @endphp
            <tr>
                @if ($key)
                    <th>
                        {{ $substances[$key] }}@if ($key === 'other' && filled($value('substances.other.name'))): {{ $value('substances.other.name') }}@endif
                    </th>
                    <td class="center">{{ $value("substances.{$key}.months") }}</td>
                    <td class="center">{!! $box($checked("substances.{$key}.former")) !!}</td>
                    <td class="center">{{ $value("substances.{$key}.abstinence_months") }}</td>
                    <td class="center">{!! $box($checked("substances.{$key}.none")) !!}</td>
                @else
                    <td colspan="5"></td>
                @endif
                <td>{{ $physicalActivities[$index]['name'] ?? '' }}</td>
                <td>{{ $physicalActivities[$index]['time'] ?? '' }}</td>
                <td>{{ $medications[$index]['name'] ?? '' }}</td>
                <td>{{ $medications[$index]['amount'] ?? '' }}</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="9"><strong>Observación:</strong> <span class="text">{{ $value('background_observation') }}</span></td>
        </tr>
    </table>

    <table>
        <tr>
            <th class="section">D. ENFERMEDAD O PROBLEMA ACTUAL</th>
        </tr>
        <tr>
            <td class="text tall">{{ $value('current_illness') }}</td>
        </tr>
    </table>

    <table>
        <tr>
            <th class="section" colspan="9">E. CONSTANTES VITALES Y ANTROPOMETRÍA</th>
        </tr>
        <tr>
            <th class="center">TEMPERATURA (°C)</th>
            <th class="center">PRESIÓN ARTERIAL (mmHg)</th>
            <th class="center">FREC. CARDIACA (lat/min)</th>
            <th class="center">FREC. RESPIRATORIA (fr/min)</th>
            <th class="center">SATURACIÓN O2 (%)</th>
            <th class="center">PESO (kg)</th>
            <th class="center">TALLA (cm)</th>
            <th class="center">IMC (kg/m²)</th>
            <th class="center">PERÍM. ABDOMINAL (cm)</th>
        </tr>
        <tr>
            <td class="center">{{ $value('temperature') }}</td>
            <td class="center">{{ $value('blood_pressure') }}</td>
            <td class="center">{{ $value('heart_rate') }}</td>
            <td class="center">{{ $value('respiratory_rate') }}</td>
            <td class="center">{{ $value('oxygen_saturation') }}</td>
            <td class="center">{{ $weight }}</td>
            <td class="center">{{ $height }}</td>
            <td class="center">{{ $bodyMassIndex }}</td>
            <td class="center">{{ $value('abdominal_perimeter') }}</td>
        </tr>
    </table>

    <table>
        <tr>
            <th class="section" colspan="7">F. EXAMEN FÍSICO REGIONAL</th>
        </tr>
        @foreach (array_chunk(FemoCatalog::physicalExamRegions(), 7) as $regionRow)
            <tr>
                @foreach ($regionRow as $region)
                    <td style="width: 14.28%;">
                        <strong>{{ $region['number'] }}. {{ $region['name'] }}</strong><br>
                        @foreach ($region['items'] as $key => $item)
                            {!! $box($checked("physical_exam.{$key}")) !!}{{ substr($key, -1) }}. {{ $item }}<br>
                        @endforeach
                    </td>
                @endforeach
                @for ($empty = count($regionRow); $empty < 7; $empty++)
                    <td></td>
                @endfor
            </tr>
        @endforeach
        <tr>
            <td colspan="7" class="note">Si existe evidencia de patología marcar con "X" y describir en la siguiente sección colocando el numeral.</td>
        </tr>
        <tr>
            <td colspan="7"><strong>Observación:</strong> <span class="text">{{ $value('physical_exam_observation') }}</span></td>
        </tr>
    </table>

    {{-- ===================== Página 2 ===================== --}}
    <div class="page-break"></div>

    <table class="compact">
        <tr>
            <th class="section" colspan="{{ 3 + count($activities) }}">G. FACTORES DE RIESGO DEL TRABAJO ACTUAL</th>
        </tr>
        <tr>
            <th colspan="3">PUESTO DE TRABAJO</th>
            <td colspan="{{ count($activities) }}">{{ $employee->position?->name }}{{ $employee->ciuo ? ' (CIUO '.$employee->ciuo->code.')' : '' }}</td>
        </tr>
        <tr>
            <th colspan="3">ACTIVIDADES IMPORTANTES DENTRO DE LA JORNADA LABORAL</th>
            @foreach ($activities as $number)
                <th class="center">{{ $number }}</th>
            @endforeach
        </tr>
        <tr>
            <td colspan="3"></td>
            @foreach ($activities as $number)
                <td style="width: 7.5%;">{{ $value("activities.{$number}") }}</td>
            @endforeach
        </tr>
        @foreach (FemoCatalog::riskGroups() as $group)
            @php
                $groupRowCount = collect($group['subgroups'])->sum(fn ($subgroup) => count($subgroup['risks']));
                $isFirstGroupRow = true;
            @endphp
            @foreach ($group['subgroups'] as $subgroup)
                @php $isFirstSubgroupRow = true; @endphp
                @foreach ($subgroup['risks'] as $riskKey => $risk)
                    <tr>
                        @if ($isFirstGroupRow)
                            <th rowspan="{{ $groupRowCount }}" style="width: 8%;">{{ mb_strtoupper($group['name']) }}</th>
                            @php $isFirstGroupRow = false; @endphp
                        @endif
                        @if ($subgroup['name'] && $isFirstSubgroupRow)
                            <td rowspan="{{ count($subgroup['risks']) }}" style="width: 8%;">{{ mb_strtoupper($subgroup['name']) }}</td>
                        @endif
                        @php $isFirstSubgroupRow = false; @endphp
                        <td @if (! $subgroup['name']) colspan="2" @endif>
                            {{ $risk }}@if ($risk === 'Otros' && filled($value("risks.{$riskKey}.description"))): {{ $value("risks.{$riskKey}.description") }}@endif
                        </td>
                        @foreach ($activities as $number)
                            <td class="center">{{ $checked("risks.{$riskKey}.{$number}") ? 'X' : '' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            @endforeach
        @endforeach
        <tr>
            <th colspan="3">MEDIDAS PREVENTIVAS</th>
            @foreach ($activities as $number)
                <td>{{ $value("preventive_measures.{$number}") }}</td>
            @endforeach
        </tr>
    </table>

    {{-- ===================== Página 3 ===================== --}}
    <div class="page-break"></div>

    <table>
        <tr>
            <th class="section" colspan="11">H. ACTIVIDAD LABORAL / INCIDENTES / ACCIDENTES / ENFERMEDADES OCUPACIONALES</th>
        </tr>
        <tr>
            <th colspan="11">ANTECEDENTES DE EMPLEOS ANTERIORES Y/O TRABAJO ACTUAL</th>
        </tr>
        <tr>
            <th rowspan="2">CENTRO DE TRABAJO</th>
            <th rowspan="2">ACTIVIDADES QUE DESEMPEÑABA</th>
            <th colspan="2" class="center">TRABAJO</th>
            <th rowspan="2">TIEMPO DE TRABAJO</th>
            <th colspan="3" class="center">ACCIDENTES DE TRABAJO Y ENFERMEDADES PROFESIONALES</th>
            <th class="center">CALIFICADO POR EL IESS</th>
            <th rowspan="2">FECHA / ESPECIFICAR</th>
            <th rowspan="2">OBSERVACIONES</th>
        </tr>
        <tr>
            <th class="center">ANTERIOR</th>
            <th class="center">ACTUAL</th>
            <th class="center">INCIDENTE</th>
            <th class="center">ACCIDENTE</th>
            <th class="center">ENF. PROF.</th>
            <th class="center">SÍ / NO</th>
        </tr>
        @foreach ($rows('work_history', 3) as $job)
            <tr>
                <td>{{ $job['workplace'] ?? '' }}&nbsp;</td>
                <td>{{ $job['activities'] ?? '' }}</td>
                <td class="center">{{ ($job['period'] ?? null) === 'previous' ? 'X' : '' }}</td>
                <td class="center">{{ ($job['period'] ?? null) === 'current' ? 'X' : '' }}</td>
                <td>{{ $job['duration'] ?? '' }}</td>
                <td class="center">{{ filled($job['incident'] ?? null) ? 'X' : '' }}</td>
                <td class="center">{{ filled($job['accident'] ?? null) ? 'X' : '' }}</td>
                <td class="center">{{ filled($job['occupational_disease'] ?? null) ? 'X' : '' }}</td>
                <td class="center">{{ ['yes' => 'SÍ', 'no' => 'NO'][$job['qualified_by_iess'] ?? ''] ?? '' }}</td>
                <td>{{ $date($job['date'] ?? null) }} {{ $job['specification'] ?? '' }}</td>
                <td>{{ $job['observations'] ?? '' }}</td>
            </tr>
        @endforeach
    </table>

    <table>
        <tr>
            <th class="section" colspan="3">I. ACTIVIDADES EXTRA LABORALES</th>
        </tr>
        <tr>
            <th style="width: 30%;">TIPO DE ACTIVIDAD</th>
            <th style="width: 15%;">FECHA (aaaa/mm/dd)</th>
            <th>DESCRIPCIÓN</th>
        </tr>
        @foreach ($rows('extra_activities', 1) as $activity)
            <tr>
                <td>{{ $activity['type'] ?? '' }}&nbsp;</td>
                <td>{{ $date($activity['date'] ?? null) }}</td>
                <td class="text">{{ $activity['description'] ?? '' }}</td>
            </tr>
        @endforeach
    </table>

    <table>
        <tr>
            <th class="section" colspan="3">J. RESULTADOS DE EXÁMENES GENERALES Y ESPECÍFICOS DE ACUERDO AL RIESGO Y PUESTO DE TRABAJO (IMAGEN, LABORATORIO Y OTROS)</th>
        </tr>
        <tr>
            <th style="width: 30%;">NOMBRE DEL EXAMEN</th>
            <th style="width: 15%;">FECHA (aaaa/mm/dd)</th>
            <th>RESULTADOS</th>
        </tr>
        @foreach ($rows('exams', 2) as $exam)
            <tr>
                <td>{{ $exam['name'] ?? '' }}&nbsp;</td>
                <td>{{ $date($exam['date'] ?? null) }}</td>
                <td>{{ $exam['result'] ?? '' }}</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="3"><strong>Observaciones:</strong> <span class="text">{{ $value('exams_observation') }}</span></td>
        </tr>
    </table>

    <table>
        <tr>
            <th class="section" colspan="5">K. DIAGNÓSTICO <span style="font-weight: normal;">(PRE: presuntivo · DEF: definitivo)</span></th>
        </tr>
        <tr>
            <th class="center" style="width: 4%;"></th>
            <th style="width: 12%;">CIE-10</th>
            <th>DESCRIPCIÓN</th>
            <th class="center" style="width: 6%;">PRE</th>
            <th class="center" style="width: 6%;">DEF</th>
        </tr>
        @php $diagnoses = array_values($value('diagnoses', [])); @endphp
        @foreach (range(0, 5) as $index)
            @php $diagnosis = $diagnoses[$index] ?? []; @endphp
            <tr>
                <td class="center">{{ $index + 1 }}</td>
                <td>{{ $diagnosis['code'] ?? '' }}</td>
                <td>{{ $diagnosis['description'] ?? '' }}</td>
                <td class="center">{{ ($diagnosis['type'] ?? null) === 'pre' ? 'X' : '' }}</td>
                <td class="center">{{ ($diagnosis['type'] ?? null) === 'def' ? 'X' : '' }}</td>
            </tr>
        @endforeach
    </table>

    <table>
        <tr>
            <th class="section" colspan="4">L. APTITUD MÉDICA PARA EL TRABAJO</th>
        </tr>
        <tr>
            @foreach ($aptitudes as $option => $label)
                <td>{!! $box($aptitude->value === $option) !!}{{ $label }}</td>
            @endforeach
        </tr>
        <tr>
            <td colspan="4"><strong>Observaciones:</strong> <span class="text">{{ $value('aptitude_observation') }}</span></td>
        </tr>
    </table>

    <table>
        <tr>
            <th class="section">M. RECOMENDACIONES Y/O TRATAMIENTO</th>
        </tr>
        <tr>
            <td class="text tall">{{ $value('recommendations') }}</td>
        </tr>
    </table>

    <table>
        <tr>
            <th class="section" colspan="2">N. RETIRO (evaluación)</th>
        </tr>
        <tr>
            <td style="width: 60%;">SE REALIZA LA EVALUACIÓN</td>
            <td>
                {!! $box($value('withdrawal.performed') === 'yes') !!}SÍ
                {!! $box($value('withdrawal.performed') === 'no') !!}NO
            </td>
        </tr>
        <tr>
            <td>LA CONDICIÓN DE SALUD ESTÁ RELACIONADA CON EL TRABAJO</td>
            <td>
                {!! $box($value('withdrawal.work_related') === 'yes') !!}SÍ
                {!! $box($value('withdrawal.work_related') === 'no') !!}NO
            </td>
        </tr>
        <tr>
            <td colspan="2"><strong>Observación:</strong> <span class="text">{{ $value('withdrawal.observation') }}</span></td>
        </tr>
    </table>

    <table>
        <tr>
            <th class="section" colspan="3">O. DATOS DEL PROFESIONAL</th>
            <th class="section">P. FIRMA DEL TRABAJADOR</th>
        </tr>
        <tr>
            <th>NOMBRES Y APELLIDOS DEL PROFESIONAL</th>
            <th>CÓDIGO MÉDICO</th>
            <th>FIRMA Y SELLO</th>
            <td rowspan="2" style="width: 25%;"></td>
        </tr>
        <tr>
            <td class="signature">{{ $value('professional_name') }}</td>
            <td>{{ $value('professional_code') }}</td>
            <td></td>
        </tr>
    </table>

    {{-- ===================== Página 4: certificado ===================== --}}
    <div class="page-break"></div>

    <h1>CERTIFICADO - EVALUACIÓN MÉDICA OCUPACIONAL</h1>

    <table>
        <tr>
            <th class="section" colspan="6">A. DATOS DEL ESTABLECIMIENTO - DATOS DEL USUARIO</th>
        </tr>
        <tr>
            <th>INSTITUCIÓN DEL SISTEMA</th>
            <th>RUC</th>
            <th>CIIU</th>
            <th>ESTABLECIMIENTO / CENTRO DE TRABAJO</th>
            <th>NÚMERO DE FORMULARIO</th>
            <th>NÚMERO DE ARCHIVO</th>
        </tr>
        <tr>
            <td>{{ $value('institution') }}</td>
            <td>{{ $employee->company->ruc }}</td>
            <td>{{ $employee->company->ciiu?->code }}</td>
            <td>{{ $value('establishment') }}</td>
            <td>{{ $value('clinical_history_number') }}</td>
            <td>{{ $value('file_number') }}</td>
        </tr>
    </table>

    <table>
        <tr>
            <th>PRIMER APELLIDO</th>
            <th>SEGUNDO APELLIDO</th>
            <th>PRIMER NOMBRE</th>
            <th>SEGUNDO NOMBRE</th>
            <th>SEXO</th>
            <th>PUESTO DE TRABAJO (CIUO)</th>
        </tr>
        <tr>
            <td>{{ $employee->last_name }}</td>
            <td>{{ $employee->second_last_name }}</td>
            <td>{{ $employee->first_name }}</td>
            <td>{{ $employee->second_first_name }}</td>
            <td>{{ $employee->gender?->label() }}</td>
            <td>{{ $employee->ciuo ? $employee->ciuo->code.' · '.$employee->ciuo->title : '' }}</td>
        </tr>
    </table>

    <table>
        <tr>
            <th class="section" colspan="4">B. DATOS GENERALES</th>
        </tr>
        <tr>
            <th>FECHA DE EMISIÓN (aaaa/mm/dd)</th>
            <td colspan="3">{{ $issuedAt->format('Y/m/d') }}</td>
        </tr>
        <tr>
            @foreach ($evaluationTypes as $type => $label)
                <td>{!! $box($evaluationType->value === $type) !!}{{ $label }}</td>
            @endforeach
        </tr>
    </table>

    <table>
        <tr>
            <th class="section" colspan="4">C. APTITUD MÉDICA PARA EL TRABAJO</th>
        </tr>
        <tr>
            <td colspan="4">Después de la valoración médica ocupacional se certifica que la persona en mención es calificada como:</td>
        </tr>
        <tr>
            @foreach ($aptitudes as $option => $label)
                <td>{!! $box($aptitude->value === $option) !!}{{ $label }}</td>
            @endforeach
        </tr>
        <tr>
            <td colspan="4" class="tall"><span class="label">Detalle de observaciones</span><span class="text">{{ $value('aptitude_observation') }}</span></td>
        </tr>
    </table>

    <table>
        <tr>
            <th class="section">D. RECOMENDACIONES / OBSERVACIONES</th>
        </tr>
        <tr>
            <td class="text tall">{{ $value('recommendations') }}</td>
        </tr>
    </table>

    <p>
        Con este documento certifico que el trabajador se ha sometido a la evaluación médica requerida para
        (el ingreso / la ejecución / el reingreso y retiro) al puesto laboral y se le ha informado sobre los riesgos
        relacionados con el trabajo, emitiendo recomendaciones relacionadas con su estado de salud.
    </p>
    <p class="note">
        La presente certificación se expide con base en el formulario de Evaluación Ocupacional, el cual tiene carácter
        de confidencial.
    </p>

    <table>
        <tr>
            <th class="section" colspan="3">E. DATOS DEL PROFESIONAL</th>
            <th class="section">F. FIRMA DEL USUARIO</th>
        </tr>
        <tr>
            <th>NOMBRE Y APELLIDO</th>
            <th>CÓDIGO MÉDICO</th>
            <th>FIRMA Y SELLO</th>
            <td rowspan="2" style="width: 25%;"></td>
        </tr>
        <tr>
            <td class="signature">{{ $value('professional_name') }}</td>
            <td>{{ $value('professional_code') }}</td>
            <td></td>
        </tr>
    </table>
</body>

</html>
