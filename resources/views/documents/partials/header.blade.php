{{-- Header of a document: our logo, the title and the logo of the company, if any. --}}
@php
    // Not "height": the views share their variables, and the FEMO has the one of the employee.
    $logoHeight ??= 34;
    $segsaLogo = App\Support\DocumentLogos::segsa(90, $logoHeight);
    $companyLogo = App\Support\DocumentLogos::company($company ?? null, 90, $logoHeight);
@endphp
<table>
    <tr>
        <td style="width: 95pt; border: none; padding: 0; text-align: left; vertical-align: middle;">
            @if ($segsaLogo)
                <img src="{{ $segsaLogo['src'] }}" alt="{{ $segsaLogo['alt'] }}" style="width: {{ $segsaLogo['width'] }}pt; height: {{ $segsaLogo['height'] }}pt;">
            @endif
        </td>
        <td style="border: none; padding: 0; vertical-align: middle;">
            <h1 style="margin: 0;">{{ $title }}</h1>
        </td>
        <td style="width: 95pt; border: none; padding: 0; text-align: right; vertical-align: middle;">
            @if ($companyLogo)
                <img src="{{ $companyLogo['src'] }}" alt="{{ $companyLogo['alt'] }}" style="width: {{ $companyLogo['width'] }}pt; height: {{ $companyLogo['height'] }}pt;">
            @endif
        </td>
    </tr>
</table>
