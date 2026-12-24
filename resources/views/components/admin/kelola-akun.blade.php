@props(['akun', 'keterangan'])

{{-- Tombol nonaktifkan, aktifkan, hapus, dan kembalikan. Dipakai di halaman Petani dan Pembeli. --}}
@php
    $rute = 'admin.'.$akun->peran->value;
    $bisaDihapus = ! $akun->punyaTransaksi();
@endphp

@if ($akun->trashed())
    <form method="POST" action="{{ route("$rute.kembalikan", $akun->id) }}">
        @csrf
        <x-tombol>Kembalikan akun</x-tombol>
    </form>
    <p class="mt-4 text-redup">Hilang permanen dalam {{ $akun->sisaHari() }} hari.</p>
@else
    <div class="flex flex-wrap gap-x-2.5 gap-y-2">
        @if ($akun->aktif())
            <x-tombol type="button" jenis="kedua" data-buka-popup="popup-nonaktif">Nonaktifkan</x-tombol>
        @else
            <form method="POST" action="{{ route("$rute.aktifkan", $akun) }}">
                @csrf
                <x-tombol>Aktifkan lagi</x-tombol>
            </form>
        @endif
        @if ($bisaDihapus)
            <x-tombol type="button" jenis="ringan-hapus" data-buka-popup="popup-hapus">Hapus akun</x-tombol>
        @endif
    </div>
    <p class="mt-4 text-redup">{{ $bisaDihapus ? 'Belum punya transaksi, jadi boleh dihapus.' : 'Punya transaksi, jadi akunnya tidak bisa dihapus.' }}</p>

    <x-popup id="popup-nonaktif" judul="Nonaktifkan {{ $akun->name }}?">
        <p>{{ $keterangan }}</p>
        <form method="POST" action="{{ route("$rute.nonaktifkan", $akun) }}" class="mt-6 flex flex-wrap gap-3">
            @csrf
            <x-tombol jenis="hapus">Nonaktifkan sekarang</x-tombol>
            <x-tombol type="button" jenis="kedua" data-tutup-popup>Tidak jadi</x-tombol>
        </form>
    </x-popup>

    @if ($bisaDihapus)
        <x-popup id="popup-hapus" judul="Hapus akun {{ $akun->name }}?">
            <p>Masih bisa dikembalikan dalam {{ $akun::hariSimpan() }} hari.</p>
            <form method="POST" action="{{ route("$rute.hapus", $akun) }}" class="mt-6 flex flex-wrap gap-3">
                @csrf
                @method('DELETE')
                <x-tombol jenis="hapus">Hapus akun</x-tombol>
                <x-tombol type="button" jenis="kedua" data-tutup-popup>Tidak jadi</x-tombol>
            </form>
        </x-popup>
    @endif
@endif
