@php
    use App\Support\Format;

    $foto = $panen->urlFoto();
    $profil = $panen->petani->profilPetani;
@endphp

<x-layout.publik :judul="$panen->nama">
    <div class="flex flex-wrap items-start gap-x-16 gap-y-7 laptop:gap-y-12">
        <article class="min-w-0 flex-[1_1_100%] laptop:flex-[1_1_480px]">
            <a href="{{ Route::has('panen.cari') ? route('panen.cari') : route('beranda').'#panen' }}" class="inline-flex min-h-12 items-center underline underline-offset-4">Semua panen</a>

            <div x-data="{ pilihan: 0 }">
                <div class="aspect-4/3 overflow-hidden rounded-kotak bg-pucuk">
                    @foreach ($foto as $alamat)
                        <img src="{{ $alamat }}" alt="{{ $panen->nama }}, foto {{ $loop->iteration }}" x-show="pilihan === {{ $loop->index }}" @if (! $loop->first) x-cloak loading="lazy" @endif class="size-full object-cover">
                    @endforeach
                </div>
                @if (count($foto) > 1)
                    <div class="mt-2.5 flex gap-2.5">
                        @foreach ($foto as $alamat)
                            <button type="button" x-on:click="pilihan = {{ $loop->index }}" x-bind:aria-pressed="pilihan === {{ $loop->index }}" x-bind:class="pilihan === {{ $loop->index }} && 'ring-3 ring-zaitun-tua'" aria-label="Lihat foto {{ $loop->iteration }}" class="aspect-4/3 w-[104px] min-w-0 cursor-pointer overflow-hidden rounded-lg bg-pucuk">
                                <img src="{{ $alamat }}" alt="" class="size-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <h1 class="mt-7 text-judul">{{ $panen->nama }}</h1>
            <p class="mt-1 text-redup">{{ $panen->petani->name }}{{ $profil ? ', '.$profil->desa : '' }}</p>
            <p class="angka mt-3.5 text-angka-besar"><span class="mr-1.5 align-[.34em] text-[20px] font-medium tracking-normal text-redup">Rp</span>{{ Str::after(Format::rupiah($panen->harga), 'Rp') }}<span class="ml-1 text-[20px] font-medium tracking-normal text-redup">/kg</span></p>

            <dl class="mt-7 grid grid-cols-2 gap-x-6 gap-y-[18px] laptop:grid-cols-3 [&_dd]:font-semibold [&_dt]:text-label [&_dt]:text-redup [&>div]:border-t [&>div]:border-garis-halus [&>div]:pt-3">
                <div><dt>Panen</dt><dd>{{ Format::tanggal($panen->tanggal_panen) }}</dd></div>
                <div><dt>Perkiraan hasil</dt><dd>{{ Format::kg($panen->perkiraan_kg) }}</dd></div>
                <div><dt>Sudah dipesan</dt><dd>{{ Format::kg($panen->dipesan ?? 0) }}</dd></div>
                <div><dt>Pembeli</dt><dd>{{ $jumlahPembeli }} orang</dd></div>
                <div><dt>Maksimal pesan</dt><dd>{{ Format::kg($panen->batas_per_orang) }} per orang</dd></div>
                <div><dt>Jadwal ambil</dt><dd>{{ Format::tanggalJam($panen->jadwal_ambil) }}</dd></div>
                <div class="col-span-full"><dt>Tempat ambil</dt><dd>{{ $panen->lokasi_ambil }}</dd></div>
            </dl>

            <h2 class="mt-10 mb-3 text-judul-kotak">Aturan pesanan</h2>
            <ul class="flex list-disc flex-col gap-2 pl-5">
                <li>Kalau panen kurang, pesanan kecil dipenuhi dulu, lalu sisanya dibagi rata ke pesanan yang lebih besar.</li>
                <li>DP 30% dibayar paling lambat 24 jam, lewat itu pesanan batal.</li>
                <li>Sisanya dilunasi paling lambat 2 hari setelah kuota dibagi. Kalau tidak, DP hangus dan jatahnya kembali ke petani.</li>
                <li>Gagal panen atau DP lebih besar dari tagihan, uangmu dikembalikan.</li>
                <li>Ambil panen paling lambat 2 hari setelah jadwal ambil, lewat itu pesanan dianggap selesai.</li>
            </ul>
        </article>

        <section class="min-w-0 flex-[1_1_100%] rounded-kotak bg-white px-5 py-6 laptop:mt-12 laptop:flex-[1_1_380px] laptop:px-[34px] laptop:py-8">
            @if (! $dibuka || ! $bolehPesan || $sisaBatas < 1)
                <h2 class="text-judul-popup">{{ $dibuka ? 'Tidak bisa memesan' : 'Pesanan sudah ditutup' }}</h2>
                <p class="mt-2.5">
                    @if (! $dibuka)
                        Panen ini sudah tidak menerima pesanan. Lihat panen lain yang masih dibuka.
                    @elseif (! $bolehPesan)
                        Hanya akun pembeli yang bisa memesan panen.
                    @else
                        Kamu sudah memesan sampai batas {{ Format::kg($panen->batas_per_orang) }} per orang.
                    @endif
                </p>
                <div class="mt-5">
                    @if ($dibuka && $bolehPesan)
                        <x-tombol :href="route('pembeli.pesanan')">Lihat pesananku</x-tombol>
                    @else
                        <x-tombol :href="route('beranda').'#panen'">Lihat panen lain</x-tombol>
                    @endif
                </div>
            @else
                <h2 class="mb-5 text-judul-popup">Pesan sekarang</h2>
                <form method="POST" action="{{ route('panen.pesan', $panen) }}" novalidate x-data="formPesan({{ Js::from(['alamat' => route('panen.hitung', $panen), 'maksimal' => $sisaBatas, 'jumlah' => $jumlah, 'rincian' => $rincian]) }})">
                    @csrf
                    <label for="jumlah_kg" class="font-medium">Jumlah (kg)</label>
                    <div class="mt-1.5 flex gap-2">
                        <button type="button" x-on:click="ubah(-5)" aria-label="Kurangi 5 kg" class="h-16 w-[60px] shrink-0 cursor-pointer rounded-isian border border-daun-muda text-angka">&minus;</button>
                        <input id="jumlah_kg" name="jumlah_kg" type="number" inputmode="decimal" min="1" max="{{ $sisaBatas }}" step="0.1" value="{{ $jumlah }}" x-model="jumlah" aria-describedby="perkiraan-jatah" @error('jumlah_kg') aria-invalid="true" @enderror class="angka h-16 w-0 min-w-0 flex-1 rounded-isian border border-garis text-center text-angka">
                        <button type="button" x-on:click="ubah(5)" aria-label="Tambah 5 kg" class="h-16 w-[60px] shrink-0 cursor-pointer rounded-isian border border-daun-muda text-angka">+</button>
                    </div>
                    @error('jumlah_kg')
                        <p role="alert" class="mt-1.5 text-bata-tua">{{ $message }}</p>
                    @enderror

                    <div id="perkiraan-jatah" role="status" x-bind:class="rincian.penuh ? 'bg-hijau-pucat' : 'bg-status-kuning'" @class(['mt-4 mb-5 rounded-foto px-[18px] py-3.5', 'bg-hijau-pucat' => $rincian['penuh'], 'bg-status-kuning' => ! $rincian['penuh']])>
                        <p x-text="gagal ? 'Hitungan belum bisa dimuat' : rincian.judul" class="font-semibold">{{ $rincian['judul'] }}</p>
                        <p x-text="gagal ? 'Periksa internetmu, lalu ubah jumlahnya lagi.' : rincian.isi" class="mt-0.5">{{ $rincian['isi'] }}</p>
                    </div>

                    @auth
                        <x-isian nama="no_hp" label="Nomor HP" tipe="tel" :nilai="auth()->user()->no_hp" placeholder="08" autocomplete="tel" keterangan="Untuk mengabari waktu ambil. Satu nomor hanya untuk satu pembeli." />
                    @endauth

                    <dl class="angka my-[22px] grid grid-cols-[1fr_auto] items-center gap-y-2.5 border-t border-garis-halus pt-[18px] [&_dd]:text-right">
                        <dt class="text-redup">Total <span x-text="rincian.jumlah">{{ $rincian['jumlah'] }}</span></dt><dd x-text="rincian.total">{{ $rincian['total'] }}</dd>
                        <dt class="text-redup">Dibayar setelah kuota dibagi</dt><dd x-text="rincian.sisa">{{ $rincian['sisa'] }}</dd>
                        <dt class="self-stretch border-t border-garis-halus pt-3 font-semibold">DP sekarang</dt><dd x-text="rincian.dp" class="border-t border-garis-halus pt-2.5 text-angka">{{ $rincian['dp'] }}</dd>
                    </dl>

                    @auth
                        <x-tombol class="w-full">Pesan dan bayar DP</x-tombol>
                    @else
                        <x-tombol :href="route('masuk')" data-buka-popup="popup-masuk" class="w-full">Masuk untuk memesan</x-tombol>
                    @endauth
                </form>
            @endif
        </section>
    </div>
</x-layout.publik>
