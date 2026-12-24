@if ($data)
    <p class="note">Matriz de riesgos versión {{ $data['version'] }}, evaluada el {{ $data['evaluated_on']->format('d/m/Y') }}:
        {{ $number($data['total']) }} peligros.</p>
    <table>
        <thead>
            <tr>
                <th style="width: 70pt;">Tipo de peligro</th>
                <th class="number">Peligros</th>
                <th style="width: 75pt;">Riesgo más alto</th>
                <th>Principales factores</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data['types'] as $type)
                <tr>
                    <td>{{ $type['label'] }}</td>
                    <td class="number">{{ $number($type['hazards']) }}</td>
                    <td>{{ $type['highest'] }}</td>
                    <td>{{ $type['factors'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <table>
        <thead>
            <tr>
                <th>Riesgos más altos: puesto o área</th>
                <th style="width: 60pt;">Tipo</th>
                <th>Factor de riesgo</th>
                <th style="width: 60pt;">Nivel</th>
                <th class="number">Expuestos</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data['highest'] as $hazard)
                <tr>
                    <td>{{ $hazard['place'] }}</td>
                    <td>{{ $hazard['type'] }}</td>
                    <td>{{ $hazard['factor'] }}</td>
                    <td>{{ $hazard['level'] }}</td>
                    <td class="number">{{ $number($hazard['exposed']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@else
    <div class="fill">{{ $fill }}</div>
@endif
