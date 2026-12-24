@if ($data)
    <table>
        @foreach ($data as $group)
            <tr>
                <td style="width: 20pt;">{{ $loop->iteration }}</td>
                <td>{{ $group }}</td>
            </tr>
        @endforeach
    </table>
@else
    <div class="fill">{{ $fill }}</div>
@endif
