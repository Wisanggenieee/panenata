@props(['jenis' => 'utama', 'href' => null])

{{-- Jenis: utama, kedua, ringan, hapus, ringan-hapus. Kalau diberi href, tombolnya menjadi tautan. --}}
@php
    $gaya = 'inline-flex items-center justify-center gap-2 font-medium cursor-pointer transition duration-150 active:scale-[.97] disabled:cursor-not-allowed disabled:opacity-60 '.[
        'utama' => 'min-h-12 rounded-full px-6 bg-zaitun-tua text-krem hover:bg-zaitun-tua/90',
        'kedua' => 'min-h-12 rounded-full px-6 bg-krem-tua text-zaitun-tua hover:brightness-95',
        'ringan' => 'min-h-11 px-2 text-zaitun-tua underline underline-offset-4 hover:text-daun-tua',
        'ringan-hapus' => 'min-h-11 px-2 text-bata-tua underline underline-offset-4 hover:text-bata',
        'hapus' => 'min-h-12 rounded-full px-6 bg-bata-tua text-white hover:bg-bata',
    ][$jenis];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($gaya) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit'])->class($gaya) }}>{{ $slot }}</button>
@endif
