{{-- Kotak pembayaran untuk satu pesanan yang masih harus dibayar. --}}
@php
    use App\Enums\StatusPesanan;
    use App\Support\Format;

    $dp = $pesanan->status === StatusPesanan::MenungguDp;
@endphp

<h2 class="text-judul-kotak">{{ $dp ? 'DP' : 'Pelunasan' }} {{ $pesanan->panen->nama }}</h2>
<p class="angka mt-2.5 text-angka-besar"><span class="mr-1.5 align-[.34em] text-[20px] font-medium tracking-normal text-redup">Rp</span>{{ Str::after(Format::rupiah($pesanan->tagihan()), 'Rp') }}</p>
<dl class="angka my-5 grid grid-cols-[1fr_auto] gap-x-4 gap-y-2 [&_dd]:text-right [&_dt]:text-redup">
    <dt>Harga {{ Format::kg($pesanan->jatah_kg ?? $pesanan->jumlah_kg) }}</dt><dd>{{ Format::rupiah($pesanan->total()) }}</dd>
    @if ($dp)
        <dt>DP dibayar sekarang</dt><dd>30%</dd>
    @else
        <dt>DP sudah dibayar</dt><dd>{{ Format::rupiah(-$pesanan->dp()) }}</dd>
    @endif
    <dt>Kode pesanan</dt><dd>{{ $pesanan->kode }}</dd>
    <dt>Batas bayar</dt><dd>{{ Format::tanggalJam($pesanan->batas_bayar) }}</dd>
</dl>
