{{-- Kotak pembayaran untuk satu pesanan yang masih harus dibayar. --}}
@php
    use App\Enums\StatusPesanan;
    use App\Support\Format;

    $dp = $pesanan->status === StatusPesanan::MenungguDp;
@endphp

<h2 class="text-judul-kotak">{{ $dp ? 'DP' : 'Pelunasan' }} {{ $pesanan->panen->nama }}</h2>
<p class="angka mt-2.5 text-angka-besar"><span class="mr-1.5 align-[.34em] text-[20px] font-medium tracking-normal text-redup">Rp</span>{{ Str::after(Format::rupiah($pesanan->tagihan()), 'Rp') }}</p>
<dl class="angka my-5 flex flex-col gap-2 [&_dd]:text-right [&_dt]:text-redup [&>div]:flex [&>div]:justify-between [&>div]:gap-4">
    <div><dt>Harga {{ Format::kg($pesanan->jatah_kg ?? $pesanan->jumlah_kg) }}</dt><dd>{{ Format::rupiah($pesanan->total()) }}</dd></div>
    @if ($dp)
        <div><dt>DP dibayar sekarang</dt><dd>30%</dd></div>
    @else
        <div><dt>DP sudah dibayar</dt><dd>{{ Format::rupiah(-$pesanan->dp()) }}</dd></div>
    @endif
    <div><dt>Kode</dt><dd>{{ $pesanan->kode }}</dd></div>
    <div><dt>Bayar sebelum</dt><dd>{{ Format::tanggalJam($pesanan->batas_bayar) }}</dd></div>
</dl>
<form method="POST" action="{{ route('pembeli.pesanan.bayar', $pesanan) }}">
    @csrf
    <x-tombol class="w-full">Bayar lewat QRIS</x-tombol>
</form>
<form method="POST" action="{{ route('pembeli.pesanan.cek', $pesanan) }}" class="mt-2.5">
    @csrf
    <x-tombol jenis="kedua" class="w-full">Cek status pembayaran</x-tombol>
</form>
<p class="mt-3 text-redup">Pembayaran diproses oleh Midtrans dalam mode uji coba. Bayar lewat simulator, jangan pakai e-wallet asli.</p>
