@php
    use App\Enums\StatusPesanan;
    use App\Support\Format;
@endphp

<x-layout.dashboard judul="Nota" :keterangan="$pesanan ? 'Tunjukkan saat mengambil panen' : null">
    @if (! $pesanan)
        <x-kotak><x-kosong judul="Belum ada nota">Nota dan kode ambil muncul di sini setelah pesananmu lunas.</x-kosong></x-kotak>
    @else
        <x-slot:aksi><x-tombol type="button" onclick="window.print()">Cetak atau simpan PDF</x-tombol></x-slot:aksi>

        <div class="flex flex-wrap items-start gap-6">
            <article class="w-full max-w-[720px] min-w-0 rounded-kotak bg-white px-5 py-7 laptop:p-11 print:max-w-none print:p-0">
                <div class="mb-[30px] flex flex-wrap items-start justify-between gap-5">
                    <div>
                        <h2 class="text-judul-popup">{{ $pesanan->panen->nama }}</h2>
                        <p class="mt-1 text-redup">Nomor {{ $pesanan->kode }}</p>
                    </div>
                    <x-status :status="$pesanan->status" />
                </div>

                <div class="mb-7 flex flex-wrap items-center gap-x-10 gap-y-7">
                    <dl class="angka flex-[1_1_300px] [&_dd]:text-right [&_dd]:font-medium [&_dt]:text-redup [&>div]:flex [&>div]:justify-between [&>div]:gap-5 [&>div]:border-t [&>div]:border-garis-halus [&>div]:py-3">
                        <div><dt>Pembeli</dt><dd>{{ $pesanan->pembeli->name }}</dd></div>
                        <div><dt>Petani</dt><dd>{{ $pesanan->panen->petani->name }}</dd></div>
                        <div><dt>Ambil di</dt><dd>{{ $pesanan->panen->lokasi_ambil }}</dd></div>
                        <div><dt>Mulai diambil</dt><dd>{{ Format::tanggal($pesanan->panen->jadwal_ambil) }}, {{ $pesanan->panen->jadwal_ambil->format('H.i') }}</dd></div>
                    </dl>
                    <div class="grow rounded-foto bg-hijau-pucat px-8 py-6 text-center">
                        @if ($pesanan->status === StatusPesanan::Lunas)
                            <p>Kode ambil</p>
                            <p class="angka mt-1 text-angka-besar tracking-[.08em]">{{ $pesanan->kode_ambil }}</p>
                        @else
                            <p>Sudah diambil</p>
                        @endif
                    </div>
                </div>

                <dl class="angka [&_dd]:text-right [&_dd]:font-medium [&_dt]:text-redup [&>div]:flex [&>div]:justify-between [&>div]:gap-5 [&>div]:border-t [&>div]:border-garis-halus [&>div]:py-3">
                    <div><dt>Pesan</dt><dd>{{ Format::kg($pesanan->jumlah_kg) }}</dd></div>
                    <div><dt>Dapat setelah dibagi</dt><dd>{{ Format::kg($pesanan->jatah_kg) }}</dd></div>
                    <div><dt>Harga</dt><dd>{{ Format::kg($pesanan->jatah_kg) }} x {{ Format::rupiah($pesanan->harga) }}</dd></div>
                    <div><dt>Total</dt><dd>{{ Format::rupiah($pesanan->total()) }}</dd></div>
                    @foreach ($masuk as $bayar)
                        <div><dt>{{ $bayar->jenis->label() }}{{ $bayar->dibayar_pada ? ', '.Format::tanggalPendek($bayar->dibayar_pada) : '' }}</dt><dd>{{ Format::rupiah($bayar->jumlah) }}</dd></div>
                    @endforeach
                    @if ($kembali)
                        <div><dt>Dikembalikan ke pembeli</dt><dd>{{ Format::rupiah(-$kembali) }}</dd></div>
                    @endif
                    <div class="items-baseline border-t-2! border-zaitun-tua! pt-5!"><dt class="font-semibold text-zaitun-tua!">Sudah dibayar</dt><dd class="text-angka">{{ Format::rupiah($masuk->sum('jumlah') - $kembali) }}</dd></div>
                </dl>
                @if ($pesanan->status === StatusPesanan::Lunas)
                    <p class="mt-6 text-redup">Simpan nota ini sampai panen diambil. Jangan bagikan kodenya sebelum panen kamu terima.</p>
                @endif
            </article>

            @if ($daftar->total() > 1)
                <x-kotak judul="Nota lain" class="flex-[1_1_260px] print:hidden">
                    <ul>
                        @foreach ($daftar as $lain)
                            <li class="border-garis-halus not-first:border-t">
                                <a href="{{ route('pembeli.nota.lihat', $lain) }}" @if ($lain->is($pesanan)) aria-current="true" @endif class="flex min-h-12 flex-wrap items-center justify-between gap-x-4 py-2.5 aria-[current]:font-semibold">
                                    <span class="underline underline-offset-4">{{ $lain->panen->nama }}, {{ Format::tanggalPendek($lain->panen->tanggal_panen) }}</span>
                                    <x-status :status="$lain->status" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <x-halaman :$daftar />
                </x-kotak>
            @endif
        </div>
    @endif
</x-layout.dashboard>
