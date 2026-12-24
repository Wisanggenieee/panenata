@php
    $langkah = [
        ['judul' => 'Petani pasang harga', 'isi' => 'Petani mengisi harga per kilo, perkiraan hasil, dan tanggal panen. Admin tidak bisa mengubah harganya.', 'foto' => 'lahan', 'alt' => 'Lahan cabai sebelum panen', 'posisi' => '50% 60%', 'fakta' => ['Harga petani' => 'Rp20.000/kg', 'Perkiraan panen' => '100 kg']],
        ['judul' => 'Pesan dan bayar DP', 'isi' => 'Tulis berapa kilo yang kamu mau, lalu bayar DP 30% lewat QRIS dalam 24 jam.', 'foto' => 'cabai', 'alt' => 'Cabai merah keriting', 'posisi' => '50% 40%', 'fakta' => ['Contoh pesan 30 kg' => 'Rp600.000', 'DP 30%' => 'Rp180.000']],
        ['judul' => 'Hasil ditimbang, lalu dibagi', 'isi' => 'Petani mengirim foto timbangan. Admin mencocokkan angkanya, lalu jatah tiap orang dihitung.', 'foto' => 'timbangan', 'alt' => 'Karung cabai di timbangan yang menunjukkan 70 kg', 'posisi' => '50% 30%', 'fakta' => ['Hasil timbang' => '70 kg', 'Jatahmu' => '30 kg']],
        ['judul' => 'Lunasi dan ambil', 'isi' => 'Bayar sisanya dalam 2 hari, lalu tunjukkan kode ambil ke petani.', 'foto' => 'masuk', 'alt' => 'Petani membawa keranjang sayur di pematang sawah', 'posisi' => '50% 62%', 'fakta' => ['Sisa bayar' => 'Rp420.000', 'Bukti ambil' => 'Kode ambil']],
    ];
    // Contoh dari PRD: tiga orang memesan 120 kg. Diurutkan dari pesanan terkecil.
    $contoh = ['Bu Rina' => 10, 'Pak Joko' => 30, 'Pengepul' => 80];
@endphp

