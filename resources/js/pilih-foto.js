// Memeriksa foto sebelum dikirim dan menggeser potongannya di kotak 4:3.
// Ini hanya mempermudah. Pemeriksaan yang sebenarnya ada di server (App\Services\SimpanFoto).
const batas = (nilai) => Math.max(0, Math.min(100, nilai));

export default ({ src = '', timbangan = false } = {}) => ({
    src,
    salah: '',
    baru: false,
    rasio: 4 / 3,
    x: 50,
    y: 50,
    tarikan: null,

    get bisaGeser() {
        return this.baru && !timbangan && Math.abs(this.rasio - 4 / 3) > 0.01;
    },

    get petunjuk() {
        if (!this.bisaGeser) {
            return this.src ? 'Pratinjau foto' : 'Belum ada foto';
        }

        return this.rasio > 4 / 3 ? 'Geser foto ke kiri atau kanan' : 'Geser foto ke atas atau bawah';
    },

    async pilih(kejadian) {
        const isian = kejadian.target;
        const berkas = isian.files[0];

        if (!berkas) {
            return;
        }

        const alamat = URL.createObjectURL(berkas);
        const gambar = new Image();
        gambar.src = alamat;
        const terbuka = await gambar.decode().then(() => true, () => false);
        this.salah = this.periksa(berkas, terbuka, gambar.naturalWidth, gambar.naturalHeight);

        if (this.salah) {
            isian.value = '';
            URL.revokeObjectURL(alamat);
            this.src = src;
            this.baru = false;
        } else {
            this.src = alamat;
            this.baru = true;
            this.rasio = gambar.naturalWidth / gambar.naturalHeight;
            this.x = this.y = 50;
        }

        this.$dispatch('foto-berubah', { src: this.src });
    },

    periksa(berkas, terbuka, lebar, tinggi) {
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(berkas.type)) {
            return 'Format file ini belum bisa dipakai. Pilih foto JPG, PNG, atau WebP.';
        }

        if (berkas.size > 5 * 1024 * 1024) {
            return 'Foto ini lebih dari 5 MB. Kecilkan dulu atau pilih foto lain.';
        }

        if (!terbuka) {
            return 'Foto tidak bisa dibuka. Coba foto lain.';
        }

        if (timbangan && Math.min(lebar, tinggi) < 800) {
            return `Foto ini ${lebar} x ${tinggi} px, terlalu kecil. Minimal 800 px di sisi terpendek.`;
        }

        if (!timbangan && (lebar < 1200 || tinggi < 900)) {
            return `Foto ini ${lebar} x ${tinggi} px, terlalu kecil. Minimal 1200 x 900 px.`;
        }

        return '';
    },

    mulaiTarik(kejadian) {
        if (!this.bisaGeser) {
            return;
        }

        const kotak = kejadian.currentTarget.getBoundingClientRect();
        kejadian.currentTarget.setPointerCapture(kejadian.pointerId);
        this.tarikan = {
            mulaiX: kejadian.clientX,
            mulaiY: kejadian.clientY,
            x: this.x,
            y: this.y,
            lebihX: kotak.height * this.rasio - kotak.width,
            lebihY: kotak.width / this.rasio - kotak.height,
        };
    },

    tarik(kejadian) {
        const t = this.tarikan;

        if (!t) {
            return;
        }

        this.x = t.lebihX > 1 ? batas(t.x - ((kejadian.clientX - t.mulaiX) / t.lebihX) * 100) : 50;
        this.y = t.lebihY > 1 ? batas(t.y - ((kejadian.clientY - t.mulaiY) / t.lebihY) * 100) : 50;
    },

    tombol(kejadian) {
        const arah = { ArrowLeft: [-5, 0], ArrowRight: [5, 0], ArrowUp: [0, -5], ArrowDown: [0, 5] }[kejadian.key];

        if (this.bisaGeser && arah) {
            kejadian.preventDefault();
            this.x = batas(this.x + arah[0]);
            this.y = batas(this.y + arah[1]);
        }
    },
});
