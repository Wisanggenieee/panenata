@props(['id', 'judul'])

{{-- Dibuka oleh tombol dengan data-buka-popup="id". Ditutup dengan Esc, tombol silang, atau klik di luar. --}}
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-judul" {{ $attributes->class('m-auto w-[calc(100%-40px)] max-w-lg rounded-kotak bg-white p-0 text-zaitun-tua backdrop:bg-zaitun-tua/75') }}>
    <div class="p-5 laptop:p-8">
        <div class="mb-3 flex items-start justify-between gap-4">
            <h2 id="{{ $id }}-judul" class="text-judul-popup">{{ $judul }}</h2>
            <button type="button" data-tutup-popup aria-label="Tutup" class="-mt-1.5 -mr-2 grid size-12 shrink-0 cursor-pointer place-items-center rounded-full hover:bg-krem">
                <x-ikon nama="tutup" />
            </button>
        </div>

        {{ $slot }}
    </div>
</dialog>
