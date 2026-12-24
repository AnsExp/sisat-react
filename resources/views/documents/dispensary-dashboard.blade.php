@use('Illuminate\Support\Carbon')
@php
    /**
     * Printed version of the dispensary dashboard: the cares of a company in a
     * period, only as totals. It never names the employees, because the sheet
     * is made to be handed out.
     *
     * DomPDF has no flexbox nor SVG charts, so the bars are drawn with tables.
     *
     * @var App\Models\Company $company With its ciiu.
     * @var array{from: Carbon\CarbonInterface, to: Carbon\CarbonInterface} $period
     * @var array<string, mixed> $stats Result of App\Http\Services\DispensaryDashboardService::build().
     * @var string $issuedBy
     * @var Carbon\CarbonInterface $issuedAt
     */

    $summary = $stats['summary'];
    $total = $summary['cares'];
    $buckets = $stats['trend']['buckets'];
    $granularity = $stats['trend']['granularity'];

    $number = fn(int|float $value, int $decimals = 0): string => number_format($value, $decimals, ',', '.');
    $percent = fn(int $part, int $whole): string => $whole === 0 ? '—' : $number(($part / $whole) * 100, 1) . ' %';
    $date = fn($day): string => Carbon::parse($day)->format('d/m/Y');
    $bucketLabel = function (array $bucket) use ($granularity): string {
        $from = Carbon::parse($bucket['from'])->locale('es');

        return match ($granularity) {
            'day' => $from->format('d'),
            'month' => $from->translatedFormat('M y'),
            'quarter' => "T{$from->quarter} {$from->format('y')}",
            'year' => $from->format('Y'),
        };
    };

    $trendTitle = ['day' => 'POR DÍA', 'month' => 'POR MES', 'quarter' => 'POR TRIMESTRE', 'year' => 'POR AÑO'][$granularity];
    $highest = max(1, ...array_column($buckets, 'cares'));
    $chartHeight = 80;
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Informe del dispensario - {{ $company->name }}</title>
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
            margin: 0 0 8pt;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            margin-bottom: 9pt;
        }

        td,
        th {
            border: 0.5pt solid #555;
            padding: 2.5pt 4pt;
            vertical-align: middle;
        }

        th {
            background-color: #dbe5f1;
            font-weight: bold;
            text-align: left;
        }

        th.section {
            background-color: #1f3864;
            color: #fff;
            font-size: 8.5pt;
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
            width: 52pt;
        }

        .bar-cell {
            width: 170pt;
        }

        .bar {
            height: 8pt;
            background-color: #338ced;
        }

        .headline td {
            width: 25%;
            text-align: center;
            padding: 6pt 4pt;
        }

        .headline .figure {
            display: block;
            font-size: 17pt;
            font-weight: bold;
        }

        .chart td {
            border: none;
            text-align: center;
            padding: 0 1pt;
        }

        .chart .column {
            vertical-align: bottom;
            height: {{ $chartHeight + 14 }}pt;
            border-bottom: 0.5pt solid #555;
        }

        .chart .column div {
            font-size: 6.5pt;
        }

        .chart .label {
            font-size: 6pt;
            padding-top: 2pt;
        }

        .empty {
            text-align: center;
            color: #555;
        }

        .note {
            font-size: 7pt;
            color: #555;
            margin: 0 0 2pt;
        }
    </style>
</head>

