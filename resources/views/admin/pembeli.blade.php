@php
    use App\Enums\KelompokPembeli;
    use App\Support\Format;
    use App\Support\NomorHp;
@endphp

<x-layout.dashboard judul="Pembeli" :keterangan="$jumlah['aktif'].' aktif, '.$jumlah['nonaktif'].' nonaktif'">
    <x-slot:aksi>
        <form method="GET" action="{{ route('admin.pembeli') }}" role="search" class="w-full max-w-[300px]">
            <input type="hidden" name="kelompok" value="{{ $kelompok->value }}">
            <x-isian nama="cari" label="Cari nama atau nomor HP" tipe="search" :nilai="$cari" />
        </form>
    </x-slot:aksi>

    <div class="flex flex-wrap items-start gap-6">
        <x-kotak class="flex-[1_1_480px] px-3.5! max-laptop:basis-full">
            <nav aria-label="Kelompok pembeli" class="flex flex-wrap gap-x-6 border-b border-garis-halus px-4 max-laptop:gap-x-4 max-laptop:px-0.5">
                @foreach (KelompokPembeli::cases() as $k)
                    <x-tab :href="route('admin.pembeli', array_filter(['kelompok' => $k->value, 'cari' => $cari]))" :aktif="$k === $kelompok">{{ $k->label() }} ({{ $jumlah[$k->value] }})</x-tab>
                @endforeach
            </nav>

            @forelse ($daftar as $pembeli)
                @php($terpilih = $pembeli->is($dipilih))
                <a href="{{ route('admin.pembeli', array_filter(['kelompok' => $kelompok->value, 'cari' => $cari, 'page' => $daftar->currentPage() > 1 ? $daftar->currentPage() : null, 'pilih' => $pembeli->id])) }}#rincian" @if ($terpilih) aria-current="true" @endif @class(['grid grid-cols-[minmax(0,1fr)_auto] gap-x-[18px] gap-y-1 px-4 py-[15px]', 'rounded-isian bg-hijau-pucat' => $terpilih, 'border-b border-garis-halus hover:bg-krem/50' => ! $terpilih])>
                    <span class="text-nama">{{ $pembeli->name }}</span>
                    <span class="angka text-right font-medium">{{ Format::rupiah((int) $pembeli->belanja) }}</span>
                    <span class="text-redup">{{ NomorHp::tulis($pembeli->no_hp) }}</span>
                    <span class="text-right text-redup">{{ $pembeli->pesanan_count ? $pembeli->pesanan_count.' pesanan' : 'Belum pesan' }}</span>
                </a>
            @empty
                <p class="px-4 py-7 text-redup">{{ $cari !== '' ? 'Tidak ada pembeli yang cocok dengan pencarian ini.' : 'Tidak ada pembeli di sini.' }}</p>
            @endforelse

            <x-halaman :$daftar class="px-4" />
        </x-kotak>

        <section id="rincian" class="min-w-0 flex-[1_1_400px] scroll-mt-4 rounded-kotak bg-white px-5 pt-[26px] pb-[30px] max-laptop:basis-full laptop:px-[30px]">
            @if ($dipilih)
                <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                    <h2 class="text-judul-popup">{{ $dipilih->name }}</h2>
                    <x-status :status="KelompokPembeli::dari($dipilih)" />
                </div>

                <x-rincian class="mt-[18px] mb-6">
                    <dt>Nomor HP</dt><dd>{{ NomorHp::tulis($dipilih->no_hp) }}</dd>
                    <dt>Email</dt><dd>{{ $dipilih->email }}</dd>
                    <dt>Daftar</dt><dd>{{ Format::tanggalPendek($dipilih->created_at) }}</dd>
                    <dt>Google</dt><dd>{{ $dipilih->google_id ? 'Tersambung' : 'Tidak tersambung' }}</dd>
                    <dt>Pesanan</dt><dd>{{ $dipilih->pesanan_count ? $dipilih->pesanan_count.' pesanan' : 'Belum pesan' }}</dd>
                    <dt>Sudah dibayar</dt><dd>{{ Format::rupiah((int) $dipilih->belanja) }}</dd>
                </x-rincian>

                <x-admin.kelola-akun :akun="$dipilih" keterangan="Akunnya langsung keluar dan tidak bisa memesan lagi. Pesanan yang sudah dibayar tetap jalan." />
            @else
                <x-kosong judul="Pilih pembeli">Rincian dan tombolnya muncul di sini.</x-kosong>
            @endif
        </section>
    </div>
</x-layout.dashboard>
