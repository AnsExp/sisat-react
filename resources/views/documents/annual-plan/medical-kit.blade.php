@if ($data->isNotEmpty())
    <table>
        <thead>
            <tr>
                <th>Medicamento o insumo</th>
                <th>Presentación</th>
                <th class="number">Existencias</th>
                <th class="number">Mínimo</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data as $kit)
                <tr>
                    <td>{{ $kit->medication }}</td>
                    <td>{{ $kit->presentation }}</td>
                    <td class="number">{{ $number($kit->stock) }}</td>
                    <td class="number">{{ $number($kit->min_stock) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@else
    <div class="fill">Completar el listado de medicamentos y dispositivos.</div>
@endif
