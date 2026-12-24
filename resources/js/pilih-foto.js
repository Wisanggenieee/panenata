import { bacaFoto, geserFoto } from './foto';

// Satu kotak untuk satu foto: foto lahan dan foto timbangan.
export default ({ src = '', timbangan = false } = {}) => {
    const lama = src ? { src, x: 50, y: 50, bisaGeser: false } : null;

    return {
        ...geserFoto,
        foto: lama,
        baru: false,
        salah: '',

        terpilih() {
            return this.foto;
        },

        async pilih(kejadian) {
            const isian = kejadian.target;

            if (!isian.files[0]) {
                return;
            }

            const hasil = await bacaFoto(isian.files[0], timbangan);
            this.salah = hasil.salah ?? '';
            this.baru = !hasil.salah;
            this.foto = hasil.salah ? lama : hasil;

            if (hasil.salah) {
                isian.value = '';
            }

            this.$dispatch('foto-berubah');
        },
    };
};
