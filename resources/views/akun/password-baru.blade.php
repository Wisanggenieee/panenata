<x-layout.publik judul="Password baru">
    <x-kotak class="mx-auto max-w-[480px]">
        <h1 class="text-judul-popup">Buat password baru</h1>
        <p class="mt-1.5 mb-6 text-redup">Untuk {{ $email }}</p>
        @error('token')
            <x-pesan jenis="salah" class="mb-4">{{ $message }}</x-pesan>
            <p class="mb-4"><a href="{{ route('password.lupa') }}" class="underline underline-offset-4">Minta tautan baru</a></p>
        @enderror
        <form method="POST" action="{{ route('password.update') }}" novalidate class="flex flex-col gap-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="email" value="{{ $email }}">
            <x-isian nama="password" label="Password baru" tipe="password" keterangan="Minimal 8 karakter" autocomplete="new-password" />
            <x-tombol class="mt-1 text-isi-besar">Simpan password</x-tombol>
        </form>
    </x-kotak>
</x-layout.publik>
