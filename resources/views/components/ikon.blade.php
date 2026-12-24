@props(['nama', 'ukuran' => 20])

@php
    $garis = [
        'rumah' => 'M3 9.5L10 3.5l7 6V17H3zM8 17v-5h4v5',
        'orang' => 'M10 10a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM3.5 17.5c0-3.5 3-5.5 6.5-5.5s6.5 2 6.5 5.5',
        'orang-banyak' => 'M7.5 9.5a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM2 17c0-3 2.5-5 5.5-5s5.5 2 5.5 5M13 4a3 3 0 0 1 0 5.5M15 12.3c1.8.7 3 2.4 3 4.7',
        'daun' => 'M4 16C4 8 9 4 17 3.5 17 11.5 13 16 6 15M4 17c1.5-4 4-7 8-9',
        'kartu' => 'M2.5 5h15v10.5h-15zM2.5 8.5h15M5.5 12.5h3',
        'grafik' => 'M3 17V11h4v6M8 17V6h4v11M13 17V3h4v14',
        'berkas' => 'M5 2.5h7l3.5 3.5v11.5H5zM8 10h5M8 13.5h5',
        'tas' => 'M4 7h12l1 10H3zM7 7a3 3 0 0 1 6 0',
        'panah' => 'M4 10h12M11 5l5 5-5 5',
        'kiri' => 'M12.5 4.5L7 10l5.5 5.5',
        'kanan' => 'M7.5 4.5L13 10l-5.5 5.5',
        'centang' => 'M4.5 10.5l3.5 3.5 7.5-8',
        'tutup' => 'M4 4l12 12M16 4L4 16',
        'menu' => 'M2 4.5h16M2 10h16M2 15.5h16',
    ][$nama];
@endphp

<svg {{ $attributes->class('shrink-0') }} width="{{ $ukuran }}" height="{{ $ukuran }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $garis }}" /></svg>
