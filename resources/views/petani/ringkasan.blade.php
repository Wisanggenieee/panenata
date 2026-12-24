@php
    use App\Enums\StatusPanen;
    use App\Support\Format;

    $siap = $timbang?->siapDitimbang();
    $kalimat = match (true) {
        $timbang === null => 'Tidak ada panen yang perlu ditimbang sekarang.',
        $siap => $timbang->nama.' sudah waktunya ditimbang.',
        default => 'Hasil timbang '.$timbang->nama.' sedang dicocokkan admin.',
    };
@endphp

<x-layout.dashboard judul="Ringkasan">
    <x-slot:kepala>
        <header class="relative flex min-h-[200px] flex-col justify-end overflow-hidden rounded-kotak bg-daun-tua px-5 py-6 text-krem laptop:min-h-[230px] laptop:p-[34px]">
            <img src="{{ asset('aset/foto/sawah.webp') }}" alt="" class="absolute inset-0 size-full object-cover object-[82%_74%]">
            <div aria-hidden="true" class="absolute inset-0 bg-linear-to-r from-zaitun-tua/90 via-zaitun-tua/65 to-zaitun-tua/50 laptop:to-zaitun-tua/5"></div>
            <div class="relative">
                <h1 class="text-judul">{{ Format::salam() }}, {{ $petani->name }}</h1>
                <p class="mt-2 max-w-[26em] text-[18px]">{{ $kalimat }}</p>
            </div>
        </header>
    </x-slot:kepala>

    @if ($timbang || $uang)
        <div class="flex flex-wrap items-stretch gap-6">
            @if ($timbang)
                <x-kotak warna="hijau" class="flex-[1_1_380px]">
                    <h2 class="text-judul-kotak">Input hasil timbangan</h2>
                    <p class="mt-1.5 mb-5 text-redup">{{ $timbang->nama }}, dipesan {{ Format::kg($dipesan) }} oleh {{ $pemesan }} pembeli</p>

                    <div x-data="{ ubah: {{ $siap || $errors->any() ? 'true' : 'false' }} }">
                        @unless ($siap)
                            <div x-show="! ubah">
                                <p class="angka text-angka-besar">{{ Format::kg($timbang->hasil_kg) }}</p>
                                <p class="my-3.5">Terkirim. Admin mencocokkan fotonya, lalu membagi kuota.</p>
                                <x-tombol type="button" jenis="ringan" x-on:click="ubah = true" class="-ml-2">Salah ketik, ubah</x-tombol>
                            </div>
                        @endunless
                        <form method="POST" action="{{ route('petani.panen.timbang', $timbang) }}" enctype="multipart/form-data" novalidate x-show="ubah" @unless ($siap || $errors->any()) x-cloak @endunless x-data="{ berat: @js((string) old('hasil_kg', $timbang->hasil_kg !== null ? (float) $timbang->hasil_kg : '')), dipesan: {{ $dipesan }} }">
                            @csrf
                            <x-isian nama="hasil_kg" label="Berat bersih (kg)" tipe="number" :nilai="$timbang->hasil_kg !== null ? (float) $timbang->hasil_kg : null" min="0" step="0.1" inputmode="decimal" x-model="berat" />
                            {{-- Hanya keterangan. Pembagian yang sebenarnya dihitung server saat admin mengunci. --}}
                            <p class="mt-3 mb-4 min-h-6" x-text="berat === '' ? 'Isi berat setelah dikurangi keranjang.' : Number(berat) === 0 ? '0 kg berarti gagal panen, semua DP dikembalikan ke pembeli.' : Number(berat) < dipesan ? 'Kurang dari pesanan, kuota akan dibagi adil.' : 'Cukup untuk semua pesanan. Sisanya tetap milikmu.'">Isi berat setelah dikurangi keranjang.</p>
                            <x-pilih-foto nama="foto_timbangan" label="foto timbangan" :src="$timbang->urlFotoTimbangan()" timbangan>
                                <ul class="flex list-disc flex-col gap-[7px] pl-5"><li>Angka di timbangan harus terbaca. Foto tidak dipotong.</li><li>JPG, PNG, atau WebP, maksimal 5 MB, sisi terpendek minimal 800 px.</li></ul>
                            </x-pilih-foto>
                            <x-tombol class="mt-5">Kirim ke admin</x-tombol>
                        </form>
                    </div>

                    @if ($antre->isNotEmpty())
                        <p class="mt-5 border-t border-garis-pucat pt-4">Yang lain juga siap ditimbang:
                            @foreach ($antre as $lain)
                                <a href="{{ route('petani.ringkasan', ['panen' => $lain]) }}" class="underline underline-offset-4">{{ $lain->nama }}</a>{{ $loop->last ? '' : ', ' }}
                            @endforeach
                        </p>
                    @endif
                </x-kotak>
            @endif

            <x-kotak class="flex-[1_1_380px]">
                <h2 class="text-judul-kotak">Uang dari {{ $uang->nama }}</h2>
                <p class="angka mt-3.5 mb-1.5 text-angka-besar"><span class="mr-1.5 align-[.34em] text-[20px] font-medium tracking-normal text-redup">Rp</span>{{ Str::after(Format::rupiah($dipegang), 'Rp') }}</p>
                <p class="mb-[18px] text-redup">Sudah dibayar pembeli dan dipegang admin.</p>
                <dl class="[&_dd]:text-right [&_dt]:text-redup [&>div]:flex [&>div]:justify-between [&>div]:gap-4 [&>div]:border-t [&>div]:border-garis-halus [&>div]:py-3">
                    <div><dt>Harga</dt><dd>{{ Format::rupiah($uang->harga) }}/kg</dd></div>
                    @if ($petani->profilPetani)
                        <div><dt>Ditransfer ke</dt><dd>{{ $petani->profilPetani->bank }}, akhiran {{ substr($petani->profilPetani->no_rekening, -4) }}</dd></div>
                    @endif
                    @if ($terkirim)
                        <div><dt>{{ $terkirim->nama }}, {{ Format::tanggalPendek($terkirim->tanggal_panen) }}</dt><dd>{{ Format::rupiah((int) $terkirim->ditransfer) }} terkirim</dd></div>
                    @endif
                </dl>
                <p class="mt-3 text-redup">Uang ditransfer setelah semua panen diambil, paling lambat 2 hari setelah jadwal ambil.</p>
            </x-kotak>
        </div>
    @endif

    <x-kotak>
        <div class="mb-2.5 flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
            <h2 class="text-judul-kotak">Panen saya</h2>
            <x-tombol jenis="kedua" :href="route('petani.panen')">Atur panen</x-tombol>
        </div>
        @if ($daftar->isEmpty())
            <x-kosong judul="Belum ada panen">Panenmu muncul di sini setelah kamu membukanya.</x-kosong>
        @else
            <ul>
                @foreach ($daftar as $panen)
                    <li class="flex flex-wrap items-center gap-x-6 gap-y-3 border-t border-garis-halus py-[18px]">
                        <img src="{{ $panen->urlFoto()[0] }}" alt="" loading="lazy" class="size-[72px] shrink-0 rounded-isian bg-pucuk object-cover">
                        <div class="min-w-0 flex-[1_1_170px]">
                            <h3 class="text-[18px] leading-6 font-semibold">{{ $panen->nama }}</h3>
                            <p class="text-redup">{{ Format::rupiah($panen->harga) }}/kg, panen {{ Format::tanggalPendek($panen->tanggal_panen) }}</p>
                        </div>
                        <x-batang-kuota :dipesan="$panen->dipesan ?? 0" :perkiraan="$panen->perkiraan_kg" class="min-w-0 flex-[1_1_200px]" />
                        <x-status-panen :$panen />
                    </li>
                @endforeach
            </ul>
        @endif
    </x-kotak>
</x-layout.dashboard>
