@if ($data->isNotEmpty())
    <table>
        <thead>
            <tr>
                <th style="width: 70pt;">Mes</th>
                <th>Capacitaciones programadas para {{ $year }}</th>
                <th class="number">Convocados</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data as $training)
                <tr>
                    <td>{{ $training->month->label() }}</td>
                    <td>{{ $training->activity }}</td>
                    <td class="number">{{ $number($training->called) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@else
    <div class="fill">Completar las capacitaciones de {{ $year }}: todavía no hay ninguna programada en el sistema.</div>
@endif
