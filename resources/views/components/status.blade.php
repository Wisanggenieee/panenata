@props(['status' => null, 'warna' => null])

{{-- Kirim enum status, atau tulis warna dan isinya sendiri. --}}
@php
    $gaya = [
        'hijau' => 'bg-status-hijau text-status-hijau-teks',
        'kuning' => 'bg-status-kuning text-status-kuning-teks',
        'merah' => 'bg-status-merah text-status-merah-teks',
        'abu' => 'bg-status-abu text-status-abu-teks',
    ][$warna ?? $status->warna()];
@endphp

<span {{ $attributes->class("inline-block rounded-full px-[11px] py-[3px] text-label font-medium whitespace-nowrap $gaya") }}>{{ $status ? $status->label() : $slot }}</span>
