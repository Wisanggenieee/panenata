@props(['dipesan', 'perkiraan'])

@php
    // Hanya untuk gambar. Pembagian kuota yang sebenarnya dihitung di app/Services.
    $dipesan = (float) $dipesan;
    $perkiraan = (float) $perkiraan;
    $melebihi = $dipesan > $perkiraan;
    $persen = $perkiraan > 0 ? min(100, $dipesan / $perkiraan * 100) : 0;

    $keterangan = match (true) {
        $dipesan <= 0 => 'Belum dipesan',
        $melebihi => 'Akan dibagi adil',
        default => 'Sisa '.App\Support\Format::kg($perkiraan - $dipesan),
    };
@endphp

<div {{ $attributes }}>
    <div class="h-2 overflow-hidden rounded-full bg-alur">
        <div data-isi-kuota @class(['h-full rounded-full', 'bg-bata' => $melebihi, 'bg-daun-muda' => ! $melebihi]) style="width: {{ round($persen, 1) }}%"></div>
    </div>
    <div class="angka mt-2 flex flex-wrap justify-between gap-x-2.5 text-label">
        <span data-kartu="kuota">{{ Str::before(App\Support\Format::kg($dipesan), "\u{00A0}") }} dari {{ App\Support\Format::kg($perkiraan) }}</span>
        <span @class(['font-medium', 'text-bata-tua' => $melebihi, 'text-redup' => ! $melebihi])>{{ $keterangan }}</span>
    </div>
</div>
