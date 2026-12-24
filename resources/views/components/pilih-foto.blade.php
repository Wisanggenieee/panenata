@props(['nama', 'geser' => 'geser', 'src' => null, 'timbangan' => false, 'label' => 'foto'])

{{-- Kotak foto dengan pemeriksaan awal dan geser potongan. Slot berisi syarat fotonya. --}}
@php
    $kunci = str_replace(['[', ']'], ['.', ''], $nama);
    $id = str_replace('.', '-', $kunci);
    $salah = $errors->first($kunci);
@endphp

<div x-data="pilihFoto({{ Js::from(['src' => $src ?? '', 'timbangan' => $timbangan]) }})" {{ $attributes->class('flex flex-wrap gap-x-7 gap-y-[18px]') }}>
    <div class="min-w-0 flex-[1_1_280px]">
        <div role="group" x-bind:tabindex="foto?.bisaGeser ? 0 : -1" x-bind:aria-label="petunjuk()" x-on:pointerdown="mulaiTarik" x-on:pointermove="tarik" x-on:pointerup="tarikan = null" x-on:pointercancel="tarikan = null" x-on:keydown="tombolPanah" x-bind:class="foto?.bisaGeser && 'cursor-grab touch-none'" class="relative grid aspect-4/3 place-items-center overflow-hidden rounded-foto bg-pucuk select-none">
            <span x-show="! foto">Belum ada foto</span>
            <img x-show="foto" x-cloak x-bind:src="foto?.src" x-bind:style="{ objectPosition: `${foto?.x ?? 50}% ${foto?.y ?? 50}%` }" alt="Pratinjau {{ $label }}" draggable="false" @class(['pointer-events-none absolute inset-0 size-full', $timbangan ? 'object-contain' : 'object-cover'])>
        </div>
        <p x-show="foto?.bisaGeser" x-cloak x-text="petunjuk()" class="mt-2 text-redup"></p>
    </div>

    <div class="flex-[1_1_240px]">
        {{ $slot }}
        <label class="relative mt-4 inline-flex min-h-12 cursor-pointer items-center rounded-full bg-krem-tua px-[22px] font-medium focus-within:outline-3 focus-within:outline-offset-2 focus-within:outline-daun-muda hover:brightness-95">
            <span x-text="foto ? 'Ganti foto' : 'Pilih foto'">Pilih foto</span>
            <input type="file" id="{{ $id }}" name="{{ $nama }}" accept="image/jpeg,image/png,image/webp" x-on:change="pilih" aria-label="Pilih {{ $label }}" @if ($salah) aria-invalid="true" @endif aria-describedby="{{ $id }}-salah" class="sr-only">
        </label>
        @unless ($timbangan)
            <input type="hidden" name="{{ $geser }}[x]" x-bind:value="foto?.x ?? 50">
            <input type="hidden" name="{{ $geser }}[y]" x-bind:value="foto?.y ?? 50">
        @endunless
        <div id="{{ $id }}-salah" role="alert">
            @if ($salah)
                <p x-show="! salah && ! baru" class="mt-3.5 rounded-isian bg-status-merah px-4 py-3 text-status-merah-teks">{{ $salah }}</p>
            @endif
            <p x-show="salah" x-cloak x-text="salah" class="mt-3.5 rounded-isian bg-status-merah px-4 py-3 text-status-merah-teks"></p>
        </div>
    </div>
</div>
