@props(['nama', 'label', 'tipe' => 'text', 'nilai' => null, 'keterangan' => null, 'salah' => null, 'kantong' => 'default'])

{{-- Tipe "select" memakai <option> dari slot. Tipe lain mengikuti tipe input HTML, ditambah "textarea".
     Kantong diisi kalau satu halaman punya beberapa form, supaya pesan salahnya tidak tertukar. --}}
@php
    $id = $attributes->get('id', $nama);
    $salah ??= $errors->getBag($kantong)->first($nama) ?: null;
    // Password tidak pernah dimunculkan lagi setelah form gagal.
    $isi = $tipe === 'password' ? null : old($nama, $nilai);

    $atribut = $attributes->except('class')->merge([
        'id' => $id,
        'name' => $nama,
        'aria-invalid' => $salah ? 'true' : null,
        'aria-describedby' => trim(($keterangan ? "$id-keterangan " : '').($salah ? "$id-salah" : '')) ?: null,
    ])->class(['mt-1.5 block w-full min-h-12 rounded-isian border bg-white px-3.5 py-2.5 text-isi text-zaitun-tua', 'border-garis' => ! $salah, 'border-bata' => $salah]);
@endphp

<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="font-medium">{{ $label }}</label>

    @if ($tipe === 'select')
        <select {{ $atribut }}>{{ $slot }}</select>
    @elseif ($tipe === 'textarea')
        <textarea {{ $atribut->merge(['rows' => 4]) }}>{{ $isi }}</textarea>
    @elseif ($tipe === 'password')
        <div x-data="{ lihat: false }" class="relative">
            <input type="password" x-bind:type="lihat ? 'text' : 'password'" {{ $atribut->class('pr-24') }}>
            <button type="button" x-on:click="lihat = ! lihat" x-text="lihat ? 'Tutup' : 'Lihat'" x-bind:aria-label="lihat ? 'Tutup password' : 'Lihat password'" class="absolute inset-y-0 right-1 min-w-12 cursor-pointer px-3 text-daun-tua">Lihat</button>
        </div>
    @else
        <input type="{{ $tipe }}" value="{{ $isi }}" {{ $atribut }}>
    @endif

    @if ($keterangan)
        <p id="{{ $id }}-keterangan" class="mt-1.5 text-redup">{{ $keterangan }}</p>
    @endif

    @if ($salah)
        <p id="{{ $id }}-salah" class="mt-1.5 text-bata-tua">{{ $salah }}</p>
    @endif
</div>
