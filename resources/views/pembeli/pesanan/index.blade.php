@php
    use App\Enums\StatusPesanan;
    use App\Support\Format;

    $keterangan = $daftar->isEmpty() ? null : ($perluDibayar ? "$perluDibayar pesanan perlu dibayar" : 'Semua sudah dibayar');
    $cariPanen = Route::has('panen.cari') ? route('panen.cari') : route('beranda').'#panen';
@endphp

<x-layout.dashboard judul="Pesanan Saya" :$keterangan>
    <x-slot:aksi><x-tombol jenis="kedua" :href="$cariPanen">Cari panen lain</x-tombol></x-slot:aksi>

    @if ($daftar->isEmpty())
        <x-kotak><x-kosong judul="Belum ada pesanan">Pesananmu muncul di sini setelah kamu memesan panen.</x-kosong></x-kotak>
    @else
        <div class="flex flex-wrap items-start gap-6">
            <div class="flex min-w-0 flex-[999_1_520px] flex-col gap-4">
                @foreach ($daftar as $pesanan)
                    <x-kotak x-data="{ yakin: false }" @class(['outline-3 -outline-offset-3 outline-daun-muda' => $pesanan->is($terpilih)])>
                        <div class="flex flex-wrap items-center gap-x-5 gap-y-4">
                            <img src="{{ $pesanan->panen->urlFoto()[0] }}" alt="" class="size-[84px] shrink-0 rounded-isian bg-pucuk object-cover">
                            <div class="min-w-0 flex-[1_1_170px]">
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                    <h2 class="text-judul-kotak">{{ $pesanan->panen->nama }}</h2>
                                    <x-status :status="$pesanan->status" />
                                </div>
                                <p class="text-redup">{{ $pesanan->panen->petani->name }}, panen {{ Format::tanggalPendek($pesanan->panen->tanggal_panen) }}</p>
                            </div>
                            @if ($pesanan->bisaDibayar())
                                <x-tombol :href="route('pembeli.pesanan.lihat', $pesanan).'#bayar'">{{ $pesanan->status === StatusPesanan::MenungguDp ? 'Bayar DP' : 'Lunasi' }} {{ Format::rupiah($pesanan->tagihan()) }}</x-tombol>
                            @endif
                            @can('nota', $pesanan)
                                <x-tombol jenis="kedua" :href="route('pembeli.nota.lihat', $pesanan)">Lihat nota</x-tombol>
                            @endcan
                        </div>

                        <x-fakta class="mt-[18px]">
                            <div><dt>Pesan</dt><dd>{{ Format::kg($pesanan->jumlah_kg) }}</dd></div>
                            <div><dt>Dapat</dt><dd>{{ match (true) { $pesanan->jatah_kg !== null => Format::kg($pesanan->jatah_kg), $pesanan->status === StatusPesanan::Batal, $pesanan->status === StatusPesanan::Dikembalikan => 'Batal', default => 'Belum dibagi' } }}</dd></div>
                            <div><dt>Harga</dt><dd>{{ Format::rupiah($pesanan->harga) }}<span class="font-normal text-redup">/kg</span></dd></div>
                            <div><dt>Total</dt><dd>{{ Format::rupiah($pesanan->total()) }}</dd></div>
                        </x-fakta>

                        <x-tahap :status="$pesanan->status" class="mt-[18px]" />

                        @if ($pesanan->bisaDibayar())
                            <p class="mt-3.5 font-medium text-status-merah-teks">{{ $pesanan->status === StatusPesanan::MenungguDp ? 'Bayar DP' : 'Lunasi' }} sebelum {{ Format::tanggalJam($pesanan->batas_bayar) }}</p>
                        @endif

                        @if ($pesanan->status === StatusPesanan::Hangus)
                            <p class="mt-3.5">Sisa bayar tidak dilunasi sampai batas waktunya, jadi DP hangus dan diteruskan ke petani.</p>
                        @endif

                        @if ($pesanan->status === StatusPesanan::Dikembalikan && $pesanan->panen->alasan_batal)
                            <p class="mt-3.5">Panen dibatalkan: {{ $pesanan->panen->alasan_batal }}</p>
                        @endif

                        @if ($pesanan->pengembalian->isNotEmpty())
                            @include('pembeli.pesanan.pengembalian')
                        @endif

                        @can('batal', $pesanan)
                            <x-tombol type="button" jenis="ringan" x-show="! yakin" x-on:click="yakin = true" class="mt-2 -ml-2">Batalkan pesanan</x-tombol>
                            <div x-show="yakin" x-cloak class="mt-3 rounded-foto bg-krem px-[18px] py-4">
                                <p class="mb-3">Batalkan pesanan {{ $pesanan->panen->nama }}? DP belum dibayar, jadi tidak ada uang yang hilang.</p>
                                <form method="POST" action="{{ route('pembeli.pesanan.batal', $pesanan) }}" class="flex flex-wrap gap-2.5">
                                    @csrf
                                    @method('DELETE')
                                    <x-tombol jenis="hapus">Ya, batalkan</x-tombol>
                                    <x-tombol type="button" jenis="ringan" x-on:click="yakin = false">Tidak jadi</x-tombol>
                                </form>
                            </div>
                        @endcan
                    </x-kotak>
                @endforeach
                <x-halaman :$daftar />
            </div>

            <x-kotak id="bayar" warna="hijau" class="flex-[1_1_340px] scroll-mt-24">
                @if ($terpilih?->bisaDibayar())
                    @include('pembeli.pesanan.bayar', ['pesanan' => $terpilih])
                @else
                    <h2 class="text-judul-kotak">Pilih pesanan</h2>
                    <p class="mt-2.5">{{ $perluDibayar ? 'Pilih pesanan yang mau dibayar.' : 'Tidak ada yang perlu dibayar sekarang.' }}</p>
                @endif
            </x-kotak>
        </div>
    @endif
</x-layout.dashboard>
