@props(['buka' => false])

<x-popup id="popup-daftar" judul="Buat akun" keterangan="Pesan panen atau jual hasil lahanmu." foto="aset/foto/masuk.webp" :$buka>
    <form method="POST" action="{{ route('daftar') }}" novalidate class="flex flex-col gap-4">
        @csrf
        <x-isian id="daftar-nama" nama="name" label="Nama lengkap" kantong="daftar" autocomplete="name" />
        <x-isian id="daftar-email" nama="email" label="Email" tipe="email" kantong="daftar" autocomplete="email" />
        <x-isian id="daftar-password" nama="password" label="Password" tipe="password" kantong="daftar" keterangan="Minimal 8 karakter" autocomplete="new-password" />
        <div>
            <label class="flex min-h-11 cursor-pointer items-center gap-3 font-medium">
                <input type="checkbox" name="peran" value="petani" @checked(old('peran') === 'petani') class="size-5 shrink-0 accent-daun-tua">
                Saya petani, mau jual panen
            </label>
            @error('peran', 'daftar')
                <p class="text-bata-tua">{{ $message }}</p>
            @enderror
        </div>
        <x-tombol class="text-isi-besar">Daftar</x-tombol>
    </form>
    <x-akun.tombol-google>Daftar dengan Google</x-akun.tombol-google>
    <p class="mt-3.5 text-center text-redup">Sudah punya akun? <a href="{{ route('masuk') }}" data-buka-popup="popup-masuk" class="inline-flex min-h-11 items-center font-semibold text-daun-tua underline underline-offset-4">Masuk</a></p>
</x-popup>
