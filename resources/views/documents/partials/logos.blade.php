{{-- Our logo and the one of the company, if any, side by side in a cell. --}}
@php
    $documentLogos = array_filter([
        App\Support\DocumentLogos::segsa(56, 42),
        App\Support\DocumentLogos::company($company ?? null, 56, 42),
    ]);
@endphp
<div style="text-align: center; padding: 3pt 0;">
    @foreach ($documentLogos as $documentLogo)
        <img src="{{ $documentLogo['src'] }}" alt="{{ $documentLogo['alt'] }}" style="width: {{ $documentLogo['width'] }}pt; height: {{ $documentLogo['height'] }}pt; margin: 0 2pt; vertical-align: middle;">
    @endforeach
</div>
