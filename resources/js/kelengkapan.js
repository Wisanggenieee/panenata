// Daftar kelengkapan profil petani, dihitung ulang tiap isian berubah.
export default (adaFoto) => ({
    lengkap: [false, false, false, false, false],

    init() {
        this.hitung();
    },

    hitung() {
        const isi = new FormData(this.$refs.form);
        const ada = (...nama) => nama.every((n) => String(isi.get(n) ?? '').trim() !== '');

        this.lengkap = [
            ada('no_hp'),
            ada('desa', 'luas_lahan'),
            ada('tanaman_utama'),
            adaFoto || (isi.get('foto_lahan')?.size ?? 0) > 0,
            ada('bank', 'no_rekening'),
        ];
    },

    get jumlah() {
        return this.lengkap.filter(Boolean).length;
    },
});
