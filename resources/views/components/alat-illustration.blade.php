@props([
    'alatId' => null,
    'kategoriId' => null,
    'kategori' => '',
    'namaAlat' => '',
    'class' => 'w-20 h-20',
    'fill' => false,
])

@php
    $resolved = \App\Services\AlatIllustrationService::resolve(
        (string) $namaAlat,
        (string) $kategori,
        $alatId !== null ? (int) $alatId : null,
        $kategoriId !== null ? (int) $kategoriId : null
    );
@endphp

@if (in_array($resolved['mode'], ['upload', 'photo'], true) && !empty($resolved['url']))
    @php
        if ($resolved['mode'] === 'photo' && $fill) {
            $fitClass = 'w-full h-full object-cover';
        } elseif ($resolved['mode'] === 'photo') {
            $fitClass = str_contains($class, 'object-') ? $class : trim($class . ' object-cover rounded-lg');
        } else {
            $fitClass = str_contains($class, 'object-') ? $class : trim($class . ' object-contain rounded-lg');
        }
    @endphp
    <img
        src="{{ $resolved['url'] }}"
        alt="{{ $namaAlat ?: ($kategori ?: 'Ilustrasi alat') }}"
        loading="lazy"
        decoding="async"
        {{ $attributes->merge(['class' => $fitClass]) }}
    >
@else
    <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        {!! \App\Services\AlatIllustrationService::svgInner($resolved['type']) !!}
    </svg>
@endif
