@if ($data)
    <table>
        <thead>
            <tr>
                <th style="width: 180pt;">Puesto o área con riesgo importante o intolerable</th>
                <th>Factores de riesgo</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data as $place => $factors)
                <tr>
                    <td>{{ $place }}</td>
                    <td>{{ $factors }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@else
    <div class="fill">Completar los puestos expuestos a riesgos críticos, si los hay.</div>
@endif
