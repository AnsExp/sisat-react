<table>
    <tr>
        <th style="width: 200pt;">Trabajadores con evaluación ocupacional vigente</th>
        <td>{{ $number($data['evaluated']) }} de {{ $number($data['workers']) }} ({{ $percent($data['coverage']) }})</td>
    </tr>
    @if ($data['aptitudes'])
        <tr>
            <th>Aptitud laboral</th>
            <td>
                @foreach ($data['aptitudes'] as $label => $employees)
                    {{ $label }}: {{ $number($employees) }}{{ $loop->last ? '' : ' · ' }}
                @endforeach
            </td>
        </tr>
    @endif
</table>
<div class="fill">{{ $fill }} Resumen del médico sobre la salud física y mental, sin nombres.</div>
