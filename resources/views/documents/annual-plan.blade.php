@php
    /**
     * Annual Occupational Health Plan of a company (Acuerdo 00004-2026, art. 28),
     * on the format of its category. It is shared with the employer and the
     * workers: only totals, never names of employees.
     *
     * The variables are the result of App\Http\Services\AnnualPlanService::build().
     */
    use App\Enums\CompanyCategory;

    $number = fn(int|float $value, int $decimals = 0): string => number_format($value, $decimals, ',', '.');
    $percent = fn(int|float|null $value): string => $value === null ? 'Sin datos' : $number($value, 1) . ' %';
    $permanent = $monthlyHours === null;
    $large = $category === CompanyCategory::CATEGORY_V;
    $line = '______________________';
    $months = ['E', 'F', 'M', 'A', 'M', 'J', 'J', 'A', 'S', 'O', 'N', 'D'];
    $signatures = array_values(
        array_filter([
            [$large ? 'Director SISAT / Médico' : 'Médico ocupacional', 'Firma y sello ACESS', $physician?->name],
            $permanent ? [$large ? 'Enfermería y Psicología' : 'Lic. en Enfermería', 'Firma y sello ACESS', null] : null,
            ['Monitor / Técnico SST', 'Firma', $monitor?->name],
            ['Representante legal', 'Firma y sello', $company->ceo['full_name'] ?? null],
            [$permanent ? 'Comité Paritario SST' : 'Delegado / Comité SST', 'Firma', null],
        ]),
    );
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Plan Anual de Salud en el Trabajo {{ $year }} - {{ $company->name }}</title>
    <style>
        @page {
            margin: 12mm 12mm 16mm;
        }

        * {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8pt;
        }

        footer {
            position: fixed;
            bottom: -9mm;
            left: 0;
            right: 0;
            font-size: 6.5pt;
            color: #555;
        }

        footer .page:after {
            content: counter(page);
            font-size: 6.5pt;
        }

        h1 {
            font-size: 13pt;
            text-align: center;
        }

        h2 {
            background-color: #1f3864;
            color: #fff;
            font-size: 8.5pt;
            padding: 3pt 4pt;
            margin: 10pt 0 5pt;
            page-break-after: avoid;
        }

        p {
            margin: 0 0 4pt;
            text-align: justify;
        }

        p b {
            color: #1f3864;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            margin-bottom: 7pt;
        }

        td,
        th {
            border: 0.5pt solid #555;
            padding: 2.5pt 4pt;
            vertical-align: middle;
        }

        th {
            background-color: #dbe5f1;
            text-align: left;
        }

        thead {
            display: table-header-group;
        }

        tr {
            page-break-inside: avoid;
        }

        table.whole {
            page-break-inside: avoid;
        }

        .number {
            text-align: right;
            width: 60pt;
        }

        .fill {
            border: 0.7pt dashed #b45f06;
            background-color: #fff8ec;
            color: #7f4a00;
            padding: 3pt 4pt 26pt;
            margin-bottom: 7pt;
            page-break-inside: avoid;
        }

        .blank {
            background-color: #fff8ec;
        }

        .note {
            font-size: 7pt;
            color: #555;
        }

        .schedule td,
        .schedule th {
            font-size: 6.5pt;
            padding: 2pt;
        }

        .schedule .month {
            width: 11pt;
            text-align: center;
            padding: 2pt 0;
        }

        .schedule .planned {
            background-color: #9dc3e6;
        }

        .schedule .continuous {
            background-color: #e2efda;
        }

        .signatures {
            page-break-inside: avoid;
        }

        .signatures td {
            border: none;
            text-align: center;
            vertical-align: top;
            padding: 48pt 5pt 0;
        }

        .signatures div {
            border-top: 0.7pt solid #000;
            padding-top: 3pt;
        }
    </style>
</head>

