@props(['id', 'judul', 'keterangan' => null, 'foto' => null, 'buka' => false])

{{-- Dibuka oleh tombol dengan data-buka-popup="id", atau langsung saat halaman dibuka kalau buka bernilai true.
     Ditutup dengan Esc, tombol silang, atau klik di luar. Popup berfoto menempel di bawah layar pada HP. --}}
<dialog id="{{ $id }}" @if ($buka) data-langsung-buka @endif aria-labelledby="{{ $id }}-judul" {{ $attributes->class(['m-auto w-[calc(100%-40px)] rounded-kotak bg-white p-0 text-zaitun-tua backdrop:bg-zaitun-tua/75', 'max-w-lg' => ! $foto, 'max-w-[480px] max-sm:mb-0 max-sm:w-full max-sm:max-w-none max-sm:rounded-b-none laptop:max-w-[900px]' => $foto]) }}>
    <div class="flex">
        <div @class(['min-w-0 grow', 'p-5 laptop:p-8' => ! $foto, 'px-5 py-6 laptop:px-11 laptop:py-9' => $foto])>
            <div @class(['flex items-start justify-between gap-4', $keterangan ? 'mb-6' : 'mb-3'])>
                <div>
                    <h2 id="{{ $id }}-judul" class="text-judul-popup">{{ $judul }}</h2>
                    @if ($keterangan)
                        <p class="mt-1.5 text-redup">{{ $keterangan }}</p>
                    @endif
                </div>
                <button type="button" data-tutup-popup aria-label="Tutup" class="-mt-1.5 -mr-2 grid size-12 shrink-0 cursor-pointer place-items-center rounded-full hover:bg-krem">
                    <x-ikon nama="tutup" />
                </button>
            </div>

            {{ $slot }}
        </div>

        @if ($foto)
            <div class="relative hidden w-[380px] shrink-0 laptop:block">
                <img src="{{ asset($foto) }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover object-bottom">
            </div>
        @endif
    </div>
</dialog>