<x-layout.publik judul="Beranda" :popup="$popup" penuh>
    <div x-data="latarSawah" x-on:pointermove.window="kursor" class="beranda-latar">
        <div class="lapis lapis-jauh"><img src="{{ asset('aset/foto/sawah.webp') }}" alt="" fetchpriority="high" class="foto-sawah"></div>
        <div class="lapis lapis-tengah"><div class="awan awan-1" style="background-image: url('{{ asset('aset/awan/awan-1.webp') }}')"></div></div>
        <div class="lapis lapis-jauh"><img src="{{ asset('aset/foto/tanah.webp') }}" alt="" class="foto-sawah"></div>
        <div class="lapis lapis-tengah"><div class="awan awan-2" style="background-image: url('{{ asset('aset/awan/awan-2.webp') }}')"></div></div>
        <div class="lapis lapis-dekat"><img src="{{ asset('aset/foto/petani.webp') }}" alt="Petani memikul dua keranjang sayur di tepi sawah terasering" class="foto-petani"></div>
        <div class="bayangan-atas"></div>
    </div>

    <div class="beranda-atas flex flex-col items-start gap-[18px] px-5 pt-[100px] text-krem laptop:justify-between laptop:px-12 laptop:pt-32 laptop:pb-[132px]">
        <h1 class="text-tampil text-balance">
            @foreach (['Pesan', 'Sebelum', 'Panen,', 'Hasilnya', 'Dibagi', 'Adil'] as $ke => $kata)
                <span class="kata" style="--ke: {{ $ke }}">{{ $kata }}</span>
                @if ($kata === 'Panen,')
                    <br class="hidden laptop:inline">
                @endif
            @endforeach
        </h1>
        <div class="flex flex-col items-start gap-6">
            <p class="text-isi-besar text-pretty laptop:max-w-[max(20rem,27vw)] laptop:text-[20px] laptop:leading-[29px]">Harga dipasang petani, kamu cukup bayar DP&nbsp;30%. Kalau hasilnya kurang, pesanan kecil dipenuhi dulu, sisanya dibagi rata.</p>
            <a href="#panen" class="rounded-full bg-krem px-7 py-[15px] text-isi-besar font-medium text-zaitun-tua transition active:scale-[.97] hover:bg-pucuk">Pilih panen</a>
        </div>
    </div>

    <section id="panen" x-data="geserKartu" class="relative z-2 scroll-mt-[92px] bg-krem pt-8 pb-14 laptop:pt-11 laptop:pb-[76px]">
        <div class="awan-tepi"><div class="awan" style="background-image: url('{{ asset('aset/awan/awan-tepi.webp') }}')"></div></div>
        <div class="mb-8 flex items-end justify-between gap-6 px-5 laptop:px-12">
            <h2 class="text-judul-besar text-balance">Panen yang sedang dibuka</h2>
            <div class="flex shrink-0 items-center gap-2.5">
                @if (Route::has('panen.cari'))
                    <a href="{{ route('panen.cari') }}" class="px-2 py-3 text-isi-besar underline underline-offset-4">Lihat semua</a>
                @endif
                @if ($daftar->count() > 3)
                    <button type="button" x-on:click="geser(-1)" aria-label="Geser ke kiri" class="hidden size-[54px] cursor-pointer place-items-center rounded-full bg-krem-tua laptop:grid"><x-ikon nama="kiri" /></button>
                    <button type="button" x-on:click="geser(1)" aria-label="Geser ke kanan" class="hidden size-[54px] cursor-pointer place-items-center rounded-full bg-zaitun-tua text-krem laptop:grid"><x-ikon nama="kanan" /></button>
                @endif
            </div>
        </div>

        @if ($daftar->isEmpty())
            <div class="px-5 laptop:px-12">
                <x-kotak><x-kosong judul="Belum ada panen yang dibuka">Panen baru muncul di sini begitu petani membukanya.</x-kosong></x-kotak>
            </div>
        @else
            <div x-ref="jalur" x-on:pointerdown="pegang" x-on:pointermove="tarik" x-on:pointerup="tahan = null" x-on:pointerleave="tahan = null" x-on:click.capture="klik" x-on:dragstart.prevent class="jalur scroll-px-5 px-5 laptop:mx-12 laptop:scroll-px-0 laptop:px-0">
                @foreach ($daftar as $panen)
                    <x-kartu-panen :$panen :dipesan="$panen->dipesan" :href="route('panen.detail', $panen)" style="--ke: {{ $loop->index }}" />
                @endforeach
            </div>
        @endif
    </section>

    <section id="cara" x-data="{ aktif: 0 }" class="relative z-2 scroll-mt-[70px] bg-krem px-5 pt-6 pb-14 text-isi-besar laptop:px-12 laptop:pt-14 laptop:pb-24">
        <h2 class="max-w-[12em] text-judul-besar text-balance">Dari lahan petani sampai ke tanganmu</h2>
        <div class="mt-7 grid gap-5 laptop:mt-11 laptop:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)] laptop:gap-16">
            <div class="relative aspect-square overflow-hidden rounded-kartu bg-daun-tua laptop:aspect-5/4">
                @foreach ($langkah as $l)
                    <img src="{{ asset("aset/foto/{$l['foto']}.webp") }}" alt="{{ $l['alt'] }}" loading="lazy" @class(['foto-langkah', 'aktif' => $loop->first]) x-bind:class="{ aktif: aktif === {{ $loop->index }} }" x-bind:aria-hidden="aktif !== {{ $loop->index }}" style="object-position: {{ $l['posisi'] }}">
                @endforeach
                @foreach ($langkah as $l)
                    <dl x-show="aktif === {{ $loop->index }}" @if (! $loop->first) x-cloak @endif class="angka absolute inset-x-2.5 bottom-2.5 grid grid-cols-2 gap-x-3.5 rounded-[18px] bg-white px-4 py-3.5 laptop:inset-x-4 laptop:bottom-4 laptop:gap-x-6 laptop:px-[22px] laptop:py-[18px]">
                        @foreach ($l['fakta'] as $nama => $nilai)
                            <div><dt class="text-label text-redup">{{ $nama }}</dt><dd class="mt-0.5 text-judul-kotak">{{ $nilai }}</dd></div>
                        @endforeach
                    </dl>
                @endforeach
            </div>
            <div class="flex flex-col justify-between gap-5 laptop:gap-7">
                <ol class="divide-y divide-garis-halus border-y border-garis-halus">
                    @foreach ($langkah as $l)
                        <li><button type="button" x-on:click="aktif = {{ $loop->index }}" x-on:focus="aktif = {{ $loop->index }}" x-on:pointerenter="$event.pointerType === 'mouse' && (aktif = {{ $loop->index }})" x-bind:aria-pressed="aktif === {{ $loop->index }}" x-bind:class="aktif === {{ $loop->index }} ? 'text-zaitun-tua' : 'text-redup'" class="w-full cursor-pointer py-4 text-left text-[clamp(28px,2.8vw,40px)] leading-[1.1] font-medium tracking-[-.03em] transition-colors duration-300 hover:text-zaitun-tua laptop:py-5">{{ $l['judul'] }}</button></li>
                    @endforeach
                </ol>
                <div aria-live="polite" class="max-w-[30em] text-daun-tua laptop:min-h-[81px]">
                    @foreach ($langkah as $l)
                        <p x-show="aktif === {{ $loop->index }}" @if (! $loop->first) x-cloak @endif>{{ $l['isi'] }}</p>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section class="relative z-2 bg-krem px-3 pb-3 text-isi-besar laptop:px-6 laptop:pb-6">
        <div class="grid gap-4 laptop:grid-cols-[minmax(0,1.9fr)_minmax(0,1fr)]">
            <div id="pembagian" x-data="contohPembagian({{ Js::from(array_values($contoh)) }})" class="scroll-mt-[92px] rounded-kartu bg-hijau-pucat px-5 pt-8 pb-7 laptop:px-12 laptop:pt-11 laptop:pb-10">
                <h2 class="max-w-[12em] text-judul-besar text-balance">Panen kurang? Geser dan lihat pembagiannya</h2>
                <p class="mt-4 max-w-[32em] text-daun-tua">Tiga orang memesan 120&nbsp;kg. Pesanan kecil dipenuhi dulu, sisanya dibagi rata.</p>
                <div class="mt-8">
                    <div class="flex items-end justify-between gap-4">
                        <label for="hasil-timbang" class="font-medium">Hasil timbang</label>
                        <output for="hasil-timbang" x-text="tulis(hasil)" class="angka text-angka-besar">70&nbsp;kg</output>
                    </div>
                    <input id="hasil-timbang" type="range" min="15" max="120" step="5" value="70" x-model.number="hasil" x-bind:style="{ '--isi': `${(hasil - 15) / 1.05}%` }" style="--isi: 52.4%" aria-describedby="hasil-pembagian" class="penggeser">
                </div>
                <div class="mt-6 flex flex-col gap-[18px]">
                    @foreach ($contoh as $nama => $pesan)
                        @php $dapat = min($pesan, 30); @endphp
                        <div>
                            <div class="angka mb-2 flex justify-between gap-4">
                                <span class="font-semibold">{{ $nama }}</span>
                                <span class="text-right text-daun-tua">Dapat <b x-text="tulis(jatah[{{ $loop->index }}])" class="font-semibold text-zaitun-tua">{{ $dapat }}&nbsp;kg</b> dari {{ $pesan }}&nbsp;kg</span>
                            </div>
                            <div class="batang-pesanan" style="width: {{ $pesan / max($contoh) * 100 }}%">
                                <div x-bind:style="{ transform: `scaleX(${jatah[{{ $loop->index }}] / {{ $pesan }}})` }" x-bind:class="jatah[{{ $loop->index }}] < {{ $pesan }} ? 'bg-daun-tua' : 'bg-daun-muda'" style="transform: scaleX({{ $dapat / $pesan }})"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p id="hasil-pembagian" role="status" x-text="keterangan" class="mt-6 font-medium">Kurang 50&nbsp;kg, jadi tiap orang dapat paling banyak 30&nbsp;kg.</p>
            </div>

            <div id="dp" class="flex scroll-mt-[92px] flex-col justify-between gap-8 rounded-kartu bg-daun-tua px-5 pt-8 pb-7 text-krem laptop:px-10 laptop:pt-11 laptop:pb-10">
                <h2 class="text-judul-besar text-balance">Bayar 30% dulu, sisanya setelah dibagi</h2>
                <dl>
                    @foreach ([
                        'Saat memesan' => 'Bayar DP 30% dalam 24 jam, lewat itu pesanan batal.',
                        'Setelah dibagi' => 'Lunasi sisanya dalam 2 hari. Kalau tidak, DP hangus.',
                        'Gagal panen' => 'DP dikembalikan semua.',
                    ] as $kapan => $aturan)
                        <div class="border-t border-daun-muda/50 py-[18px] last:pb-0"><dt class="font-semibold">{{ $kapan }}</dt><dd class="mt-1 text-hijau-pucat">{{ $aturan }}</dd></div>
                    @endforeach
                </dl>
            </div>
        </div>
    </section>

    <section x-data="penutup" class="penutup text-krem">
        <img src="{{ asset('aset/foto/sawah.webp') }}" alt="" loading="lazy" class="foto-sawah">
        <div class="kabut"></div>
        <img src="{{ asset('aset/logo/panenata-di-hijau.svg') }}" alt="" class="nama-besar">
        <img src="{{ asset('aset/foto/tanah.webp') }}" alt="Petani mencangkul di sawah terasering" loading="lazy" class="foto-sawah">
        <div class="gelap"></div>
        <div class="relative flex flex-col items-start justify-between gap-6 px-5 pt-12 laptop:flex-row laptop:gap-8 laptop:px-12 laptop:pt-16">
            <h2 class="max-w-[11em] text-judul-besar text-balance">Punya lahan? Pasang harga panenmu sendiri</h2>
            @guest
                <a href="{{ route('daftar') }}" data-buka-popup="popup-daftar" data-peran="petani" class="shrink-0 rounded-full bg-pucuk px-7 py-4 text-isi-besar font-medium text-zaitun-tua hover:bg-krem">Daftar jadi petani</a>
            @endguest
        </div>
    </section>

    <x-slot:kaki>
        <div class="mb-10 flex flex-wrap gap-x-24 gap-y-8 border-b border-daun-tua pb-10 [&_a]:block [&_a]:py-[9px] [&_a:hover]:text-white [&_h2]:mb-2 [&_h2]:font-semibold [&_h2]:text-krem">
            <nav aria-label="Pembeli" class="w-[170px]">
                <h2>Pembeli</h2>
                <a href="#panen">Panen dibuka</a>
                @guest
                    <a href="{{ route('daftar') }}" data-buka-popup="popup-daftar">Daftar pembeli</a>
                    <a href="{{ route('masuk') }}" data-buka-popup="popup-masuk">Masuk</a>
                @endguest
            </nav>
            <nav aria-label="Panenata" class="w-[170px]">
                <h2>Panenata</h2>
                <a href="#cara">Cara pesan</a>
                <a href="#pembagian">Cara pembagian</a>
                <a href="#dp">Aturan DP</a>
            </nav>
        </div>
    </x-slot:kaki>
</x-layout.publik>
