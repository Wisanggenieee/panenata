@props(['judul', 'keterangan' => null, 'pengguna' => auth()->user(), 'hitungan' => null])

@php($hitungan ??= App\Support\Menu::hitungan($pengguna))

{{-- hitungan: angka kecil di menu, contoh ['admin.petani' => 3]. Slot aksi: tombol di kanan judul. --}}
<x-layout.dasar :$judul>
    <div class="laptop:flex">
        <aside x-data="{ buka: false }" x-on:keydown.escape="buka = false" class="bg-zaitun-tua text-krem print:hidden laptop:w-[264px] laptop:shrink-0">
            <div class="flex flex-col laptop:sticky laptop:top-0 laptop:h-dvh laptop:gap-[34px] laptop:overflow-y-auto laptop:px-4 laptop:pt-[30px] laptop:pb-6">
                <div class="flex items-center justify-between px-5 py-3 laptop:px-3.5 laptop:py-0">
                    <a href="{{ route('beranda') }}" aria-label="Beranda Panenata">
                        <img src="{{ asset('aset/logo/panenata-di-hijau.svg') }}" alt="" width="150" height="32" class="hidden laptop:block">
                        <img src="{{ asset('aset/logo/nn-di-hijau.svg') }}" alt="" width="34" height="40" class="laptop:hidden">
                    </a>
                    <button type="button" x-on:click="buka = ! buka" x-bind:aria-expanded="buka" aria-expanded="false" aria-controls="menu-dashboard" aria-label="Menu" class="grid size-12 cursor-pointer place-items-center rounded-full bg-krem/15 laptop:hidden">
                        <x-ikon nama="menu" ukuran="22" x-show="! buka" />
                        <x-ikon nama="tutup" ukuran="22" x-show="buka" x-cloak />
                    </button>
                </div>

                <div id="menu-dashboard" x-bind:class="{ 'max-laptop:hidden': ! buka }" class="flex grow flex-col px-5 pt-2.5 pb-5 max-laptop:hidden laptop:p-0">
                    <nav aria-label="Menu {{ strtolower($pengguna->peran->label()) }}" class="flex grow flex-col gap-0.5">
                        @foreach (App\Support\Menu::untuk($pengguna->peran) as $item)
                            @php($aktif = request()->routeIs($item['rute'], $item['rute'].'.*'))
                            <a href="{{ App\Support\Menu::alamat($item['rute']) }}" @if ($aktif) aria-current="page" @endif @class(['flex min-h-12 items-center gap-[13px] rounded-isian px-3.5 font-medium laptop:min-h-[46px]', 'bg-daun-tua text-white' => $aktif, 'text-teks-menu hover:bg-krem/5 hover:text-white' => ! $aktif])>
                                <x-ikon :nama="$item['ikon']" />
                                <span>{{ $item['label'] }}</span>
                                @if ($hitungan[$item['rute']] ?? 0)
                                    <span class="ml-auto min-w-6 rounded-full bg-pucuk px-[7px] py-0.5 text-center text-label font-semibold text-zaitun-tua">{{ $hitungan[$item['rute']] }}</span>
                                @endif
                            </a>
                        @endforeach
                    </nav>

                    <div class="mt-3 border-t border-daun-tua px-3.5 pt-[18px]">
                        <p class="font-semibold">{{ $pengguna->name }}</p>
                        <p class="text-teks-menu">{{ $pengguna->peran === App\Enums\Peran::Admin ? 'Pengelola Panenata' : $pengguna->peran->label() }}</p>
                        <form method="POST" action="{{ route('keluar') }}">
                            @csrf
                            <button class="min-h-12 cursor-pointer underline underline-offset-4">Keluar</button>
                        </form>
                    </div>
                </div>
            </div>
        </aside>

        <main id="isi" class="flex min-w-0 grow flex-col gap-7 px-5 pt-7 pb-12 laptop:gap-9 laptop:px-12 laptop:pt-10 laptop:pb-14">
            {{-- Slot kepala menggantikan judul biasa, dipakai di Ringkasan petani. --}}
            @isset($kepala)
                {{ $kepala }}
            @else
            <header class="flex flex-wrap items-end print:hidden justify-between gap-x-8 gap-y-[18px]">
                <div>
                    {{ $kembali ?? '' }}
                    <h1 class="text-judul">{{ $judul }}</h1>
                    @if ($keterangan)
                        <p class="mt-1.5 text-redup">{{ $keterangan }}</p>
                    @endif
                </div>
                {{ $aksi ?? '' }}
            </header>
            @endisset

            @session('berhasil')
                <x-pesan>{{ $value }}</x-pesan>
            @endsession
            @session('gagal')
                <x-pesan jenis="salah">{{ $value }}</x-pesan>
            @endsession

            {{ $slot }}
        </main>
    </div>
</x-layout.dasar>
