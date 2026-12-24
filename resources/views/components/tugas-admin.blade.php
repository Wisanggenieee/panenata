@props(['judul', 'href', 'tombol'])

{{-- Satu baris di daftar "perlu diurus". Isi slot dengan keterangannya. --}}
<li class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2.5 border-t border-garis-pucat py-5 first:border-t-0">
    <div class="min-w-0 flex-[1_1_260px]">
        <p class="text-nama">{{ $judul }}</p>
        <p class="text-redup">{{ $slot }}</p>
    </div>
    <x-tombol :$href>{{ $tombol }}</x-tombol>
</li>
