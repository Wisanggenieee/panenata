@php
    use App\Enums\UrutanPanen;
@endphp

<x-layout.publik judul="Cari panen">
    <h1 class="text-judul">Cari panen</h1>

    <form method="GET" action="{{ route('panen.cari') }}" role="search" class="mt-[26px]">
        <div class="flex flex-wrap items-end gap-4">
            <x-isian nama="cari" label="Hasil panen, petani, atau desa" tipe="search" :nilai="$cari" maxlength="100" class="flex-[3_1_300px]" />
            <x-isian nama="urut" label="Urutkan" tipe="select" onchange="this.form.requestSubmit()" class="flex-[1_1_210px]">
                @foreach (UrutanPanen::cases() as $pilihan)
                    <option value="{{ $pilihan->value }}" @selected($pilihan === $urut)>{{ $pilihan->label() }}</option>
                @endforeach
            </x-isian>
            <x-tombol class="max-sm:w-full">Cari</x-tombol>
        </div>
        <label class="mt-3.5 inline-flex min-h-11 cursor-pointer items-center gap-3">
            <input type="checkbox" name="cukup" value="1" @checked($cukup) onchange="this.form.requestSubmit()" class="size-[22px] shrink-0 accent-zaitun-tua">
            Hanya yang belum melebihi perkiraan
        </label>
    </form>

    <p role="status" class="mt-3 mb-6 text-redup">{{ $daftar->total() }} panen dibuka</p>

    @if ($daftar->isEmpty())
        <div class="pt-5 pb-[60px]">
            <h2 class="text-judul-kotak">{{ $cari !== '' || $cukup ? 'Belum ada panen yang cocok' : 'Belum ada panen yang dibuka' }}</h2>
            <p class="mt-2 mb-4">{{ $cari !== '' || $cukup ? 'Coba nama lain, atau lihat semua panen yang dibuka.' : 'Panen baru muncul di sini begitu petani membukanya.' }}</p>
            @if ($cari !== '' || $cukup)
                <x-tombol :href="route('panen.cari')">Hapus pencarian</x-tombol>
            @endif
        </div>
    @else
        <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,272px),1fr))] gap-5">
            @foreach ($daftar as $panen)
                <x-kartu-panen :$panen :dipesan="$panen->dipesan" :desa="$panen->petani->profilPetani?->desa" :href="route('panen.detail', $panen)" />
            @endforeach
        </div>
        <x-halaman :$daftar />
    @endif
</x-layout.publik>
