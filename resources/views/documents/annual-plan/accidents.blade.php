<table class="whole">
    <tr>
        @foreach ($data['types'] as $label => $cases)
            <th>{{ $label }}</th>
        @endforeach
        <th>Posibles enfermedades profesionales</th>
        <th>Días perdidos por accidentes de trabajo</th>
    </tr>
    <tr>
        @foreach ($data['types'] as $cases)
            <td style="text-align: center;">{{ $number($cases) }}</td>
        @endforeach
        <td style="text-align: center;">{{ $number($data['diseases']) }}</td>
        <td style="text-align: center;">{{ $number($data['lost_days']) }}</td>
    </tr>
</table>
