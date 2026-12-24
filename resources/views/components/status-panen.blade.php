@props(['panen'])

{{-- "Siap ditimbang" tidak disimpan di database, jadi diperiksa dari tanggalnya. --}}
@if ($panen->trashed())
    <x-status warna="abu" {{ $attributes }}>Terhapus</x-status>
@elseif ($panen->siapDitimbang())
    <x-status warna="kuning" {{ $attributes }}>Siap ditimbang</x-status>
@elseif ($panen->status === App\Enums\StatusPanen::Dibuka && ! $panen->tampil)
    <x-status warna="abu" {{ $attributes }}>Disembunyikan</x-status>
@else
    <x-status :status="$panen->status" {{ $attributes }} />
@endif
