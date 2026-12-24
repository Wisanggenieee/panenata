<x-layout.publik judul="Komponen">
    <h1 class="text-judul">Komponen</h1>
    <p class="mt-1.5 text-redup">Contoh semua bagian tampilan. Halaman ini hanya terbuka di laptop pengembang.</p>

    <div class="mt-7 grid gap-6 laptop:mt-9 laptop:grid-cols-2">
        <x-kotak judul="Tombol">
            <div class="flex flex-wrap items-center gap-3">
                <x-tombol type="button">Kunci pembagian</x-tombol>
                <x-tombol type="button" jenis="kedua">Cari panen lain</x-tombol>
                <x-tombol type="button" jenis="ringan">Batalkan pesanan</x-tombol>
                <x-tombol type="button" jenis="hapus" data-buka-popup="contoh-hapus">Hapus panen</x-tombol>
                <x-tombol type="button" disabled>Terkunci</x-tombol>
            </div>
            <p class="mt-4 text-redup">Tombol merah membuka popup. Tutup dengan Esc, tanda silang, atau klik di luar.</p>
        </x-kotak>

        <x-kotak judul="Label status">
            <div class="flex flex-wrap gap-2.5">
                @foreach (App\Enums\StatusPanen::cases() as $status)
                    <x-status :$status />
                @endforeach
            </div>
            <div class="mt-4 flex flex-wrap gap-2.5 border-t border-garis-halus pt-4">
                @foreach (App\Enums\StatusPesanan::cases() as $status)
                    <x-status :$status />
                @endforeach
                <x-status warna="abu">Disembunyikan</x-status>
            </div>
        </x-kotak>

        <x-kotak judul="Isian">
            <form method="GET" action="{{ route('komponen.index') }}" class="flex flex-col gap-4">
                <x-isian nama="nama" label="Nama hasil panen" keterangan="Contoh: Cabai Merah Keriting" />
                <x-isian nama="harga" label="Harga per kg" tipe="number" nilai="0" salah="Harga harus lebih dari Rp0. Tulis angkanya saja, contoh 20000." />
                <x-isian nama="urut" label="Urutkan" tipe="select">
                    <option>Panen terdekat</option>
                    <option>Harga termurah</option>
                </x-isian>
                <x-isian nama="alasan" label="Alasan batal" tipe="textarea" />
                <div><x-tombol>Kirim contoh</x-tombol></div>
            </form>
        </x-kotak>

        <div class="flex min-w-0 flex-col gap-6">
            <x-kotak judul="Batang kuota" warna="hijau">
                <div class="flex flex-col gap-5">
                    <x-batang-kuota dipesan="95" perkiraan="150" />
                    <x-batang-kuota dipesan="120" perkiraan="100" />
                    <x-batang-kuota dipesan="0" perkiraan="60.5" />
                </div>
            </x-kotak>

            <x-kotak judul="Pesan">
                <div class="flex flex-col gap-3">
                    <x-pesan>Panen disimpan. Pembeli sudah bisa memesan.</x-pesan>
                    <x-pesan jenis="salah">Foto gagal diunggah. Pilih foto di bawah 5 MB.</x-pesan>
                </div>
            </x-kotak>

            <x-kotak>
                <x-kosong judul="Belum ada panen yang cocok">
                    Coba nama lain, atau lihat semua panen yang dibuka.
                    <x-slot:aksi><x-tombol type="button">Hapus pencarian</x-tombol></x-slot:aksi>
                </x-kosong>
            </x-kotak>
        </div>

        <x-kotak judul="Tabel" class="laptop:col-span-2">
            <x-tabel>
                <x-slot:kepala>
                    <th scope="col">Pembeli</th>
                    <th scope="col" class="kiri">Untuk</th>
                    <th scope="col">Jumlah</th>
                    <th scope="col">Status</th>
                </x-slot:kepala>
                @foreach ([['Pak Joko', 'DP jagung', 42000, 'Diterima'], ['Warung Sari', 'DP tomat', 54000, 'Menunggu'], ['Pak Dedi', 'DP tomat', 27000, 'Kedaluwarsa']] as [$nama, $untuk, $jumlah, $status])
                    <tr>
                        <th scope="row">{{ $nama }}</th>
                        <td class="kiri" data-label="Untuk">{{ $untuk }}</td>
                        <td data-label="Jumlah">{{ App\Support\Format::rupiah($jumlah) }}</td>
                        <td data-label="Status"><x-status :status="constant('App\Enums\StatusPembayaran::'.$status)" /></td>
                    </tr>
                @endforeach
            </x-tabel>
        </x-kotak>
    </div>

    <h2 class="mt-12 mb-5 text-judul-popup">Kartu panen</h2>
    <div class="grid gap-5 sm:grid-cols-2 laptop:grid-cols-4 laptop:gap-6">
        @foreach ($daftarPanen as $isi)
            <x-kartu-panen :panen="$isi['panen']" :dipesan="$isi['dipesan']" href="#" />
        @endforeach
    </div>

    <h2 class="mt-12 mb-5 text-judul-popup">Halaman lain</h2>
    <div class="flex flex-wrap gap-3">
        @foreach (App\Enums\Peran::cases() as $peran)
            <x-tombol jenis="kedua" :href="route('komponen.dashboard', $peran)">Dashboard {{ strtolower($peran->label()) }}</x-tombol>
        @endforeach
        @foreach ([403, 404, 419, 429, 500] as $kode)
            <x-tombol jenis="ringan" :href="route('komponen.galat', $kode)">Galat {{ $kode }}</x-tombol>
        @endforeach
    </div>

    <x-popup id="contoh-hapus" judul="Hapus Jagung Manis?">
        <p>Belum ada yang memesan. Panen ini hilang dari Beranda.</p>
        <div class="mt-6 flex flex-wrap gap-3">
            <x-tombol type="button" jenis="hapus" data-tutup-popup>Hapus panen</x-tombol>
            <x-tombol type="button" jenis="kedua" data-tutup-popup>Tidak jadi</x-tombol>
        </div>
    </x-popup>
</x-layout.publik>
