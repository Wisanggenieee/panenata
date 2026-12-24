@php
    use App\Enums\KelompokPetani;
    use App\Support\Format;
    use App\Support\NomorHp;
@endphp

<x-layout.dashboard judul="Petani" :keterangan="$jumlah['aktif'].' aktif, '.$jumlah['menunggu'].' menunggu persetujuan'">
    <x-slot:aksi>
        <form method="GET" action="{{ route('admin.petani') }}" role="search" class="w-full max-w-[300px]">
            <input type="hidden" name="kelompok" value="{{ $kelompok->value }}">
            <x-isian nama="cari" label="Cari nama atau desa" tipe="search" :nilai="$cari" />
        </form>
    </x-slot:aksi>

    <div class="flex flex-wrap items-start gap-6">
        <x-kotak class="flex-[1_1_480px] px-3.5! max-laptop:basis-full">
            <nav aria-label="Kelompok petani" class="flex flex-wrap gap-x-6 border-b border-garis-halus px-4 max-laptop:gap-x-4 max-laptop:px-0.5">
                @foreach (KelompokPetani::cases() as $k)
                    @if ($jumlah[$k->value] || $k === $kelompok || in_array($k, [KelompokPetani::Menunggu, KelompokPetani::Aktif, KelompokPetani::Nonaktif]))
                        <x-tab :href="route('admin.petani', array_filter(['kelompok' => $k->value, 'cari' => $cari]))" :aktif="$k === $kelompok">{{ $k->label() }} ({{ $jumlah[$k->value] }})</x-tab>
                    @endif
                @endforeach
            </nav>

            @forelse ($daftar as $petani)
                @php($terpilih = $petani->is($dipilih))
                <a href="{{ route('admin.petani', array_filter(['kelompok' => $kelompok->value, 'cari' => $cari, 'page' => $daftar->currentPage() > 1 ? $daftar->currentPage() : null, 'pilih' => $petani->id])) }}#rincian" @if ($terpilih) aria-current="true" @endif @class(['grid grid-cols-[minmax(0,1fr)_auto] gap-x-[18px] gap-y-1 px-4 py-[15px]', 'rounded-isian bg-hijau-pucat' => $terpilih, 'border-b border-garis-halus hover:bg-krem/50' => ! $terpilih])>
                    <span class="text-nama">{{ $petani->name }}</span>
                    <x-status :status="$kelompok" class="self-center justify-self-end" />
                    <span class="text-redup">{{ $petani->profilPetani?->desa ?? 'Profil belum diisi' }}</span>
                    <span class="text-right text-redup">{{ $petani->profilPetani?->tanaman_utama }}</span>
                </a>
            @empty
                <p class="px-4 py-7 text-redup">{{ $cari !== '' ? 'Tidak ada petani yang cocok dengan pencarian ini.' : 'Tidak ada petani di daftar ini.' }}</p>
            @endforelse

            <x-halaman :$daftar class="px-4" />
        </x-kotak>

        <section id="rincian" class="min-w-0 flex-[1_1_400px] scroll-mt-4 overflow-hidden rounded-kotak bg-white max-laptop:basis-full">
            @if ($dipilih)
                @php($profil = $dipilih->profilPetani)
                @if ($profil)
                    <img src="{{ Storage::disk('public')->url($profil->foto_lahan) }}" alt="Foto lahan {{ $dipilih->name }}" class="aspect-4/3 w-full object-cover">
                @endif
                <div class="px-5 pt-[26px] pb-[30px] laptop:px-[30px]">
                    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                        <h2 class="text-judul-popup">{{ $dipilih->name }}</h2>
                        <x-status :status="KelompokPetani::dari($dipilih)" />
                    </div>

                    <x-rincian class="mt-[18px] mb-6">
                        <dt>Nomor HP</dt><dd>{{ NomorHp::tulis($dipilih->no_hp) }}</dd>
                        <dt>Email</dt><dd>{{ $dipilih->email }}</dd>
                        @if ($profil)
                            <dt>Lokasi lahan</dt><dd>{{ $profil->desa }}</dd>
                            <dt>Luas</dt><dd>{{ Format::hektare($profil->luas_lahan) }}</dd>
                            <dt>Tanaman</dt><dd>{{ $profil->tanaman_utama }}</dd>
                            <dt>Rekening</dt><dd>{{ $profil->bank }}, {{ $profil->no_rekening }}</dd>
                        @endif
                        <dt>Daftar</dt><dd>{{ Format::tanggalPendek($dipilih->created_at) }}, lewat {{ $dipilih->google_id ? 'Google' : 'email' }}</dd>
                        <dt>Pesanan jalan</dt><dd>{{ $dipilih->pesanan_jalan ? $dipilih->pesanan_jalan.' pesanan' : 'Belum ada' }}</dd>
                    </x-rincian>

                    @switch(KelompokPetani::dari($dipilih))
                        @case(KelompokPetani::Menunggu)
                        @case(KelompokPetani::Ditolak)
                            @if ($profil->alasan_ditolak)
                                <p class="mb-4">Alasan ditolak: {{ $profil->alasan_ditolak }}</p>
                            @endif
                            <div class="flex flex-wrap gap-2.5">
                                <form method="POST" action="{{ route('admin.petani.setujui', $dipilih) }}">
                                    @csrf
                                    <input type="hidden" name="versi" value="{{ $profil->versi() }}">
                                    <x-tombol>Setujui petani</x-tombol>
                                </form>
                                @unless ($profil->alasan_ditolak)
                                    <x-tombol type="button" jenis="kedua" data-buka-popup="popup-tolak">Tolak</x-tombol>
                                @endunless
                            </div>
                            <x-popup id="popup-tolak" judul="Tolak {{ $dipilih->name }}?" :buka="$errors->has('alasan_ditolak')">
                                <form method="POST" action="{{ route('admin.petani.tolak', $dipilih) }}" novalidate>
                                    @csrf
                                    <input type="hidden" name="versi" value="{{ $profil->versi() }}">
                                    <x-isian nama="alasan_ditolak" label="Alasan" tipe="textarea" keterangan="Petani membaca alasan ini, lalu bisa memperbaiki datanya." maxlength="500" />
                                    <div class="mt-6 flex flex-wrap gap-3">
                                        <x-tombol jenis="hapus">Tolak pendaftaran</x-tombol>
                                        <x-tombol type="button" jenis="kedua" data-tutup-popup>Tidak jadi</x-tombol>
                                    </div>
                                </form>
                            </x-popup>
                            @break
                        @case(KelompokPetani::Aktif)
                            <x-tombol type="button" jenis="kedua" data-buka-popup="popup-nonaktif">Nonaktifkan</x-tombol>
                            <x-popup id="popup-nonaktif" judul="Nonaktifkan {{ $dipilih->name }}?">
                                <p>Akunnya langsung keluar dan tidak bisa masuk lagi. Pesanan yang berjalan tetap harus diselesaikan.</p>
                                <form method="POST" action="{{ route('admin.petani.nonaktifkan', $dipilih) }}" class="mt-6 flex flex-wrap gap-3">
                                    @csrf
                                    <x-tombol jenis="hapus">Nonaktifkan sekarang</x-tombol>
                                    <x-tombol type="button" jenis="kedua" data-tutup-popup>Tidak jadi</x-tombol>
                                </form>
                            </x-popup>
                            @break
                        @case(KelompokPetani::Nonaktif)
                            <form method="POST" action="{{ route('admin.petani.aktifkan', $dipilih) }}">
                                @csrf
                                <x-tombol>Aktifkan lagi</x-tombol>
                            </form>
                            @break
                        @case(KelompokPetani::BelumLengkap)
                            <p class="text-redup">Belum bisa diperiksa, karena petani ini belum mengirim profilnya.</p>
                    @endswitch
                </div>
            @else
                <div class="px-5 py-[22px] laptop:px-[30px]"><x-kosong judul="Pilih petani">Rincian dan tombol persetujuannya muncul di sini.</x-kosong></div>
            @endif
        </section>
    </div>
</x-layout.dashboard>
