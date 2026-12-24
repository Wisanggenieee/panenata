@props(['panen'])

{{-- "Siap ditimbang" tidak disimpan di database, jadi diperiksa dari tanggalnya. --}}
@if ($panen->siapDitimbang())
    <x-status warna="kuning" {{ $attributes }}>Siap ditimbang</x-status>
@else
    <x-status :status="$panen->status" {{ $attributes }} />
@endif
