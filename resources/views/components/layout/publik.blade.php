@props(['judul', 'popup' => null, 'penuh' => false])

{{-- popup: "masuk", "daftar", atau "lupa", untuk langsung membuka popupnya.
    penuh: isi halaman selebar layar dan naik ke belakang menu, dipakai Beranda. --}}

@php
    $pengguna = auth()->user();
    // Tujuan pertama di menu dashboard tiap peran juga menjadi tautan di menu atas.
    $utama = $pengguna ? App\Support\Menu::untuk($pengguna->peran)[0] : null;

    $tautan = $utama
        ? [['label' => $utama['label'], 'alamat' => App\Support\Menu::alamat($utama['rute'])]]
        : [
            ['label' => 'Panen dibuka', 'alamat' => url('/#panen')],
            ['label' => 'Cara pesan', 'alamat' => url('/#cara')],
            ['label' => 'Jual hasil panen', 'alamat' => route('daftar'), 'popup' => 'popup-daftar', 'peran' => 'petani'],
        ];
@endphp

<x-layout.dasar :$judul>
    <div class="flex min-h-dvh flex-col">
        <header x-data="{ buka: false }" x-on:keydown.escape="buka = false" class="sticky top-3 z-20 mx-3 mt-3 laptop:top-4 laptop:mx-6 laptop:mt-4">
            <div class="flex h-16 items-center justify-between gap-6 rounded-full bg-zaitun-tua pr-2 pl-[22px] text-krem laptop:h-[68px] laptop:pr-2.5 laptop:pl-7">
                <a href="{{ route('beranda') }}" aria-label="Beranda Panenata" class="inline-flex min-h-12 items-center">
                    <img src="{{ asset('aset/logo/panenata-di-hijau.svg') }}" alt="" width="150" height="32" class="hidden laptop:block">
                    <img src="{{ asset('aset/logo/nn-di-hijau.svg') }}" alt="" width="34" height="40" class="laptop:hidden">
                </a>

                <nav aria-label="Menu utama" class="hidden items-center gap-1.5 laptop:flex">
                    @foreach ($tautan as $item)
                        <a href="{{ $item['alamat'] }}" @isset($item['popup']) data-buka-popup="{{ $item['popup'] }}" data-peran="{{ $item['peran'] }}" @endisset class="rounded-full px-[18px] py-3 whitespace-nowrap hover:bg-daun-tua">{{ $item['label'] }}</a>
                    @endforeach
                    @guest
                        <a href="{{ route('masuk') }}" data-buka-popup="popup-masuk" class="ml-2 rounded-full bg-krem px-[26px] py-3 font-medium text-zaitun-tua hover:bg-pucuk">Masuk</a>
                    @endguest
                </nav>

                <button type="button" x-on:click="buka = ! buka" x-bind:aria-expanded="buka" aria-expanded="false" aria-controls="menu-hp" aria-label="Menu" class="grid size-12 cursor-pointer place-items-center rounded-full bg-krem/15 laptop:hidden">
                    <x-ikon nama="menu" ukuran="22" x-show="! buka" />
                    <x-ikon nama="tutup" ukuran="22" x-show="buka" x-cloak />
                </button>
            </div>

            <nav id="menu-hp" aria-label="Menu utama" x-show="buka" x-cloak x-on:click="buka = false" class="absolute inset-x-0 top-20 rounded-kartu bg-zaitun-tua px-6 py-2 text-isi-besar text-krem laptop:hidden">
                @foreach ($tautan as $item)
                    <a href="{{ $item['alamat'] }}" @isset($item['popup']) data-buka-popup="{{ $item['popup'] }}" data-peran="{{ $item['peran'] }}" @endisset class="block border-b border-daun-tua py-[15px] last:border-0">{{ $item['label'] }}</a>
                @endforeach
                @guest
                    <a href="{{ route('masuk') }}" data-buka-popup="popup-masuk" class="block py-[15px]">Masuk</a>
                @endguest
            </nav>
        </header>

        <main id="isi" @class(['grow', '-mt-[76px] laptop:-mt-[84px]' => $penuh, 'mx-auto w-full max-w-[1344px] px-5 pt-7 pb-12 laptop:px-12 laptop:pt-11 laptop:pb-[72px]' => ! $penuh])>
            {{ $slot }}
        </main>

        <footer @class(['relative z-2 px-5 py-6 text-teks-menu laptop:px-12', 'bg-tanah text-isi-besar' => $penuh, 'bg-zaitun-tua' => ! $penuh])>
            {{ $kaki ?? '' }}
            &copy; {{ now()->year }} Panenata. Dibuat oleh Wisanggeni C Manggalar. Hak cipta dilindungi.
        </footer>
    </div>

    @guest
        <x-akun.popup-masuk :buka="$popup === 'masuk'" />
        <x-akun.popup-daftar :buka="$popup === 'daftar'" />
        <x-akun.popup-lupa :buka="$popup === 'lupa'" />
    @endguest
</x-layout.dasar>
