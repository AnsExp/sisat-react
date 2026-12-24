@if ($data)
    <table>
        <tr>
            <th>Atenciones del dispensario</th>
            <td class="number">{{ $number($data['cares']) }}</td>
            <th>Trabajadores atendidos</th>
            <td class="number">{{ $number($data['employees_seen']) }}</td>
            <th>Reposos indicados</th>
            <td class="number">{{ $number($data['medical_rests']) }}</td>
        </tr>
        <tr>
            <th>Días perdidos por causa médica</th>
            <td class="number">{{ $number($data['medical_days']) }}</td>
            <th colspan="3">Ausentismo médico (días perdidos ÷ trabajadores × días del periodo)</th>
            <td class="number">{{ $data['medical_rate'] === null ? 'Sin datos' : $number($data['medical_rate'], 2) . ' %' }}</td>
        </tr>
    </table>
    @if ($data['diagnoses'])
        <table>
            <thead>
                <tr>
                    <th style="width: 45pt;">CIE-10</th>
                    <th>Diagnósticos más frecuentes</th>
                    <th class="number">Trabajadores</th>
                    <th class="number">Atenciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($data['diagnoses'] as $diagnosis)
                    <tr>
                        <td>{{ $diagnosis['code'] }}</td>
                        <td>{{ $diagnosis['description'] }}</td>
                        <td class="number">{{ $number($diagnosis['employees']) }}</td>
                        <td class="number">{{ $number($diagnosis['cares']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@else
    <div class="fill">{{ $fill }}</div>
@endif
