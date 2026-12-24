// Dipakai semua kotak foto: memeriksa berkas sebelum dikirim, dan menggeser potongan 4:3.
// Ini hanya mempermudah. Pemeriksaan yang sebenarnya ada di server (App\Services\SimpanFoto).
const batas = (nilai) => Math.max(0, Math.min(100, nilai));

/** Mengembalikan { salah } kalau ditolak, atau data foto untuk pratinjau. */
export async function bacaFoto(berkas, timbangan = false) {
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(berkas.type)) {
        return { salah: 'Format file ini belum bisa dipakai. Pilih foto JPG, PNG, atau WebP.' };
    }

    if (berkas.size > 5 * 1024 * 1024) {
        return { salah: 'Foto ini lebih dari 5 MB. Kecilkan dulu atau pilih foto lain.' };
    }

    const gambar = new Image();
    gambar.src = URL.createObjectURL(berkas);

    if (!(await gambar.decode().then(() => true, () => false))) {
        return { salah: 'Foto tidak bisa dibuka. Coba foto lain.' };
    }

    const { naturalWidth: lebar, naturalHeight: tinggi } = gambar;

    if (timbangan && Math.min(lebar, tinggi) < 800) {
        return { salah: `Foto ini ${lebar} x ${tinggi} px, terlalu kecil. Minimal 800 px di sisi terpendek.` };
    }

    if (!timbangan && (lebar < 1200 || tinggi < 900)) {
        return { salah: `Foto ini ${lebar} x ${tinggi} px, terlalu kecil. Minimal 1200 x 900 px.` };
    }

    return { src: gambar.src, rasio: lebar / tinggi, x: 50, y: 50, bisaGeser: !timbangan && Math.abs(lebar / tinggi - 4 / 3) > 0.01 };
}

/** Bagian Alpine untuk menggeser foto. Pemakainya menyediakan terpilih(), yaitu foto yang sedang digeser. */
export const geserFoto = {
    tarikan: null,

    petunjuk() {
        const foto = this.terpilih();

        if (!foto?.bisaGeser) {
            return foto ? 'Pratinjau foto' : 'Belum ada foto';
        }

        return foto.rasio > 4 / 3 ? 'Geser foto ke kiri atau kanan' : 'Geser foto ke atas atau bawah';
    },

    mulaiTarik(kejadian) {
        const foto = this.terpilih();

        if (!foto?.bisaGeser) {
            return;
        }

        const kotak = kejadian.currentTarget.getBoundingClientRect();
        kejadian.currentTarget.setPointerCapture(kejadian.pointerId);
        this.tarikan = {
            mulaiX: kejadian.clientX,
            mulaiY: kejadian.clientY,
            x: foto.x,
            y: foto.y,
            lebihX: kotak.height * foto.rasio - kotak.width,
            lebihY: kotak.width / foto.rasio - kotak.height,
        };
    },

    tarik(kejadian) {
        const t = this.tarikan;

        if (!t) {
            return;
        }

        const foto = this.terpilih();
        foto.x = t.lebihX > 1 ? batas(t.x - ((kejadian.clientX - t.mulaiX) / t.lebihX) * 100) : 50;
        foto.y = t.lebihY > 1 ? batas(t.y - ((kejadian.clientY - t.mulaiY) / t.lebihY) * 100) : 50;
    },

    tombolPanah(kejadian) {
        const foto = this.terpilih();
        const arah = { ArrowLeft: [-5, 0], ArrowRight: [5, 0], ArrowUp: [0, -5], ArrowDown: [0, 5] }[kejadian.key];

        if (foto?.bisaGeser && arah) {
            kejadian.preventDefault();
            foto.x = batas(foto.x + arah[0]);
            foto.y = batas(foto.y + arah[1]);
        }
    },
};