<body>
    <footer>
        {{ $company->name }} · Informe del dispensario · {{ $date($period['from']) }} a {{ $date($period['to']) }} ·
        Página <span class="page"></span>
    </footer>

    @include('documents.partials.header', ['title' => 'INFORME DE ATENCIONES DEL DISPENSARIO', 'logoHeight' => 44])

    <table>
        <tr>
            <th class="section" colspan="4">A. DATOS GENERALES</th>
        </tr>
        <tr>
            <th>Empresa</th>
            <td>{{ $company->name }}</td>
            <th>RUC</th>
            <td>{{ $company->ruc }}</td>
        </tr>
        <tr>
            <th>Actividad (CIIU)</th>
            <td>{{ $company->ciiu ? "{$company->ciiu->code} · {$company->ciiu->description}" : '—' }}</td>
            <th>Dirección</th>
            <td>{{ $company->address ?: '—' }}</td>
        </tr>
        <tr>
            <th>Periodo</th>
            <td>{{ $date($period['from']) }} a {{ $date($period['to']) }}</td>
            <th>Generado</th>
            <td>{{ $issuedAt->format('d/m/Y H:i') }} · {{ $issuedBy }}</td>
        </tr>
    </table>

    <table class="headline whole">
        <tr>
            <th class="section" colspan="4" style="text-align: left;">B. RESUMEN</th>
        </tr>
        <tr>
            <td><span class="figure">{{ $number($total) }}</span>Atenciones</td>
            <td><span class="figure">{{ $number($summary['employees_seen']) }}</span>Empleados atendidos</td>
            <td><span class="figure">{{ $number($summary['work_accidents']) }}</span>Atenciones por accidente de trabajo</td>
            <td><span class="figure">{{ $number($summary['medical_rests']) }}</span>Reposos médicos</td>
        </tr>
    </table>

    <table class="whole">
        <tr>
            <th>Indicador</th>
            <th>Cómo se calcula</th>
            <th class="number">Valor</th>
        </tr>
        <tr>
            <td>Personal atendido</td>
            <td>Empleados atendidos ({{ $number($summary['employees_seen']) }}) ÷ empleados de la empresa
                ({{ $number($summary['employees_total']) }})</td>
            <td class="number">{{ $percent($summary['employees_seen'], $summary['employees_total']) }}</td>
        </tr>
        <tr>
            <td>Atenciones por empleado atendido</td>
            <td>Atenciones ({{ $number($total) }}) ÷ empleados atendidos ({{ $number($summary['employees_seen']) }})</td>
            <td class="number">
                {{ $summary['employees_seen'] === 0 ? '—' : $number($total / $summary['employees_seen'], 1) }}</td>
        </tr>
        <tr>
            <td>Atenciones con reposo médico</td>
            <td>Reposos médicos ({{ $number($summary['medical_rests']) }}) ÷ atenciones ({{ $number($total) }})</td>
            <td class="number">{{ $percent($summary['medical_rests'], $total) }}</td>
        </tr>
        <tr>
            <td>Atenciones referidas a otro centro</td>
            <td>Referidos ({{ $number($summary['referrals']) }}) ÷ atenciones ({{ $number($total) }})</td>
            <td class="number">{{ $percent($summary['referrals'], $total) }}</td>
        </tr>
    </table>

    <table class="whole" style="margin-bottom: 0;">
        <tr>
            <th class="section">C. EVOLUCIÓN DE LAS ATENCIONES {{ $trendTitle }}</th>
        </tr>
        <tr>
            <td style="padding: 4pt 2pt;">
                <table class="chart" style="margin: 0; table-layout: fixed;">
                    <tr>
                        @foreach ($buckets as $bucket)
                            <td class="column">
                                @if ($bucket['cares'] > 0)
                                    <div>{{ $bucket['cares'] }}</div>
                                    <div
                                        style="height: {{ round(($bucket['cares'] / $highest) * $chartHeight, 1) }}pt; width: 60%; margin: 0 auto; background-color: #338ced;">
                                    </div>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        @foreach ($buckets as $bucket)
                            <td class="label">{{ $bucketLabel($bucket) }}</td>
                        @endforeach
                    </tr>
                </table>
            </td>
        </tr>
    </table>
    <div style="height: 9pt;"></div>

    @foreach ([['D. TIPO DE ATENCIÓN', 'Tipo', $stats['types']], ['E. DISPOSICIÓN DESPUÉS DE LA ATENCIÓN', 'Disposición', $stats['dispositions']]] as [$title, $column, $rows])
        <table class="whole">
            <tr>
                <th class="section" colspan="4">{{ $title }}</th>
            </tr>
            <tr>
                <th>{{ $column }}</th>
                <th class="number">Atenciones</th>
                <th class="number">%</th>
                <th class="bar-cell"></th>
            </tr>
            @foreach ($rows as $row)
                <tr>
                    <td>{{ $row['label'] }}</td>
                    <td class="number">{{ $number($row['cares']) }}</td>
                    <td class="number">{{ $percent($row['cares'], $total) }}</td>
                    <td class="bar-cell">
                        @if ($row['cares'] > 0)
                            <div class="bar" style="width: {{ round(($row['cares'] / $total) * 100, 1) }}%;"></div>
                        @endif
                    </td>
                </tr>
            @endforeach
            <tr>
                <th>Total</th>
                <th class="number">{{ $number($total) }}</th>
                <th class="number">{{ $percent($total, $total) }}</th>
                <th class="bar-cell"></th>
            </tr>
        </table>
    @endforeach

    <table class="whole">
        <thead>
            <tr>
                <th class="section" colspan="5">F. DIAGNÓSTICOS MÁS FRECUENTES (CIE-10)</th>
            </tr>
            <tr>
                <th style="width: 40pt;">Código</th>
                <th>Diagnóstico</th>
                <th class="number">Empleados</th>
                <th class="number">Atenciones</th>
                <th class="number">%</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($stats['diagnoses'] as $diagnosis)
                <tr>
                    <td>{{ $diagnosis['code'] }}</td>
                    <td>{{ $diagnosis['description'] }}</td>
                    <td class="number">{{ $number($diagnosis['employees']) }}</td>
                    <td class="number">{{ $number($diagnosis['cares']) }}</td>
                    <td class="number">{{ $percent($diagnosis['cares'], $total) }}</td>
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="5">Sin atenciones en el periodo.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table>
        <thead>
            <tr>
                <th class="section" colspan="4">G. ATENCIONES POR ÁREA</th>
            </tr>
            <tr>
                <th>Área</th>
                <th class="number">Empleados</th>
                <th class="number">Atenciones</th>
                <th class="number">%</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($stats['workspaces'] as $workspace)
                <tr>
                    <td>{{ $workspace['name'] }}</td>
                    <td class="number">{{ $number($workspace['employees']) }}</td>
                    <td class="number">{{ $number($workspace['cares']) }}</td>
                    <td class="number">{{ $percent($workspace['cares'], $total) }}</td>
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="4">Sin atenciones en el periodo.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="whole">
        <thead>
            <tr>
                <th class="section" colspan="4">H. MEDICAMENTOS MÁS ENTREGADOS</th>
            </tr>
            <tr>
                <th>Medicamento</th>
                <th>Unidad</th>
                <th class="number">Atenciones</th>
                <th class="number">Unidades</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($stats['medications'] as $medication)
                <tr>
                    <td>{{ $medication['name'] }}</td>
                    <td>{{ $medication['unit'] }}</td>
                    <td class="number">{{ $number($medication['cares']) }}</td>
                    <td class="number">{{ $number($medication['quantity']) }}</td>
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="4">Sin medicamentos entregados en el periodo.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="note">Los diagnósticos y los medicamentos son los 10 primeros del periodo. Un empleado puede tener varias
        atenciones, y un mismo accidente de trabajo también.</p>
    <p class="note">Solo cuenta las atenciones registradas en el dispensario; no incluye los diagnósticos de las
        evaluaciones médicas ocupacionales. El informe presenta totales y no identifica a los empleados.</p>
</body>

</html>
