@php
    use App\Support\Berat;
    use App\Support\Format;

    $kg = fn (int $ons) => Format::kg(Berat::keKg($ons));
    $rupiahSisa = fn (int $sisa, int $kembali) => $kembali > 0 ? 'Kembali '.Format::rupiah($kembali) : Format::rupiah($sisa);
    $nama = fn (array $kunci) => $orang->only($kunci)->pluck('nama')->join(', ', ' dan ');
    // Batang tertinggi mengisi 95% kotak grafik.
    $tinggi = fn (int $ons) => round($ons / max(1, $orang->max('dipesan')) * 95, 2);
    $batas = $orang->filter(fn ($satu) => $satu['jatah'] < $satu['dipesan'])->max('jatah') ?? 0;
    $warna = ['bg-pucuk', 'bg-daun-muda', 'bg-daun-tua'];
    $asli = (float) $panen->hasil_kg;
@endphp

<x-layout.dashboard :judul="$panen->nama" :keterangan="'Pembagian kuota panen '.$panen->petani->name.', '.Format::tanggalPendek($panen->tanggal_panen).', '.Format::rupiah($panen->harga).'/kg'">
    <x-slot:kembali><a href="{{ route('admin.kuota') }}" class="inline-flex min-h-11 items-center underline underline-offset-4">Semua pembagian</a></x-slot:kembali>
    <x-slot:aksi>
        @if (! $bisaDikunci)
            <x-tombol type="button" disabled>Pembagian terkunci</x-tombol>
        @elseif ($simulasi)
            <x-tombol type="button" disabled>Sedang simulasi</x-tombol>
        @else
            <x-tombol form="form-kunci">Kunci pembagian</x-tombol>
        @endif
    </x-slot:aksi>

    <div class="flex flex-wrap items-stretch gap-6">
        <x-kotak class="flex-[999_1_560px]">
            <form method="GET" class="mb-[18px] flex flex-wrap items-end gap-x-10 gap-y-3.5">
                <div>
                    <label for="coba" class="text-redup">Hasil timbang</label>
                    <p class="angka mt-1.5 min-w-[175px] text-angka-besar">{{ Str::before($kg($hasil), "\u{00A0}") }}<span class="ml-1 text-[20px] font-medium tracking-normal text-redup">kg</span></p>
                </div>
                @if ($bisaDikunci)
                    @php($maks = max($asli, Berat::keKg($dipesan)))
                    <div class="min-w-0 flex-[1_1_260px]">
                        {{-- Angka lain dihitung server lagi, supaya rumusnya hanya ada di satu tempat. --}}
                        <input id="coba" name="coba" type="range" min="0" max="{{ $maks }}" step="0.1" value="{{ Berat::keKg($hasil) }}" onchange="this.form.submit()" class="penggeser" style="--isi: {{ $maks > 0 ? round(Berat::keKg($hasil) / $maks * 100, 1) : 0 }}%" x-data x-on:input="$el.style.setProperty('--isi', `${$el.value / $el.max * 100}%`)">
                        <p class="flex justify-between text-redup"><span>0 kg</span><span>{{ $kg($dipesan) }} dipesan</span></p>
                    </div>
                @endif
                <p role="status" class="flex min-h-11 flex-[1_1_100%] flex-wrap items-center gap-x-2.5">
                    @if (! $bisaDikunci)
                        {{ $panen->dikunci_pada ? 'Dikunci '.Format::tanggalJam($panen->dikunci_pada).'.' : $panen->alasan_batal }}
                    @elseif ($simulasi)
                        Ini simulasi, tidak bisa dikunci. <a href="{{ route('admin.kuota.lihat', $panen) }}" class="inline-flex min-h-11 items-center underline underline-offset-4">Kembali ke {{ Format::kg($asli) }}</a>
                    @else
                        Geser untuk mencoba angka lain.
                    @endif
                </p>
            </form>

            <div class="overflow-x-auto">
                <div class="min-w-full" style="width: {{ $orang->count() * 92 }}px">
                    <div role="img" aria-label="{{ $orang->map(fn ($satu) => $satu['nama'].' mendapat '.$kg($satu['jatah']).' dari '.$kg($satu['dipesan']))->join('. ') }}" class="relative flex h-[300px] items-end gap-3 border-b-2 border-zaitun-tua laptop:h-[380px] laptop:gap-[27px]">
                        @foreach ($orang as $satu)
                            <div class="flex min-w-0 flex-1 items-end border border-b-0 border-dashed border-garis bg-krem/70" style="height: {{ $tinggi($satu['dipesan']) }}%">
                                <div class="w-full {{ $warna[$loop->index % 3] }}" style="height: {{ round($satu['jatah'] / max(1, $satu['dipesan']) * 100, 2) }}%"></div>
                            </div>
                        @endforeach
                        @if ($batas > 0)
                            <div class="absolute inset-x-0 border-t-2 border-bata" style="bottom: {{ $tinggi($batas) }}%"><span class="absolute bottom-1.5 left-0 bg-white py-0.5 pr-1.5 text-bata-tua">Batas rata {{ $kg($batas) }}</span></div>
                        @endif
                    </div>
                    <div class="mt-4 flex gap-3 laptop:gap-[27px]">
                        @foreach ($orang as $satu)
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-redup">{{ $satu['nama'] }}</p>
                                <p class="angka text-angka">{{ Str::before($kg($satu['jatah']), "\u{00A0}") }}<span class="ml-1 text-label font-medium tracking-normal text-redup">kg</span></p>
                                <p class="text-redup">{{ $satu['jatah'] >= $satu['dipesan'] ? 'Terpenuhi semua' : 'dari pesanan '.$kg($satu['dipesan']) }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <p class="mt-6 text-redup">Kotak putus-putus adalah pesanan, bagian berwarna adalah yang didapat.</p>
        </x-kotak>

        <x-kotak judul="Cara hitungnya" warna="hijau" class="flex-[1_1_300px]">
            <ol class="flex flex-col gap-5">
                @forelse ($langkah as $satu)
                    @php($banyak = count($satu['cukup']) + count($satu['belum']))
                    <li class="grid grid-cols-[30px_1fr] gap-x-2.5">
                        <span class="grid size-[26px] place-items-center rounded-full bg-daun-tua text-label font-semibold text-white">{{ $loop->iteration }}</span>
                        <div>
                            <p class="font-semibold">{{ $loop->first ? '' : 'Sisa ' }}{{ $kg($satu['awal']) }} {{ $banyak > 1 ? "dibagi $banyak orang" : 'untuk '.$nama([...$satu['cukup'], ...$satu['belum']]) }}</p>
                            <p>
                                @if ($banyak > 1)
                                    Jatah {{ $kg($satu['rata']) }} per orang.
                                    {{ $satu['cukup'] ? $nama($satu['cukup']).' pesan tidak lebih dari itu, jadi dipenuhi semua.' : 'Pesanan mereka lebih besar, jadi dibagi rata.' }}
                                @else
                                    @php($dia = $orang[$satu['cukup'][0] ?? $satu['belum'][0]])
                                    Pesan {{ $kg($dia['dipesan']) }}, {{ $satu['cukup'] ? 'dipenuhi semua' : 'dapat '.$kg($dia['jatah']) }}.
                                @endif
                            </p>
                        </div>
                    </li>
                @empty
                    <li><p class="font-semibold">Gagal panen</p><p>Semua DP dikembalikan ke pembeli.</p></li>
                @endforelse
            </ol>

            <div class="mt-6 border-t border-garis-pucat pt-5">
                <h2 class="mb-3 text-judul-kotak">Foto timbangan petani</h2>
                <a href="{{ $panen->urlFotoTimbangan() }}" target="_blank" class="block">
                    <img src="{{ $panen->urlFotoTimbangan() }}" alt="Foto timbangan dari {{ $panen->petani->name }}" class="aspect-4/3 w-full rounded-isian bg-daun-tua object-contain">
                    <span class="mt-1 inline-flex min-h-11 items-center underline underline-offset-4">Buka foto ukuran penuh</span>
                </a>
                @if ($bisaDikunci && ! $simulasi)
                    <form id="form-kunci" method="POST" action="{{ route('admin.kuota.kunci', $panen) }}">
                        @csrf
                        <input type="hidden" name="hasil_kg" value="{{ $panen->hasil_kg }}">
                        <input type="hidden" name="foto" value="{{ $panen->foto_timbangan }}">
                        <label class="mt-2 flex cursor-pointer items-start gap-3">
                            <input type="checkbox" name="cocok" value="1" class="mt-px size-[22px] shrink-0 accent-zaitun-tua" @error('cocok') aria-invalid="true" aria-describedby="cocok-salah" @enderror>
                            <span>Angka di foto sama dengan hasil timbang, {{ Format::kg($panen->hasil_kg) }}</span>
                        </label>
                        @error('cocok')
                            <p id="cocok-salah" role="alert" class="mt-3 rounded-isian bg-status-merah px-4 py-3 text-status-merah-teks">{{ $message }}</p>
                        @enderror
                    </form>
                @endif
            </div>
        </x-kotak>
    </div>

    <x-kotak>
        <div class="mb-5 flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1.5">
            <h2 class="text-judul-kotak">Tagihan pembeli</h2>
            <p class="text-redup">{{ $bisaDikunci ? 'Setelah dikunci, pembagian tidak bisa diubah' : 'Terkunci dan tidak bisa diubah' }}</p>
        </div>
        <x-tabel>
            <x-slot:kepala><th scope="col">Pembeli</th><th scope="col">Pesan</th><th scope="col">Dapat</th><th scope="col">Total</th><th scope="col">DP masuk</th><th scope="col">Sisa bayar</th></x-slot:kepala>
            @foreach ($baris as $satu)
                <tr>
                    <th scope="row">{{ $satu['pesanan']->pembeli->name }}</th>
                    <td data-label="Pesan">{{ $kg($satu['dipesan']) }}</td>
                    <td data-label="Dapat">{{ $kg($satu['jatah']) }}</td>
                    <td data-label="Total">{{ Format::rupiah($satu['total']) }}</td>
                    <td data-label="DP masuk">{{ Format::rupiah($satu['dp']) }}</td>
                    <td data-label="Sisa bayar" @class(['text-bata-tua' => $satu['kembali'] > 0])>{{ $rupiahSisa($satu['sisa'], $satu['kembali']) }}</td>
                </tr>
            @endforeach
            <x-slot:kaki>
                <tr>
                    <th scope="row">Jumlah</th>
                    <td data-label="Pesan">{{ $kg($baris->sum('dipesan')) }}</td>
                    <td data-label="Dapat">{{ $kg($baris->sum('jatah')) }}</td>
                    <td data-label="Total">{{ Format::rupiah($baris->sum('total')) }}</td>
                    <td data-label="DP masuk">{{ Format::rupiah($baris->sum('dp')) }}</td>
                    <td data-label="Sisa bayar">{{ Format::rupiah($baris->sum('sisa')) }}{{ $baris->sum('kembali') ? ', kembali '.Format::rupiah($baris->sum('kembali')) : '' }}</td>
                </tr>
            </x-slot:kaki>
        </x-tabel>
    </x-kotak>
</x-layout.dashboard>
