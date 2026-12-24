# Isi folder design

Versi terakhir dari kanvas Panenata, 24 Desember 2026.

| Folder | Isi |
| --- | --- |
| `gambar/` | Tangkapan layar tiap halaman, laptop 1440 px dan HP 390 px. Halaman panjang dipotong dan diberi nomor urut. |
| `kode/` | Kode tiap halaman. Dipakai untuk melihat ukuran, warna, teks, dan cara kerjanya. Tidak bisa dibuka langsung di browser. |
| `aset/` | Foto, awan, dan logo SVG. Sudah disalin ke `public/aset` saat pemasangan. |
| `app.css` | Warna dan huruf untuk Tailwind. Sudah disalin ke `resources/css/app.css`. |

## Cara membaca `kode/`

Mulai dari gambar. Buka kode hanya untuk bagian yang dikerjakan.

- `{{ nama }}` adalah nilai dari `renderVals()` di skrip paling bawah.
- `<sc-for list="{{ items }}" as="p">` sama dengan `@foreach`.
- `<sc-if value="{{ x }}">` sama dengan `@if`.
- `cqw` dan `@container` diganti `vw` dan `laptop:` di Tailwind.
- Isi `const DATA` dan nama orang adalah data contoh. Di web sungguhan datanya dari database.
- Hitungan di skrip hanya untuk peraga. Hitungan yang dipakai ada di server, mengikuti PRD.

## Peta halaman

| Nomor | Halaman | Dikerjakan di tugas |
| --- | --- | --- |
| 00 | Aturan huruf, komponen, warna, logo | 02 |
| 01 | Beranda | 06 |
| 02, 03 | Popup masuk dan daftar, bagian dari Beranda. Kodenya di `01-beranda.html` | 03 |
| 04 | Cari panen | 14 |
| 05 | Detail panen dan pesan | 08 |
| 06 | Pembeli, Pesanan Saya | 09, 11 |
| 07 | Pembeli, Nota | 11 |
| 08 | Petani, Ringkasan dan kirim timbangan | 10 |
| 09 | Petani, Panen Saya | 05, 11 |
| 10 | Petani, Buka panen | 05 |
| 11 | Petani, Profil | 04 |
| 12 | Admin, Ringkasan | 13 |
| 13 | Admin, Petani | 04 |
| 14 | Admin, Pembagian Kuota | 10 |
| 15 | Admin, Panen | 12, 14 |
| 16 | Admin, Pembeli | 14 |
| 17 | Admin, Pembayaran | 11 |
| 18 | Admin, Laporan | 13 |
