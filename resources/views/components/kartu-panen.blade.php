@props(['panen', 'href', 'dipesan' => 0, 'desa' => null])

{{-- Muat relasi petani di controller, supaya database tidak ditanya sekali untuk tiap kartu. --}}
<a href="{{ $href }}" {{ $attributes->class('kartu-panen relative isolate block h-[484px] min-w-0 overflow-hidden rounded-kartu bg-pucuk text-zaitun-tua laptop:h-[446px]') }}>
    <div class="foto absolute inset-x-0 top-0 h-3/5 laptop:h-2/3">
        <img data-kartu="foto" src="{{ $panen->urlFoto()[0] ?? '' }}" alt="{{ $panen->nama }}" loading="lazy" class="size-full object-cover">
    </div>

    <span class="absolute top-3.5 left-3.5 rounded-full bg-white px-3 py-[5px] text-label font-medium">Panen <span data-kartu="tanggal">{{ $panen->tanggal_panen ? App\Support\Format::tanggalPendek($panen->tanggal_panen) : '-' }}</span></span>
    <span class="panah absolute top-3 right-3 grid size-9 place-items-center rounded-full bg-zaitun-tua text-krem"><x-ikon nama="panah" ukuran="18" /></span>

    <div class="absolute inset-x-2 bottom-2 rounded-[18px] bg-white px-[18px] pt-4 pb-[18px]">
        <h3 data-kartu="nama" class="text-nama">{{ $panen->nama }}</h3>
        <p class="truncate text-redup">{{ $panen->petani->name }}{{ $desa ? ", $desa" : '' }}</p>
        <p class="angka mt-2 text-angka"><span class="mr-1 align-[.34em] text-label font-medium tracking-normal text-redup">Rp</span><span data-kartu="harga">{{ Str::after(App\Support\Format::rupiah($panen->harga ?? 0), 'Rp') }}</span><span class="ml-1 text-label font-medium tracking-normal text-redup">/kg</span></p>
        <x-batang-kuota :$dipesan :perkiraan="$panen->perkiraan_kg" class="mt-3.5" />
        <div class="aksi">
            <div class="overflow-hidden">
                <span class="mt-3.5 flex h-12 items-center justify-center rounded-full bg-zaitun-tua font-medium text-krem">Pesan panen</span>
            </div>
        </div>
    </div>
</a>
