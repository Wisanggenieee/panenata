@props(['status'])

{{-- Perjalanan pesanan dari Menunggu DP sampai Diambil. --}}
@php
    $tahap = [...App\Enums\StatusPesanan::berjalan(), App\Enums\StatusPesanan::Diambil];
    $sekarang = array_search($status, $tahap, true);
@endphp

@if ($sekarang !== false)
    <ol {{ $attributes->class('grid grid-cols-5 gap-1.5') }}>
        @foreach ($tahap as $ke => $satu)
            <li @if ($ke === $sekarang) aria-current="step" @endif @class(['border-t-[5px] text-label leading-tight laptop:pt-2', 'border-daun-muda font-medium' => $ke <= $sekarang, 'border-garis-halus text-redup' => $ke > $sekarang])><span class="max-laptop:sr-only">{{ $satu->label() }}</span></li>
        @endforeach
    </ol>
@endif
