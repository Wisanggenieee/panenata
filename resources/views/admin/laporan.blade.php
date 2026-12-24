@php
    use App\Support\Format;

    $rentang = match (true) {
        $dari && $sampai => Format::tanggal($dari).' sampai '.Format::tanggal($sampai),
        (bool) $dari => 'Sejak '.Format::tanggal($dari),
        (bool) $sampai => 'Sampai '.Format::tanggal($sampai),
        default => 'Semua tanggal',
    };
    // Kalau dihitung dari tengah jalan, selisihnya bukan uang yang sedang dipegang admin.
    $labelSisa = $dari ? 'Selisih di tanggal ini' : 'Masih ditahan';
@endphp

<x-layout.dashboard judul="Laporan transaksi" :keterangan="$rentang.($panen ? ', '.$panen : '')">
    <x-slot:aksi>
        <x-tombol type="button" onclick="print()" class="print:hidden">Unduh PDF</x-tombol>
    </x-slot:aksi>

    {{-- Judul di layar ikut tersembunyi saat dicetak, jadi ditulis lagi untuk PDF. --}}
    <div class="hidden print:block">
        <h1 class="text-judul-popup">Laporan transaksi Panenata</h1>
        <p>{{ $rentang }}{{ $panen ? ", $panen" : '' }}</p>
    </div>

    <form method="GET" action="{{ route('admin.laporan') }}" class="flex flex-wrap items-start gap-4 print:hidden" novalidate>
        <x-isian nama="dari" label="Dari" tipe="date" :nilai="$dari?->toDateString()" class="flex-[0_1_190px] max-laptop:flex-[1_1_140px]" />
        <x-isian nama="sampai" label="Sampai" tipe="date" :nilai="$sampai?->toDateString()" class="flex-[0_1_190px] max-laptop:flex-[1_1_140px]" />
        <x-isian nama="panen" label="Hasil panen" tipe="select" class="flex-[0_1_230px] max-laptop:basis-full">
            <option value="">Semua</option>
            @foreach ($namaPanen as $nama)
                <option @selected($nama === $panen)>{{ $nama }}</option>
            @endforeach
        </x-isian>
        <div class="flex flex-wrap items-center gap-3 laptop:mt-[30px]">
            <x-tombol jenis="kedua">Tampilkan</x-tombol>
            @if ($dari || $sampai || $panen)
                <x-tombol jenis="ringan" :href="route('admin.laporan')">Hapus saringan</x-tombol>
            @endif
        </div>
    </form>

    <section aria-label="Ringkasan" class="grid gap-x-8 gap-y-5 sm:grid-cols-2 laptop:grid-cols-4 print:grid-cols-4 print:gap-x-4">
        @foreach (['Uang masuk' => 'masuk', 'Diteruskan ke petani' => 'diteruskan', 'DP dikembalikan' => 'dikembalikan', $labelSisa => 'ditahan'] as $label => $kunci)
            <p class="text-redup">{{ $label }}<strong class="angka mt-1 block text-judul-popup text-zaitun-tua print:text-isi-besar">{{ Format::rupiah($total[$kunci]) }}</strong></p>
        @endforeach
    </section>

    <x-kotak>
        @if ($transaksi->isEmpty())
            <p class="text-redup">Tidak ada transaksi di rentang ini. Coba ubah tanggalnya.</p>
        @else
            <x-tabel>
                <x-slot:kepala><th scope="col">Tanggal</th><th scope="col" class="kiri">Nama</th><th scope="col" class="kiri">Hasil panen</th><th scope="col" class="kiri">Jenis</th><th scope="col">Kuota</th><th scope="col">Jumlah</th></x-slot:kepala>
                @foreach ($transaksi as $satu)
                    <tr>
                        <th scope="row">{{ Format::tanggalPendek($satu->dibayar_pada) }}</th>
                        <td data-label="Nama" class="kiri">{{ $satu->orang()->name }}</td>
                        <td data-label="Hasil panen" class="kiri">{{ $satu->panen->nama }}</td>
                        <td data-label="Jenis" class="kiri">{{ $satu->jenis->label() }}</td>
                        <td data-label="Kuota">{{ $satu->pesanan?->jatah_kg !== null ? Format::kg($satu->pesanan->jatah_kg) : '-' }}</td>
                        <td data-label="Jumlah" @class(['text-bata-tua' => $satu->keluar()])>{{ Format::rupiah($satu->keluar() ? -$satu->jumlah : $satu->jumlah) }}</td>
                    </tr>
                @endforeach
                <x-slot:kaki>
                    <tr><th scope="row" colspan="5">Jumlah, {{ $transaksi->count() }} transaksi</th><td>{{ Format::rupiah($total['ditahan']) }}</td></tr>
                </x-slot:kaki>
            </x-tabel>
        @endif
    </x-kotak>
</x-layout.dashboard>
