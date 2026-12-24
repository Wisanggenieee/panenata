@props(['judul'])

{{-- Slot berisi langkah berikutnya, slot aksi berisi tombolnya. --}}
<div {{ $attributes->class('py-5') }}>
    <h2 class="text-judul-kotak">{{ $judul }}</h2>
    <p class="mt-2">{{ $slot }}</p>

    @isset($aksi)
        <div class="mt-4">{{ $aksi }}</div>
    @endisset
</div>
