@php
    use App\Enums\KelompokPanen;
    use App\Enums\StatusPanen;
    use App\Support\Format;
@endphp

<x-layout.dashboard judul="Panen" :keterangan="$jumlah['berjalan'].' berjalan, '.($mintaBatal ? $mintaBatal.' minta batal' : 'tidak ada yang minta batal')">
    <div class="flex flex-wrap items-start gap-6">
        <x-kotak class="flex-[1_1_480px] px-3.5! max-laptop:basis-full">
            <nav aria-label="Kelompok panen" class="flex flex-wrap gap-x-6 border-b border-garis-halus px-4 max-laptop:gap-x-4 max-laptop:px-0.5">
                @foreach (KelompokPanen::cases() as $k)
                    <x-tab :href="route('admin.panen', ['kelompok' => $k->value])" :aktif="$k === $kelompok">{{ $k->label() }} ({{ $jumlah[$k->value] }})</x-tab>
                @endforeach
            </nav>

            @forelse ($daftar as $panen)
                @php($terpilih = $panen->is($dipilih))
                <a href="{{ route('admin.panen', array_filter(['kelompok' => $kelompok->value, 'page' => $daftar->currentPage() > 1 ? $daftar->currentPage() : null, 'pilih' => $panen->id])) }}#rincian" @if ($terpilih) aria-current="true" @endif @class(['flex items-center gap-x-[18px] px-4 py-[15px]', 'rounded-isian bg-hijau-pucat' => $terpilih, 'border-b border-garis-halus hover:bg-krem/50' => ! $terpilih])>
                    <img src="{{ $panen->urlFoto()[0] }}" alt="" loading="lazy" class="aspect-4/3 w-[84px] shrink-0 rounded-isian bg-pucuk object-cover">
                    <span class="flex min-w-0 grow flex-wrap items-center justify-between gap-x-4 gap-y-1">
                        <span class="min-w-0">
                            <span class="block text-nama">{{ $panen->nama }}</span>
                            <span class="block text-redup">{{ $panen->petani->name }}, {{ Format::tanggalPendek($panen->tanggal_panen) }}</span>
                        </span>
                        <span class="laptop:text-right">
                            <x-status-panen :$panen />
                            <span class="block text-redup">{{ $panen->dipesan ? 'dipesan '.Format::kg($panen->dipesan) : 'belum dipesan' }}</span>
                        </span>
                    </span>
                </a>
            @empty
                <p class="px-4 py-7 text-redup">Tidak ada panen di sini.</p>
            @endforelse

            <x-halaman :$daftar class="px-4" />
        </x-kotak>

        <section id="rincian" class="min-w-0 flex-[1_1_400px] scroll-mt-4 overflow-hidden rounded-kotak bg-white max-laptop:basis-full">
            @if ($dipilih)
                <img src="{{ $dipilih->urlFoto()[0] }}" alt="Foto {{ $dipilih->nama }}" class="aspect-4/3 w-full bg-pucuk object-cover">
                <div class="px-5 pt-6 pb-[30px] laptop:px-[30px]">
                    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                        <h2 class="text-judul-popup">{{ $dipilih->nama }}</h2>
                        <x-status-panen :panen="$dipilih" />
                    </div>

                    <x-rincian class="mt-[18px] mb-6">
                        <dt>Petani</dt><dd>{{ $dipilih->petani->name }}</dd>
                        <dt>Harga</dt><dd>{{ Format::rupiah($dipilih->harga) }} per kg<span class="block font-normal text-redup">Hanya petani yang bisa mengubah</span></dd>
                        <dt>Panen</dt><dd>{{ Format::tanggal($dipilih->tanggal_panen) }}</dd>
                        <dt>Dipesan</dt><dd>{{ Format::kg($dipilih->dipesan ?? 0) }} dari perkiraan {{ Format::kg($dipilih->perkiraan_kg) }}</dd>
                        <dt>Uang masuk</dt><dd>{{ Format::rupiah((int) $dipilih->uang_masuk) }}</dd>
                    </x-rincian>

                    @if ($dipilih->trashed())
                        <form method="POST" action="{{ route('admin.panen.kembalikan', $dipilih->id) }}">
                            @csrf
                            <x-tombol>Kembalikan panen</x-tombol>
                        </form>
                        <p class="mt-4 text-redup">Hilang permanen dalam {{ $dipilih->sisaHari() }} hari.</p>
                    @elseif ($dipilih->status === StatusPanen::Dibuka)
                        <div class="flex flex-wrap gap-x-2.5 gap-y-2">
                            <form method="POST" action="{{ route('admin.panen.tampilkan', $dipilih) }}">
                                @csrf
                                <input type="hidden" name="tampil" value="{{ $dipilih->tampil ? 0 : 1 }}">
                                <x-tombol jenis="kedua">{{ $dipilih->tampil ? 'Sembunyikan' : 'Tampilkan' }}</x-tombol>
                            </form>
                            @if ($dipilih->bisaDihapus())
                                <x-tombol type="button" jenis="ringan-hapus" data-buka-popup="popup-hapus">Hapus</x-tombol>
                            @endif
                        </div>
                        @if ($dipilih->bisaDihapus())
                            <x-popup id="popup-hapus" judul="Hapus {{ $dipilih->nama }}?">
                                <p>Belum ada pesanan, dan masih bisa dikembalikan dalam {{ $dipilih::hariSimpan() }} hari.</p>
                                <form method="POST" action="{{ route('admin.panen.hapus', $dipilih) }}" class="mt-6 flex flex-wrap gap-3">
                                    @csrf
                                    @method('DELETE')
                                    <x-tombol jenis="hapus">Hapus panen</x-tombol>
                                    <x-tombol type="button" jenis="kedua" data-tutup-popup>Tidak jadi</x-tombol>
                                </form>
                            </x-popup>
                        @else
                            <p class="mt-4 text-redup">Sudah ada pesanan, jadi tidak bisa dihapus. Pembatalan diajukan oleh petaninya.</p>
                        @endif
                    @elseif ($dipilih->status === StatusPanen::MintaBatal)
                        <div class="mb-[18px] rounded-isian bg-status-kuning px-[18px] py-3.5">
                            <p class="font-semibold">{{ $dipilih->petani->name }} minta panen ini dibatalkan</p>
                            <p class="mt-1">Alasan: {{ $dipilih->alasan_batal }}</p>
                        </div>
                        <div x-data="{ setuju: {{ $errors->has('alasan_batal') ? 'true' : 'false' }} }">
                            <div x-show="! setuju" class="flex flex-wrap gap-2.5">
                                <x-tombol type="button" x-on:click="setuju = true">Setujui pembatalan</x-tombol>
                                <form method="POST" action="{{ route('admin.panen.tolak-batal', $dipilih) }}">
                                    @csrf
                                    <x-tombol jenis="kedua">Tolak</x-tombol>
                                </form>
                            </div>
                            <form x-show="setuju" x-cloak method="POST" action="{{ route('admin.panen.setujui-batal', $dipilih) }}" novalidate>
                                @csrf
                                <x-isian nama="alasan_batal" label="Alasan, dibaca pembeli dan petani" tipe="textarea" rows="2" maxlength="500" :nilai="$dipilih->alasan_batal" />
                                <p class="mt-3 mb-4">DP {{ $dipilih->pemesan_dp }} pesanan, {{ Format::rupiah((int) $dipilih->uang_masuk) }}, dikembalikan ke pembeli. Pembatalan tidak bisa diurungkan.</p>
                                <div class="flex flex-wrap gap-2.5">
                                    <x-tombol jenis="hapus">Batalkan dan kembalikan DP</x-tombol>
                                    <x-tombol type="button" jenis="ringan" x-on:click="setuju = false">Tidak jadi</x-tombol>
                                </div>
                            </form>
                        </div>
                    @elseif ($dipilih->status === StatusPanen::Ditimbang)
                        <x-tombol :href="route('admin.kuota.lihat', $dipilih)">Bagi kuota</x-tombol>
                        <p class="mt-4 text-redup">Sudah ditimbang. Pesanan ditutup dan panen tidak tampil lagi di Beranda.</p>
                    @elseif ($dipilih->status === StatusPanen::Dibatalkan)
                        <p class="text-redup">Alasan: {{ $dipilih->alasan_batal }}</p>
                    @elseif ($dipilih->status === StatusPanen::Selesai)
                        <p class="text-redup">Tersimpan untuk laporan, jadi tidak bisa dihapus.</p>
                    @elseif ($dipilih->dikunci_pada)
                        <x-tombol jenis="kedua" :href="route('admin.kuota.lihat', $dipilih)">Lihat pembagian</x-tombol>
                    @endif
                </div>
            @else
                <div class="px-5 py-[22px] laptop:px-[30px]"><x-kosong judul="Pilih panen">Rincian dan tombolnya muncul di sini.</x-kosong></div>
            @endif
        </section>
    </div>
</x-layout.dashboard>
