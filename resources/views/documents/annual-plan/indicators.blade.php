<table class="whole">
    <thead>
        <tr>
            <th>Indicador</th>
            <th style="width: 110pt;">Resultado {{ $year - 1 }}</th>
            <th style="width: 110pt;">Meta {{ $year }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ([
            'Cobertura de evaluaciones periódicas vigentes' => $percent($data['femo_coverage']),
            'Cumplimiento de capacitaciones (ejecutadas ÷ programadas)' => $percent($data['trainings']),
            'Ausentismo por causa médica' => $data['medical_rate'] === null ? 'Sin datos' : $number($data['medical_rate'], 2) . ' %',
            'Accidentes de trabajo' => $number($data['work_accidents']),
            'Índices de frecuencia y gravedad' => 'Requieren las horas trabajadas',
        ] as $indicator => $result)
            <tr>
                <td>{{ $indicator }}</td>
                <td>{{ $result }}</td>
                <td class="blank"></td>
            </tr>
        @endforeach
    </tbody>
</table>