<body>
    <footer>
        {{ $company->name }} · Plan Anual de Salud en el Trabajo {{ $year }} · Generado el
        {{ $issuedAt->format('d/m/Y H:i') }} · Página <span class="page"></span>
    </footer>

    @include('documents.partials.header', [
        'title' => "PLAN ANUAL DE SALUD EN EL TRABAJO {$year}",
        'logoHeight' => 44,
    ])

    <table>
        <tr>
            <th colspan="4" style="text-align: center;">SISAT · {{ $category->label() }} · Acuerdo Ministerial Nro.
                00004-2026 (Art. 28)</th>
        </tr>
        <tr>
            <th style="width: 90pt;">Razón social</th>
            <td>{{ $company->name }}</td>
            <th style="width: 80pt;">RUC</th>
            <td style="width: 140pt;">{{ $company->ruc }}</td>
        </tr>
        <tr>
            <th>Actividad económica</th>
            <td>{{ $company->ciiu->code }} · {{ str_replace('=>', ':', $company->ciiu->description) }}</td>
            <th>Nivel de riesgo / Nómina</th>
            <td>Riesgo {{ mb_strtolower($company->ciiu->level->label()) }} · {{ $number($workers) }} trabajadores</td>
        </tr>
        <tr>
            <th>{{ $large ? 'Director SISAT / Médico' : 'Médico ocupacional' }}</th>
            <td @class(['blank' => $physician === null])>{{ $physician?->name ?? $line }}
                @if ($physician?->doctor)
                    <br>Código profesional: {{ $physician->doctor->professional_code }}
                @endif
                <br>Reg. SENESCYT: ____________ Hab. ACESS: ____________
            </td>
            @if ($permanent)
                <th>{{ $large ? 'Equipo de Enfermería / Psicología' : 'Lic. en Enfermería' }}</th>
                <td class="blank">{{ $line }}
                    @if ($large && $workers >= 300)
                        <br>Incluye Psicología (300 trabajadores o más).
                    @endif
                    @if ($large && $workers >= 1000)
                        <br>El médico debe ser especialista en Medicina del Trabajo (1000 trabajadores o más).
                    @endif
                </td>
            @else
                <th>Carga horaria mensual</th>
                <td>{{ $number($workers) }} trabajadores × 40 min ÷ 60 = {{ $number($monthlyHours, 1) }} horas al mes
                    (Art. 19.1)</td>
            @endif
        </tr>
        <tr>
            <th>Periodo de vigencia</th>
            <td>Enero – Diciembre {{ $year }}
                @if ($permanent)
                    <br>Personal permanente en sitio: 8 horas diarias
                @endif
            </td>
            <th>Fecha de aprobación</th>
            <td class="blank">____ / ____ / ________<br>(último trimestre de {{ $year - 1 }}, Art. 28)</td>
        </tr>
    </table>

    <p class="note">Las cifras son del {{ $period['from']->format('d/m/Y') }} al {{ $period['to']->format('d/m/Y') }}; las
        de la nómina, del día en que se generó el documento. Los recuadros de fondo claro se completan a mano. No se
        muestran datos de salud de grupos de menos de {{ App\Http\Services\AnnualPlanService::MIN_GROUP }} trabajadores.</p>

    @foreach ($format['sections'] as $section)
        <h2>{{ $section['title'] }}</h2>
        @foreach ($section['items'] as $item)
            <p><b>{{ $item['code'] }} {{ $item['title'] }}:</b> {{ $item['text'] }}</p>
            @if ($item['block'])
                @include('documents.annual-plan.' . str_replace('_', '-', $item['block']), [
                    'data' => $blocks[$item['block']] ?? null,
                    'fill' => $item['fill'],
                ])
            @elseif ($item['fill'])
                <div class="fill">{{ $item['fill'] }}</div>
            @endif
        @endforeach
    @endforeach

    <h2 style="page-break-before: always;">Anexo. Cronograma maestro {{ $year }}</h2>
    <p class="note">P = planificado · C = continuo. Responsables: M = Médico, Enf = Enfermería, Psi = Psicología, T =
        Técnico o monitor SST, E = Empleador.</p>
    <table class="schedule">
        <thead>
            <tr>
                <th style="width: 20pt;">N°</th>
                <th>Actividad</th>
                <th style="width: 36pt;">Resp.</th>
                @foreach ($months as $month)
                    <th class="month">{{ $month }}</th>
                @endforeach
                <th style="width: 105pt;">Evidencia</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($format['schedule'] as $group)
                <tr>
                    <th colspan="16">{{ $group['title'] }}</th>
                </tr>
                @foreach ($group['rows'] as $row)
                    <tr>
                        <td>{{ $row['code'] }}</td>
                        <td>{{ $row['activity'] }}</td>
                        <td>{{ $row['responsible'] }}</td>
                        @foreach (mb_str_split($row['months']) as $mark)
                            <td @class(['month', 'planned' => $mark === 'P', 'continuous' => $mark === 'C'])>{{ $mark === '·' ? '' : $mark }}</td>
                        @endforeach
                        <td>{{ $row['evidence'] }}</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>

    <div class="signatures">
        <h2>Firmas de aprobación y socialización (Arts. 27 y 28)</h2>
        <table>
            <tr>
                @foreach ($signatures as [$role, $kind, $name])
                    <td style="width: {{ 100 / count($signatures) }}%;">
                        <div>{{ $name }}@if ($name)<br>@endif<b>{{ $role }}</b><br>{{ $kind }}</div>
                    </td>
                @endforeach
            </tr>
        </table>
    </div>
</body>

</html>
