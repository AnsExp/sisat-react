<table>
    @foreach ($data['groups'] as $label => $rows)
        <tr>
            <th style="width: 120pt;">{{ $label }}</th>
            <td>
                @foreach ($rows as $name => $employees)
                    {{ $name }}: {{ $number($employees) }} ({{ $percent(($employees / $workers) * 100) }}){{ $loop->last ? '' : ' · ' }}
                @endforeach
            </td>
        </tr>
    @endforeach
</table>
<table>
    <thead>
        <tr>
            <th>Área de trabajo</th>
            <th class="number">Trabajadores</th>
            <th style="width: 170pt;">Tipo (marcar)</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($data['workspaces'] as $name => $employees)
            <tr>
                <td>{{ $name }}</td>
                <td class="number">{{ $number($employees) }}</td>
                <td class="blank">[&nbsp;&nbsp;] Operativa &nbsp; [&nbsp;&nbsp;] Administrativa</td>
            </tr>
        @endforeach
    </tbody>
</table>
