@php
    use App\Services\HitungTagihan;

    $ubah = $panen->exists;
    $foto = collect($panen->urlFoto())->map(fn ($src, $i) => ['src' => $src, 'lama' => $panen->foto[$i]]);
    $salahFoto = collect($errors->get('foto*'))->flatten()->first();
    $kg = fn ($nilai) => $nilai === null ? null : (float) $nilai;
@endphp

<x-layout.dashboard :judul="$ubah ? 'Ubah panen' : 'Buka panen baru'" keterangan="Harganya kamu yang tentukan">
    <x-slot:kembali><a href="{{ route('petani.panen') }}" class="inline-flex min-h-12 items-center underline underline-offset-4">Panen Saya</a></x-slot:kembali>

    <div x-data="formPanen({{ Js::from(['foto' => $foto, 'persenDp' => HitungTagihan::PERSEN_DP]) }})" class="flex flex-wrap items-start gap-6">
        <x-kotak class="flex-[999_1_540px]">
            <form method="POST" enctype="multipart/form-data" novalidate x-ref="form" x-on:input="hitung">
                @csrf
                @if ($ubah)
                    @method('PUT')
                @endif

                <h2 class="mb-4 text-judul-kotak">Foto panen</h2>
                <div class="flex flex-wrap gap-x-7 gap-y-5">
                    <div class="min-w-0 flex-[1_1_320px]">
                        <div role="group" x-bind:tabindex="terpilih()?.bisaGeser ? 0 : -1" x-bind:aria-label="petunjuk()" x-on:pointerdown="mulaiTarik" x-on:pointermove="tarik" x-on:pointerup="tarikan = null" x-on:pointercancel="tarikan = null" x-on:keydown="tombolPanah" x-bind:class="terpilih()?.bisaGeser && 'cursor-grab touch-none'" class="relative grid aspect-4/3 place-items-center overflow-hidden rounded-foto bg-pucuk select-none">
                            <span x-show="! daftar.length">Belum ada foto</span>
                            <img x-show="daftar.length" x-cloak x-bind:src="terpilih()?.src" x-bind:style="{ objectPosition: `${terpilih()?.x}% ${terpilih()?.y}%` }" alt="Pratinjau foto panen" draggable="false" class="pointer-events-none absolute inset-0 size-full object-cover">
                        </div>
                        <p x-text="petunjuk()" class="mt-2 text-redup"></p>
                    </div>
                    <div class="flex-[1_1_220px]">
                        <x-syarat-foto><li>1 sampai 4 foto, yang pertama jadi sampul</li></x-syarat-foto>
                    </div>
                </div>

                <div class="mt-3.5 flex flex-wrap gap-2.5">
                    <template x-for="(foto, i) in daftar" x-bind:key="foto.kunci">
                        <div>
                            <button type="button" x-on:click="urutan = i" x-bind:aria-pressed="i === urutan" x-bind:aria-label="i ? `Foto ${i + 1}` : 'Foto sampul'" x-bind:class="i === urutan && 'ring-3 ring-zaitun-tua'" class="block aspect-4/3 w-[92px] cursor-pointer overflow-hidden rounded-lg bg-pucuk">
                                <img x-bind:src="foto.src" x-bind:style="{ objectPosition: `${foto.x}% ${foto.y}%` }" alt="" class="size-full object-cover">
                            </button>
                            <template x-if="foto.lama"><input type="hidden" x-bind:name="`foto[${i}][lama]`" x-bind:value="foto.lama"></template>
                            <template x-if="! foto.lama"><input type="file" x-bind:name="`foto[${i}][berkas]`" x-bind:data-berkas="foto.kunci" tabindex="-1" aria-hidden="true" class="hidden"></template>
                            <template x-if="! foto.lama"><input type="hidden" x-bind:name="`foto[${i}][geser][x]`" x-bind:value="foto.x"></template>
                            <template x-if="! foto.lama"><input type="hidden" x-bind:name="`foto[${i}][geser][y]`" x-bind:value="foto.y"></template>
                        </div>
                    </template>
                    <label x-show="daftar.length < 4" class="relative grid aspect-4/3 w-[92px] cursor-pointer place-items-center rounded-lg border border-dashed border-zaitun font-medium focus-within:outline-3 focus-within:outline-offset-2 focus-within:outline-daun-muda">
                        Tambah
                        <input type="file" accept="image/jpeg,image/png,image/webp" x-on:change="tambah" aria-label="Tambah foto panen" aria-describedby="foto-salah" class="sr-only">
                    </label>
                </div>
                <div class="mt-1.5 flex flex-wrap gap-x-3 gap-y-1">
                    <x-tombol type="button" jenis="ringan" x-show="urutan > 0" x-cloak x-on:click="jadikanSampul">Jadikan sampul</x-tombol>
                    <x-tombol type="button" jenis="ringan" x-show="daftar.length" x-cloak x-on:click="buang">Hapus foto ini</x-tombol>
                </div>
                <div id="foto-salah" role="alert">
                    @if ($salahFoto)
                        <p x-show="! salah" class="mt-3.5 rounded-isian bg-status-merah px-4 py-3 text-status-merah-teks">{{ $salahFoto }}</p>
                    @elseif ($errors->any())
                        <p x-show="! salah" class="mt-3.5 rounded-isian bg-status-kuning px-4 py-3 text-status-kuning-teks">Foto yang baru dipilih belum tersimpan. Pilih lagi sebelum mengirim.</p>
                    @endif
                    <p x-show="salah" x-cloak x-text="salah" class="mt-3.5 rounded-isian bg-status-merah px-4 py-3 text-status-merah-teks"></p>
                </div>

                <h2 class="mt-[30px] mb-4 text-judul-kotak">Data panen</h2>
                <div class="grid gap-5 laptop:grid-cols-2">
                    <x-isian nama="nama" label="Nama hasil panen" :nilai="$panen->nama" placeholder="Contoh: Tomat" maxlength="100" class="laptop:col-span-2" />
                    <x-isian nama="harga" label="Harga per kg (Rp)" tipe="number" :nilai="$panen->harga" min="100" inputmode="numeric" />
                    <x-isian nama="perkiraan_kg" label="Perkiraan yang dijual di sini (kg)" tipe="number" :nilai="$kg($panen->perkiraan_kg)" min="1" step="0.1" inputmode="decimal" />
                    <x-isian nama="tanggal_panen" label="Tanggal panen" tipe="date" :nilai="$panen->tanggal_panen?->format('Y-m-d')" :min="today()->addDay()->format('Y-m-d')" />
                    <x-isian nama="batas_per_orang" label="Maksimal pesan per orang (kg)" tipe="number" :nilai="$kg($panen->batas_per_orang)" min="1" step="0.1" inputmode="decimal" />
                    <x-isian nama="jadwal_ambil" label="Jadwal ambil" tipe="datetime-local" :nilai="$panen->jadwal_ambil?->format('Y-m-d\TH:i')" />
                    <x-isian nama="lokasi_ambil" label="Lokasi ambil" :nilai="$panen->lokasi_ambil" placeholder="Contoh: Balai Desa Pacet" />
                </div>

                <div class="my-6 rounded-foto bg-hijau-pucat px-5 py-[18px]">
                    <p class="text-redup">Kalau hasilnya sesuai perkiraan</p>
                    <p class="angka text-angka"><span class="mr-1 align-[.34em] text-label font-medium tracking-normal text-redup">Rp</span><span x-text="dapat">0</span></p>
                    <p class="text-redup">DP yang terkumpul dulu Rp<span x-text="dp">0</span></p>
                </div>

                @if ($ubah)
                    <p class="mb-4 text-redup">Setelah ada yang memesan, data ini terkunci.</p>
                @endif
                <x-tombol>{{ $ubah ? 'Simpan perubahan' : 'Buka pesanan' }}</x-tombol>
            </form>
        </x-kotak>

        <x-kotak judul="Tampilan di Beranda" class="flex-[1_1_300px]">
            {{-- Contoh saja, jadi tidak bisa diklik. --}}
            <div x-ref="kartu" inert class="pointer-events-none mx-auto max-w-[340px]">
                <x-kartu-panen :panen="$panen->setRelation('petani', auth()->user())" href="#" />
            </div>
        </x-kotak>
    </div>
</x-layout.dashboard>
