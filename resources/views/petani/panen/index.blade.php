@php
    use App\Enums\StatusPanen;
    use App\Enums\StatusPesanan;
    use App\Support\Format;

    $boleh = auth()->user()->can('create', App\Models\Panen::class);
@endphp

<x-layout.dashboard judul="Panen Saya" :keterangan="$berjalan.' berjalan, '.$selesai.' selesai'">
    <x-slot:aksi>
        @if ($boleh)
            <x-tombol :href="route('petani.panen.buka')">Buka panen baru</x-tombol>
        @endif
    </x-slot:aksi>

    @unless ($boleh)
        <x-kotak warna="hijau">
            <p>Panen baru bisa dibuka setelah admin menyetujui profilmu. <a href="{{ route('petani.profil') }}" class="underline underline-offset-4">Lihat profil</a></p>
        </x-kotak>
    @endunless

    <div class="flex flex-col gap-4">
        @forelse ($daftar as $panen)
            @php
                $pemesan = $panen->pesanan;
                $dibagi = $panen->dikunci_pada !== null;
                $jumlah = $dibagi ? $pemesan->where('status', StatusPesanan::Diambil)->sum('jatah_kg') : (float) $panen->dipesan;
                $dari = (float) ($dibagi ? $panen->hasil_kg : $panen->perkiraan_kg);
                $keterangan = match (true) {
                    $panen->siapDitimbang() => $pemesan->isEmpty() ? 'Tanggal panennya sudah tiba dan belum ada yang memesan. Ubah tanggalnya atau hapus.' : 'Timbang, lalu kirim hasilnya beserta foto timbangan.',
                    $panen->status === StatusPanen::Dibuka => $pemesan->isEmpty() ? 'Masih bisa diubah atau dihapus.' : 'Harga dan perkiraan terkunci karena sudah ada pesanan.',
                    $panen->status === StatusPanen::Ditimbang => 'Hasil timbang terkirim. Tunggu admin mencocokkan fotonya.',
                    $panen->status === StatusPanen::Dibagi => 'Minta kode ambil dari pembeli sebelum menyerahkan panen.',
                    $panen->status === StatusPanen::MenungguTransfer => 'Pengambilan selesai. Admin akan mentransfer uangnya.',
                    $panen->status === StatusPanen::Selesai => 'Uang '.Format::rupiah((int) $panen->ditransfer).' sudah ditransfer.',
                    default => 'Alasan: '.$panen->alasan_batal,
                };
            @endphp
            <x-kotak x-data="{ panel: '{{ $errors->hasBag('batal'.$panen->id) ? 'batal' : ($errors->hasBag('serah'.$panen->id) ? 'serah' : '') }}' }">
                <article class="grid grid-cols-[104px_minmax(0,1fr)] items-start gap-x-4 gap-y-3.5 laptop:grid-cols-[176px_minmax(0,1fr)_auto] laptop:gap-x-[26px]">
                    <img src="{{ $panen->urlFoto()[0] }}" alt="Foto {{ $panen->nama }}" loading="lazy" class="aspect-4/3 w-full rounded-isian bg-pucuk object-cover">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-x-3.5 gap-y-1">
                            <h2 class="text-judul-kotak">{{ $panen->nama }}</h2>
                            <x-status-panen :$panen />
                        </div>
                        <x-fakta class="mt-2.5">
                            <div><dt>Harga</dt><dd>{{ Format::rupiah($panen->harga) }}<span class="font-normal text-redup">/kg</span></dd></div>
                            <div><dt>Panen</dt><dd>{{ Format::tanggalPendek($panen->tanggal_panen) }}</dd></div>
                            <div><dt>{{ $dibagi ? 'Sudah diambil' : 'Dipesan' }}</dt><dd>{{ Str::before(Format::kg($jumlah), "\u{00A0}") }} <span class="font-normal text-redup">dari {{ Format::kg($dari) }}</span></dd></div>
                        </x-fakta>
                        <div class="mt-3 h-2 max-w-[420px] overflow-hidden rounded-full bg-alur">
                            <div @class(['h-full', 'bg-bata' => $jumlah > $dari, 'bg-daun-muda' => $jumlah <= $dari]) style="width: {{ $dari > 0 ? round(min(100, $jumlah / $dari * 100), 1) : 0 }}%"></div>
                        </div>
                        <p class="mt-3 text-redup">{{ $keterangan }}</p>
                    </div>
                    <div class="col-span-full flex flex-wrap items-center gap-x-2.5 gap-y-1 laptop:col-span-1 laptop:min-w-[170px] laptop:flex-col laptop:items-end">
                        @can('timbang', $panen)
                            <x-tombol :jenis="$panen->siapDitimbang() ? 'utama' : 'kedua'" :href="route('petani.ringkasan', ['panen' => $panen])">{{ $panen->siapDitimbang() ? 'Input timbangan' : 'Ubah timbangan' }}</x-tombol>
                        @endcan
                        @can('serahkan', $panen)
                            <x-tombol type="button" x-on:click="panel = panel === 'serah' ? '' : 'serah'" x-bind:aria-expanded="panel === 'serah'">Serahkan panen</x-tombol>
                        @endcan
                        @can('update', $panen)
                            <x-tombol jenis="kedua" :href="route('petani.panen.ubah', $panen)">Ubah</x-tombol>
                        @endcan
                        @if ($pemesan->isNotEmpty())
                            <x-tombol type="button" jenis="ringan" x-on:click="panel = panel === 'pemesan' ? '' : 'pemesan'" x-bind:aria-expanded="panel === 'pemesan'">Lihat {{ $pemesan->count() }} pemesan</x-tombol>
                        @endif
                        @can('delete', $panen)
                            <x-tombol type="button" jenis="ringan-hapus" x-on:click="panel = 'hapus'">Hapus</x-tombol>
                        @endcan
                        @can('ajukanBatal', $panen)
                            <x-tombol type="button" jenis="ringan-hapus" x-on:click="panel = 'batal'">Ajukan batal</x-tombol>
                        @endcan
                        @can('tarikBatal', $panen)
                            <form method="POST" action="{{ route('petani.panen.batal', $panen) }}">
                                @csrf
                                @method('DELETE')
                                <x-tombol jenis="ringan">Tarik pengajuan</x-tombol>
                            </form>
                        @endcan
                    </div>
                </article>

                <ul x-show="panel === 'pemesan'" x-cloak class="mt-5 rounded-foto bg-krem px-4 py-2 laptop:px-6">
                    @foreach ($pemesan as $pesanan)
                        <li class="flex justify-between gap-4 border-garis-halus py-2.5 not-first:border-t">
                            <span>{{ $pesanan->pembeli->name }}<span class="block text-label text-redup">{{ $pesanan->status->label() }}</span></span>
                            <span>{{ Format::kg($pesanan->jatah_kg ?? $pesanan->jumlah_kg) }}</span>
                        </li>
                    @endforeach
                </ul>

                @can('serahkan', $panen)
                    <form x-show="panel === 'serah'" x-cloak method="POST" action="{{ route('petani.panen.serahkan', $panen) }}" novalidate class="mt-5 rounded-foto bg-krem px-4 py-[18px] laptop:px-6">
                        @csrf
                        <x-isian nama="kode" :id="'kode-'.$panen->id" :kantong="'serah'.$panen->id" label="Kode ambil dari nota pembeli" inputmode="numeric" maxlength="4" autocomplete="off" class="max-w-[280px] [&_input]:text-angka [&_input]:tracking-[.12em]" />
                        <div class="mt-4 flex flex-wrap gap-2.5">
                            <x-tombol>Serahkan</x-tombol>
                            <x-tombol type="button" jenis="ringan" x-on:click="panel = ''">Tutup</x-tombol>
                        </div>
                    </form>
                @endcan

                @can('delete', $panen)
                    <div x-show="panel === 'hapus'" x-cloak class="mt-5 rounded-foto bg-krem px-4 py-[18px] laptop:px-6">
                        <p class="font-semibold">Hapus {{ $panen->nama }}?</p>
                        <p class="mt-1.5 mb-4">Belum ada yang memesan. Panen ini hilang dari Beranda. Dalam 30 hari masih bisa dikembalikan lewat admin.</p>
                        <form method="POST" action="{{ route('petani.panen.hapus', $panen) }}" class="flex flex-wrap gap-2.5">
                            @csrf
                            @method('DELETE')
                            <x-tombol jenis="hapus">Hapus panen</x-tombol>
                            <x-tombol type="button" jenis="ringan" x-on:click="panel = ''">Tidak jadi</x-tombol>
                        </form>
                    </div>
                @endcan

                @can('ajukanBatal', $panen)
                    <form x-show="panel === 'batal'" x-cloak method="POST" action="{{ route('petani.panen.batal', $panen) }}" novalidate class="mt-5 rounded-foto bg-krem px-4 py-[18px] laptop:px-6">
                        @csrf
                        <x-isian nama="alasan_batal" :id="'alasan-'.$panen->id" :kantong="'batal'.$panen->id" label="Alasan membatalkan" tipe="textarea" rows="2" maxlength="500" placeholder="Contoh: tanaman rusak kena banjir" />
                        <p class="mt-3 mb-4">Admin memeriksa dulu. Kalau disetujui, semua DP dikembalikan ke pembeli.</p>
                        <div class="flex flex-wrap gap-2.5">
                            <x-tombol jenis="hapus">Kirim pengajuan</x-tombol>
                            <x-tombol type="button" jenis="ringan" x-on:click="panel = ''">Tidak jadi</x-tombol>
                        </div>
                    </form>
                @endcan
            </x-kotak>
        @empty
            <x-kotak><x-kosong judul="Belum ada panen">{{ $boleh ? 'Buka panen pertamamu, pembeli bisa langsung memesan.' : 'Lengkapi profilmu dulu, lalu buka panen pertamamu.' }}</x-kosong></x-kotak>
        @endforelse
    </div>

    <x-halaman :$daftar />
</x-layout.dashboard>
