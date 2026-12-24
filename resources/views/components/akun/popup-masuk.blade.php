@props(['buka' => false])

<x-popup id="popup-masuk" judul="Masuk ke Panenata" keterangan="Lanjutkan pesanan dan panenmu." foto="aset/foto/masuk.webp" :$buka>
    @if ($buka && session('terkirim'))
        <x-pesan class="mb-4">{{ session('terkirim') }}</x-pesan>
    @endif
    <form method="POST" action="{{ route('masuk') }}" novalidate class="flex flex-col gap-4">
        @csrf
        <x-isian id="masuk-email" nama="email" label="Email" tipe="email" kantong="masuk" autocomplete="email" />
        <x-isian id="masuk-password" nama="password" label="Password" tipe="password" kantong="masuk" autocomplete="current-password" />
        <a href="{{ route('password.lupa') }}" data-buka-popup="popup-lupa" class="-mt-2 inline-flex min-h-11 items-center self-start text-daun-tua underline underline-offset-4">Lupa password?</a>
        <x-tombol class="mt-1 text-isi-besar">Masuk</x-tombol>
    </form>
    <x-akun.tombol-google>Masuk dengan Google</x-akun.tombol-google>
    <p class="mt-3.5 text-center text-redup">Belum punya akun? <a href="{{ route('daftar') }}" data-buka-popup="popup-daftar" class="inline-flex min-h-11 items-center font-semibold text-daun-tua underline underline-offset-4">Daftar</a></p>
</x-popup>
