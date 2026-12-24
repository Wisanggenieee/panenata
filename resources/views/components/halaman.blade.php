@props(['daftar'])

{{-- Tombol pindah halaman untuk daftar yang panjang. --}}
@if ($daftar->hasPages())
    <nav aria-label="Pindah halaman" {{ $attributes->class('flex flex-wrap items-center justify-between gap-3 pt-5') }}>
        @if ($daftar->onFirstPage())
            <span></span>
        @else
            <x-tombol jenis="kedua" :href="$daftar->previousPageUrl()" rel="prev">Sebelumnya</x-tombol>
        @endif
        <span class="text-redup">Halaman {{ $daftar->currentPage() }} dari {{ $daftar->lastPage() }}</span>
        @if ($daftar->hasMorePages())
            <x-tombol jenis="kedua" :href="$daftar->nextPageUrl()" rel="next">Berikutnya</x-tombol>
        @else
            <span></span>
        @endif
    </nav>
@endif
