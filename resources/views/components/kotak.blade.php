@props(['judul' => null, 'warna' => 'putih'])

<section {{ $attributes->class(['min-w-0 rounded-kotak px-5 py-[22px] laptop:px-[30px] laptop:py-7', 'bg-white' => $warna === 'putih', 'bg-hijau-pucat' => $warna === 'hijau']) }}>
    @if ($judul)
        <h2 class="mb-5 text-judul-kotak">{{ $judul }}</h2>
    @endif

    {{ $slot }}
</section>
