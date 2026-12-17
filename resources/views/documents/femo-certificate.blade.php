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
     * @var App\Models\Employee $employee With company.ciiu, workspace, position and ciuo.
     * @var array<string, mixed> $evaluation Validated data of App\Http\Requests\FemoRequest.
     * @var Illuminate\Support\Collection<int, App\Models\VulnerabilityGroup> $vulnerabilityGroups
     * @var list<int> $priorityCareGroupIds Groups of the employee in force on the attention day.
     * @var Carbon\CarbonInterface $issuedAt
     */


    $value = fn(string $key, mixed $default = '') => data_get($evaluation, $key) ?? $default;
    $box = fn(bool $checked): string => '<span class="box">' . ($checked ? 'X' : '&nbsp;') . '</span>';
    $checked = fn(string $key): bool => filled($value($key, null));
    $date = fn(?string $day): string => $day ? Carbon::parse($day)->format('Y/m/d') : '';

    /**
     * Rows of a repeatable table without the empty ones, padded with empty
     * rows to keep the shape of the printed form.
     */
    $rows = function (string $key, int $minimum) use ($value): array {
        $filled = collect($value($key, []))
            ->filter(fn($row) => is_array($row) && collect($row)->filter(fn($field) => filled($field))->isNotEmpty())
            ->values();

        return $filled->pad(max($minimum, $filled->count()), [])->all();
    };

    $attendedAt = Carbon::parse($value('attended_at'));
    $evaluationType = EvaluationType::from($value('evaluation_type'));
    $aptitude = WorkAptitude::from($value('aptitude'));
    $laterality = Laterality::tryFrom((string) $value('laterality'));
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
            <td>{{ $employee->ciuo ? $employee->ciuo->code . ' · ' . $employee->ciuo->title : '' }}</td>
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
            <td colspan="4">Después de la valoración médica ocupacional se certifica que la persona en mención es
                calificada como:</td>
        </tr>
        <tr>
            @foreach ($aptitudes as $option => $label)
                <td>{!! $box($aptitude->value === $option) !!}{{ $label }}</td>
            @endforeach
        </tr>
        <tr>
            <td colspan="4" class="tall"><span class="label">Detalle de observaciones</span><span
                    class="text">{{ $value('aptitude_observation') }}</span></td>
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
            <td rowspan="2" style="width: 25%; text-align: center; vertical-align: middle;">
                {{-- Stamped from the signature pad; never saved in the database. --}}
                @if (! empty($workerSignature))
                    <img src="{{ $workerSignature }}" alt="Firma del trabajador" style="width: 100%;">
                @endif
            </td>
        </tr>
        <tr>
            <td class="signature">{{ $value('professional_name') }}</td>
            <td>{{ $value('professional_code') }}</td>
            <td></td>
        </tr>
    </table>
</body>

</html>