@php
    use App\Enums\StatusPembayaran;
    use App\Support\Format;

    $menunggu = (int) $pesanan->pengembalian->where('status', StatusPembayaran::Menunggu)->sum('jumlah');
    $sudah = (int) $pesanan->pengembalian->where('status', StatusPembayaran::Dikembalikan)->sum('jumlah');
    $tujuan = $pesanan->rekening_kembali ? $pesanan->bank_kembali.' akhiran '.substr($pesanan->rekening_kembali, -4) : null;
    $kantong = 'rekening'.$pesanan->id;
@endphp

<div class="mt-4 rounded-foto bg-krem px-[18px] py-4" x-data="{ ubah: {{ $tujuan === null || $errors->hasBag($kantong) ? 'true' : 'false' }} }">
    @if ($sudah)
        <p>{{ Format::rupiah($sudah) }} sudah dikembalikan ke {{ $tujuan }}.</p>
    @endif
    @if ($menunggu)
        <p class="font-medium">{{ Format::rupiah($menunggu) }} akan dikembalikan ke kamu.</p>
        @if ($tujuan)
            <div x-show="! ubah">
                <p class="mt-1.5">Tujuan: {{ $tujuan }}. Tunggu admin mentransfer.</p>
                <x-tombol type="button" jenis="ringan" x-on:click="ubah = true" class="-ml-2">Ubah rekening</x-tombol>
            </div>
        @endif
        <form method="POST" action="{{ route('pembeli.pesanan.rekening', $pesanan) }}" novalidate x-show="ubah" @if ($tujuan && ! $errors->hasBag($kantong)) x-cloak @endif class="mt-3">
            @csrf
            <div class="mb-4 flex flex-wrap gap-4">
                <x-isian nama="bank_kembali" :id="'bank-'.$pesanan->id" :$kantong label="Bank atau e-wallet" :nilai="$pesanan->bank_kembali" maxlength="50" placeholder="Contoh: BRI" class="flex-[1_1_170px]" />
                <x-isian nama="rekening_kembali" :id="'rekening-'.$pesanan->id" :$kantong label="Nomor rekening" :nilai="$pesanan->rekening_kembali" inputmode="numeric" maxlength="40" class="flex-[1_1_170px]" />
            </div>
            <x-tombol>Kirim rekening</x-tombol>
        </form>
    @endif
</div>
