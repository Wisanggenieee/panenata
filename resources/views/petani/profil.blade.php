@php
    use App\Enums\StatusPersetujuan;

    $status = $profil?->status_persetujuan;
    $keterangan = match ($status) {
        null => 'Lengkapi dulu supaya bisa membuka panen',
        StatusPersetujuan::Menunggu => 'Sudah dikirim, tunggu persetujuan admin',
        StatusPersetujuan::Disetujui => 'Sudah disetujui, kamu bisa membuka panen',
        StatusPersetujuan::Ditolak => 'Perbaiki datanya, lalu kirim lagi',
    };
@endphp

<x-layout.dashboard judul="Profil petani" :$keterangan>
    <x-slot:aksi>
        @if ($status)
            <x-status :$status class="px-4! py-2! text-isi!" />
        @else
            <x-status warna="kuning" class="px-4! py-2! text-isi!">Belum lengkap</x-status>
        @endif
    </x-slot:aksi>

    @if ($status === StatusPersetujuan::Ditolak)
        <x-pesan jenis="salah">Ditolak admin: {{ $profil->alasan_ditolak }}</x-pesan>
    @endif

    <div x-data="kelengkapan({{ Js::from((bool) $profil) }})" class="flex flex-wrap items-start gap-6">
        <x-kotak class="flex-[999_1_540px]">
            <form method="POST" action="{{ route('petani.profil') }}" enctype="multipart/form-data" novalidate x-ref="form" x-on:input="hitung" x-on:foto-berubah="hitung">
                @csrf
                <h2 class="mb-[18px] text-judul-kotak">Data lahan</h2>
                <div class="grid gap-5 laptop:grid-cols-3">
                    <x-isian nama="no_hp" label="Nomor HP" tipe="tel" :nilai="$petani->no_hp" autocomplete="tel" placeholder="08" />
                    <x-isian nama="desa" label="Desa dan kecamatan" :nilai="$profil?->desa" />
                    <x-isian nama="luas_lahan" label="Luas lahan (hektare)" :nilai="$profil ? str_replace('.', ',', (string) (float) $profil->luas_lahan) : null" inputmode="decimal" />
                    <x-isian nama="tanaman_utama" label="Tanaman utama" :nilai="$profil?->tanaman_utama" class="laptop:col-span-3" />
                </div>

                <h2 class="mt-[30px] mb-4 text-judul-kotak">Foto lahan</h2>
                <x-pilih-foto nama="foto_lahan" label="foto lahan" :src="$profil ? Storage::disk('public')->url($profil->foto_lahan) : null">
                    <p class="mb-3">Admin memakainya untuk memeriksa pendaftaran.</p>
                    <x-syarat-foto />
                </x-pilih-foto>

                <h2 class="mt-[34px] mb-[18px] text-judul-kotak">Tujuan pembayaran</h2>
                <div class="grid gap-5 laptop:grid-cols-2">
                    <x-isian nama="bank" label="Bank atau e-wallet" :nilai="$profil?->bank" />
                    <x-isian nama="no_rekening" label="Nomor rekening" :nilai="$profil?->no_rekening" inputmode="numeric" />
                </div>
                <p class="mt-2 mb-6 text-redup">Uang panen diteruskan ke sini. Hanya kamu dan admin yang bisa melihatnya.</p>

                @if ($status === StatusPersetujuan::Disetujui)
                    <p class="mb-4">Kalau lahan atau rekening diubah, admin harus memeriksa lagi.</p>
                @endif
                <x-tombol>{{ $status ? 'Simpan perubahan' : 'Kirim ke admin' }}</x-tombol>
            </form>
        </x-kotak>

        <x-kotak warna="hijau" class="flex-[1_1_300px]">
            <h2 class="text-judul-kotak"><span x-text="jumlah">0</span> dari 5 lengkap</h2>
            <div class="mt-4 mb-5 h-2 overflow-hidden rounded-full bg-white">
                <div class="h-full bg-daun-tua" x-bind:style="{ width: `${jumlah * 20}%` }"></div>
            </div>
            <ul class="flex flex-col gap-3">
                @foreach (['Nomor HP', 'Lokasi dan luas lahan', 'Tanaman utama', 'Foto lahan', 'Tujuan pembayaran'] as $i => $syarat)
                    <li class="flex items-center gap-3">
                        <span x-bind:class="lengkap[{{ $i }}] ? 'bg-daun-tua text-white' : 'bg-white text-transparent'" class="grid size-[22px] shrink-0 place-items-center rounded-full border-[1.5px] border-daun-tua"><x-ikon nama="centang" ukuran="16" /></span>
                        <span>{{ $syarat }}<span class="sr-only" x-text="lengkap[{{ $i }}] ? ', lengkap' : ', belum'"></span></span>
                    </li>
                @endforeach
            </ul>
            <p class="mt-6 border-t border-garis-pucat pt-[18px]">Panen baru bisa dibuka setelah admin menyetujui profilmu.</p>
        </x-kotak>
    </div>
</x-layout.dashboard>
