@php
    use App\Enums\JenisPembayaran;
    use App\Enums\StatusPembayaran;
    use App\Support\Format;
    use App\Support\NomorHp;

    $siap = $perluTransfer->filter->bisaDitransfer()->count();
    $ringkas = ($siap ? "$siap perlu ditransfer, " : '').($menungguBayar ? "$menungguBayar menunggu pembayaran" : 'tidak ada yang menunggu pembayaran');
@endphp

<x-layout.dashboard judul="Pembayaran" :keterangan="Str::ucfirst($ringkas)">
    <x-kotak warna="hijau">
        <h2 class="text-judul-kotak">Perlu ditransfer</h2>
        <p class="mt-1.5 text-redup">Uang ke petani muncul di sini setelah semua panen diambil, atau 2 hari setelah jadwal ambil. Tombolnya hanya mencatat, transfernya tetap kamu lakukan sendiri.</p>
        @forelse ($perluTransfer as $keluar)
            <div class="mt-3 flex flex-wrap items-center justify-between gap-x-6 gap-y-2.5 border-t border-garis-pucat pt-4">
                <div class="min-w-0 flex-[1_1_260px]">
                    <p class="text-nama">{{ Format::rupiah($keluar->jumlah) }} <span class="font-normal">ke {{ $keluar->orang()->name }}</span></p>
                    <p class="text-redup">{{ $keluar->jenis === JenisPembayaran::Penyaluran ? 'Uang panen' : 'Pengembalian DP' }} {{ $keluar->panen->nama }}{{ $keluar->rekening() ? ' ke '.$keluar->rekening() : '' }}</p>
                </div>
                @if ($keluar->bisaDitransfer())
                    <form method="POST" action="{{ route('admin.pembayaran.tandai', $keluar) }}">
                        @csrf
                        <x-tombol>Tandai sudah ditransfer</x-tombol>
                    </form>
                @else
                    <p class="text-redup">Menunggu nomor rekening. Hubungi {{ NomorHp::tulis($keluar->orang()->no_hp) }}</p>
                @endif
            </div>
        @empty
            <p class="mt-2.5">Semua sudah ditransfer.</p>
        @endforelse
    </x-kotak>

    <x-kotak class="pt-3.5!">
        <nav aria-label="Status pembayaran" class="mb-[22px] flex flex-wrap gap-x-6 border-b border-garis-halus max-laptop:gap-x-4">
            <x-tab :href="route('admin.pembayaran')" :aktif="$status === null">Semua</x-tab>
            @foreach (StatusPembayaran::cases() as $pilihan)
                <x-tab :href="route('admin.pembayaran', ['status' => $pilihan->value])" :aktif="$pilihan === $status">{{ $pilihan->label() }}</x-tab>
            @endforeach
        </nav>
        @if ($daftar->isEmpty())
            <p class="text-redup">Tidak ada pembayaran di sini.</p>
        @else
            <x-tabel>
                <x-slot:kepala><th scope="col">Tanggal</th><th scope="col" class="kiri">Nama</th><th scope="col" class="kiri">Untuk</th><th scope="col">Jumlah</th><th scope="col">Status</th></x-slot:kepala>
                @foreach ($daftar as $satu)
                    <tr>
                        <th scope="row">{{ Format::tanggalPendek($satu->dibayar_pada ?? $satu->created_at) }}</th>
                        <td data-label="Nama" class="kiri">{{ $satu->orang()->name }}</td>
                        <td data-label="Untuk" class="kiri">{{ $satu->jenis->label() }}, {{ $satu->panen->nama }}</td>
                        <td data-label="Jumlah">{{ Format::rupiah($satu->keluar() ? -$satu->jumlah : $satu->jumlah) }}</td>
                        <td data-label="Status">
                            <span class="inline-flex flex-wrap items-center justify-end gap-x-2">
                                @if ($satu->uangMasukMenunggu())
                                    <form method="POST" action="{{ route('admin.pembayaran.cek', $satu) }}">
                                        @csrf
                                        <x-tombol jenis="ringan">Cek status</x-tombol>
                                    </form>
                                @endif
                                @if ($satu->jenis === JenisPembayaran::Penyaluran && $satu->status === StatusPembayaran::Diterima)
                                    <x-status warna="hijau">Terkirim</x-status>
                                @else
                                    <x-status :status="$satu->status" />
                                @endif
                            </span>
                        </td>
                    </tr>
                @endforeach
            </x-tabel>
        @endif
        <x-halaman :$daftar />
    </x-kotak>
</x-layout.dashboard>
