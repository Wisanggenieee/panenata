<x-layout.dashboard judul="Contoh dashboard" keterangan="Menunya mengikuti peran akun" :$pengguna :hitungan="['admin.petani' => 3, 'pembeli.pesanan' => 2, 'petani.ringkasan' => 1]">
    <x-slot:aksi><x-tombol jenis="kedua" :href="route('komponen.index')">Kembali ke komponen</x-tombol></x-slot:aksi>

    <x-pesan>Data disimpan.</x-pesan>

    <x-kotak judul="Isi halaman">
        <p>Bagian ini diisi mulai tugas berikutnya.</p>
    </x-kotak>
</x-layout.dashboard>
