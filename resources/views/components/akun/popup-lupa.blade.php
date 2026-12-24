@props(['buka' => false])

<x-popup id="popup-lupa" judul="Lupa password" keterangan="Kami kirim tautan untuk membuat password baru." foto="aset/foto/masuk.webp" :$buka>
    @if ($buka && session('terkirim'))
        <x-pesan class="mb-4">{{ session('terkirim') }}</x-pesan>
    @endif
    <form method="POST" action="{{ route('password.lupa') }}" novalidate class="flex flex-col gap-4">
        @csrf
        <x-isian id="lupa-email" nama="email" label="Email" tipe="email" kantong="lupa" autocomplete="email" />
        <x-tombol class="mt-1 text-isi-besar">Kirim tautan</x-tombol>
    </form>
    <p class="mt-3.5 text-center text-redup">Sudah ingat? <a href="{{ route('masuk') }}" data-buka-popup="popup-masuk" class="inline-flex min-h-11 items-center font-semibold text-daun-tua underline underline-offset-4">Masuk</a></p>
</x-popup>
