<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Semua foto unggahan lewat sini. Fotonya digambar ulang dengan GD lalu disimpan sebagai WebP,
 * jadi kode atau data lokasi yang terselip di berkas asli ikut hilang.
 */
class SimpanFoto
{
    private const MAKS_BYTE = 5 * 1024 * 1024;

    /** Foto dibuka utuh di memori. Batas ini menjaga server tidak kehabisan memori. */
    private const MAKS_PIKSEL = 16_000_000;

    private const SISI_TERPANJANG = 1600;

    /** Pesan kenapa foto ditolak, atau null kalau layak. Yang dibaca isinya, bukan nama berkasnya. */
    public function alasanDitolak(string $lokasi, bool $timbangan = false): ?string
    {
        if (filesize($lokasi) > self::MAKS_BYTE) {
            return 'Foto ini lebih dari 5 MB. Kecilkan dulu atau pilih foto lain.';
        }

        $info = @getimagesize($lokasi);

        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return 'Berkas ini bukan foto yang bisa dipakai. Pilih foto JPG, PNG, atau WebP.';
        }

        [$lebar, $tinggi] = $this->ukuranTegak($lokasi, $info);

        if ($lebar * $tinggi > self::MAKS_PIKSEL) {
            return "Foto ini $lebar x $tinggi px, terlalu besar. Maksimal 16 megapiksel.";
        }

        if ($timbangan && min($lebar, $tinggi) < 800) {
            return "Foto ini $lebar x $tinggi px, terlalu kecil. Minimal 800 px di sisi terpendek.";
        }

        if (! $timbangan && ($lebar < 1200 || $tinggi < 900)) {
            return "Foto ini $lebar x $tinggi px, terlalu kecil. Minimal 1200 x 900 px.";
        }

        return null;
    }

    /**
     * Memotong menjadi 4:3. Geseran 0 sampai 100 persen, sama dengan yang dilihat petani di kotak foto.
     *
     * @param  array{x?: mixed, y?: mixed}  $geser
     */
    public function potong(UploadedFile $foto, string $folder, array $geser = []): string
    {
        $gambar = $this->buka($foto);
        [$lebar, $tinggi] = [imagesx($gambar), imagesy($gambar)];
        $lebarPotong = (int) min($lebar, round($tinggi * 4 / 3));
        $tinggiPotong = (int) min($tinggi, round($lebar * 3 / 4));

        $hasil = imagecrop($gambar, [
            'x' => (int) round(($lebar - $lebarPotong) * $this->persen($geser['x'] ?? 50)),
            'y' => (int) round(($tinggi - $tinggiPotong) * $this->persen($geser['y'] ?? 50)),
            'width' => $lebarPotong,
            'height' => $tinggiPotong,
        ]);

        return $this->tulis($hasil, $folder);
    }

    /** Foto timbangan tidak dipotong, supaya angkanya tetap terlihat. */
    public function utuh(UploadedFile $foto, string $folder): string
    {
        return $this->tulis($this->buka($foto), $folder);
    }

    /** Foto contoh dipakai bersama oleh banyak data, jadi tidak ikut dihapus. */
    public function hapus(?string $lokasi): void
    {
        if ($lokasi && ! str_starts_with($lokasi, 'contoh/')) {
            Storage::disk('public')->delete($lokasi);
        }
    }

    private function buka(UploadedFile $foto): GdImage
    {
        $gambar = @imagecreatefromstring($foto->getContent());

        if (! $gambar) {
            throw ValidationException::withMessages(['foto' => 'Foto tidak bisa dibuka. Coba pilih foto lain.']);
        }

        imagepalettetotruecolor($gambar);
        $gambar = $this->kecilkan($gambar, self::SISI_TERPANJANG * 1.5);

        // Kamera HP sering menyimpan foto miring dan hanya mencatat arahnya. GD tidak membaca catatan itu.
        $putar = [3 => 180, 6 => -90, 8 => 90][$this->arah($foto->getRealPath())] ?? 0;

        return $putar ? imagerotate($gambar, $putar, 0) : $gambar;
    }

    private function tulis(GdImage $gambar, string $folder): string
    {
        $gambar = $this->kecilkan($gambar, self::SISI_TERPANJANG);
        ob_start();
        imagewebp($gambar, null, 82);
        $isi = ob_get_clean();

        // Nama acak, supaya nama dari pengunggah tidak pernah dipakai.
        $lokasi = $folder.'/'.Str::random(40).'.webp';
        Storage::disk('public')->put($lokasi, $isi);

        return $lokasi;
    }

    private function kecilkan(GdImage $gambar, float $sisiTerpanjang): GdImage
    {
        $skala = $sisiTerpanjang / max(imagesx($gambar), imagesy($gambar));

        return $skala < 1 ? imagescale($gambar, (int) round(imagesx($gambar) * $skala), (int) round(imagesy($gambar) * $skala)) : $gambar;
    }

    /** @return array{int, int} */
    private function ukuranTegak(string $lokasi, array $info): array
    {
        // Arah 5 sampai 8 berarti fotonya rebah, jadi lebar dan tingginya tertukar.
        return $this->arah($lokasi) >= 5 ? [$info[1], $info[0]] : [$info[0], $info[1]];
    }

    private function arah(string $lokasi): int
    {
        if (! function_exists('exif_read_data') || @exif_imagetype($lokasi) !== IMAGETYPE_JPEG) {
            return 1;
        }

        return (int) ((@exif_read_data($lokasi) ?: [])['Orientation'] ?? 1);
    }

    private function persen(mixed $nilai): float
    {
        return max(0, min(100, is_numeric($nilai) ? (float) $nilai : 50)) / 100;
    }
}
