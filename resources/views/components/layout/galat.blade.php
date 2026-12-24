@props(['kode', 'judul'])

{{-- Sengaja tidak memanggil akun atau database, karena halaman ini juga muncul saat database mati. --}}
<x-layout.dasar :$judul>
    <main id="isi" class="mx-auto flex min-h-dvh max-w-xl flex-col items-start justify-center px-5 py-12">
        <img src="{{ asset('aset/logo/panenata-di-terang.svg') }}" alt="Panenata" width="150" height="32" class="mb-10">
        <h1 class="text-judul">{{ $judul }}</h1>
        <p class="mt-3 text-isi-besar">{{ $slot }}</p>
        <div class="mt-7">
            @isset($aksi)
                {{ $aksi }}
            @else
                <x-tombol href="{{ url('/') }}">Kembali ke Beranda</x-tombol>
            @endisset
        </div>
        <p class="mt-10 text-label text-redup">Kode {{ $kode }}</p>
    </main>
</x-layout.dasar>
