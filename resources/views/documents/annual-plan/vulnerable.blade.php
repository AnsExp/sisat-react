@if ($data)
    <table class="whole">
        <thead>
            <tr>
                <th>Grupo prioritario o vulnerable</th>
                <th style="width: 110pt; text-align: right;">Trabajadores</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data as $group => $employees)
                <tr>
                    <td>{{ $group }}</td>
                    <td style="text-align: right;">{{ $employees === null ? 'Menos de ' . App\Http\Services\AnnualPlanService::MIN_GROUP : $number($employees) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@else
    <p class="note">No hay trabajadores registrados en grupos prioritarios.</p>
@endif
