@props(['buka' => false])

<x-popup id="popup-masuk" judul="Masuk ke Panenata" keterangan="Lanjutkan pesanan dan panenmu." foto="aset/foto/masuk.webp" :$buka>
    <form method="POST" action="{{ route('masuk') }}" novalidate class="flex flex-col gap-4">
        @csrf
        <x-isian id="masuk-email" nama="email" label="Email" tipe="email" kantong="masuk" autocomplete="email" />
        <x-isian id="masuk-password" nama="password" label="Password" tipe="password" kantong="masuk" autocomplete="current-password" />
        <x-tombol class="mt-1 text-isi-besar">Masuk</x-tombol>
    </form>
    <p class="mt-3.5 text-center text-redup">Belum punya akun? <a href="{{ route('daftar') }}" data-buka-popup="popup-daftar" class="inline-flex min-h-11 items-center font-semibold text-daun-tua underline underline-offset-4">Daftar</a></p>
</x-popup>
