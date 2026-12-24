---
name: Panenata
description: Hijau zaitun, krem beras, dan foto sawah. Tenang di dashboard, hidup di Beranda.
colors:
  zaitun-tua: "#232C12"
  daun-tua: "#46542A"
  zaitun: "#5F6F30"
  daun-muda: "#8D9A56"
  pucuk: "#C9CFA0"
  krem-beras: "#F4EDE6"
  hijau-pucat: "#E3E6CB"
  hijau-redup: "#5E6845"
  garis-isian: "#A7AC8E"
  bata-tua: "#9B3517"
  bata: "#B4472A"
  putih: "#FFFFFF"
typography:
  display: { fontFamily: "Host Grotesk", fontSize: "clamp(44px, 7.2vw, 104px)", fontWeight: 400, lineHeight: 1.04, letterSpacing: "-0.03em" }
  heading-xl: { fontFamily: "Host Grotesk", fontSize: "clamp(32px, 3.4vw, 48px)", fontWeight: 500, lineHeight: 1.084, letterSpacing: "-0.03em" }
  heading-l: { fontFamily: "Host Grotesk", fontSize: "clamp(32px, 2.8vw, 40px)", fontWeight: 500, lineHeight: 1.1, letterSpacing: "-0.03em" }
  heading-m: { fontFamily: "Host Grotesk", fontSize: "28px", fontWeight: 600, lineHeight: "36px", letterSpacing: "-0.02em" }
  heading-s: { fontFamily: "Host Grotesk", fontSize: "20px", fontWeight: 600, lineHeight: "28px", letterSpacing: "-0.01em" }
  body-l: { fontFamily: "Host Grotesk", fontSize: "18px", fontWeight: 400, lineHeight: "27px" }
  body-m: { fontFamily: "Host Grotesk", fontSize: "16px", fontWeight: 400, lineHeight: "24px" }
  label: { fontFamily: "Host Grotesk", fontSize: "14px", fontWeight: 400, lineHeight: "20px" }
  number-l: { fontFamily: "Host Grotesk", fontSize: "40px", fontWeight: 600, lineHeight: "44px", letterSpacing: "-0.03em" }
  number-m: { fontFamily: "Host Grotesk", fontSize: "28px", fontWeight: 600, lineHeight: "32px", letterSpacing: "-0.02em" }
rounded:
  kartu: "24px"
  kotak: "20px"
  foto: "14px"
  isian: "12px"
  tombol: "999px"
components:
  tombol-utama: { backgroundColor: "{colors.zaitun-tua}", textColor: "{colors.krem-beras}", rounded: "{rounded.tombol}", height: "48px", padding: "0 26px" }
  tombol-kedua: { backgroundColor: "#E4DFCC", textColor: "{colors.zaitun-tua}", rounded: "{rounded.tombol}", height: "48px", padding: "0 22px" }
  tombol-hapus: { backgroundColor: "{colors.bata-tua}", textColor: "{colors.putih}", rounded: "{rounded.tombol}", height: "48px" }
  menu-atas: { backgroundColor: "{colors.zaitun-tua}", textColor: "{colors.krem-beras}", rounded: "{rounded.tombol}", height: "68px" }
  isian: { backgroundColor: "{colors.putih}", textColor: "{colors.zaitun-tua}", rounded: "{rounded.isian}", height: "48px" }
---

# Design System: Panenata

Design ini sudah disetujui pemilik. Skill design dipakai untuk memeriksa, bukan untuk mengganti arahnya.

## Overview

Sawah pagi hari: hijau zaitun, krem beras, dan foto petani sungguhan. Beranda boleh hidup, dashboard harus tenang karena dipakai tiap hari.

## Colors

- **Zaitun tua** untuk teks, tombol utama, menu samping, dan menu atas.
- **Krem beras** untuk latar halaman, **putih** untuk kotak isi, **hijau pucat** untuk kotak yang ditonjolkan.
- **Daun muda** hanya untuk logo, grafik, dan tanda fokus. Kontrasnya kurang untuk teks di latar terang.
- **Bata** hanya untuk batas terlampaui, peringatan, dan hapus.

## Typography

Satu keluarga huruf, Host Grotesk, tiga ketebalan: 400, 500, 600. Ukuran di luar tabel tidak dipakai. Tiap halaman punya satu `h1`. Tidak ada huruf kapital semua, huruf miring, atau huruf kedua.

## Layout

Lebar isi paling besar 1344 px. Susunan versi HP mulai di lebar 860 px ke bawah: menu samping menjadi menu atas, tabel menjadi daftar. Tidak ada geser ke samping pada lebar 340 sampai 1440 px.

## Elevation & Depth

Tanpa bayangan. Kedalaman dibuat dari beda warna latar: krem, putih, hijau pucat.

## Shapes

Kartu panen 24 px, kotak 20 px, foto 14 px, isian 12 px, tombol dan label bulat penuh.

## Components

- **Kartu panen**: foto memenuhi kartu, tanggal panen di kiri atas, panah bulat di kanan atas, panel putih di bawah berisi nama, petani, harga, dan batang kuota. Di laptop tombol "Pesan panen" muncul saat ditunjuk. Di HP selalu terlihat.
- **Menu atas**: pil hijau tua yang tetap terlihat saat digulir.
- **Label status**: hijau berjalan, kuning perlu tindakan, merah batal, abu tidak aktif. Selalu ada tulisannya.
- **Logo**: `panenata-di-hijau.svg` di atas foto atau hijau, `panenata-di-terang.svg` di latar terang. Di HP memakai `nn-di-hijau.svg`.

Gerakan dan lamanya ada di PRD (dokumen aturan projek, tidak ikut di repo) bagian Gerakan. Contoh gerakan Beranda ada di skrip `design/kode/01-beranda.html`.

## Do's and Don'ts

### Do:
- **Do** pakai satu tombol utama di tiap kotak.
- **Do** tulis angka uang sebagai `Rp20.000` dan berat sebagai `30 kg` atau `6,7 kg`.
- **Do** buat keadaan kosong dan salah isi yang memberi tahu langkah berikutnya.

### Don't:
- **Don't** menambah gradasi ungu, efek kaca, bayangan abu, emoji, atau label kecil di atas judul.
- **Don't** menambah animasi masuk di dashboard.
- **Don't** menulis testimoni, jumlah pengguna, atau klaim yang tidak ada di PRD.
