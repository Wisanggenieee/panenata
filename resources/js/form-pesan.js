// Form pesan di halaman detail panen. Semua angka uang dan jatah diminta ke server.
export default ({ alamat, maksimal, jumlah, rincian }) => ({
    jumlah,
    rincian,
    gagal: false,
    tunggu: null,
    urutan: 0,

    init() {
        this.$watch('jumlah', () => {
            // Ditunggu sebentar, supaya mengetik "100" tidak bertanya tiga kali.
            clearTimeout(this.tunggu);
            this.tunggu = setTimeout(() => this.hitung(), 250);
        });
    },

    ubah(selisih) {
        const baru = Math.round(((Number(this.jumlah) || 0) + selisih) * 10) / 10;
        this.jumlah = Math.max(1, Math.min(maksimal, baru));
    },

    async hitung() {
        const urutan = ++this.urutan;

        try {
            const jawaban = await fetch(`${alamat}?jumlah_kg=${encodeURIComponent(this.jumlah)}`, { headers: { Accept: 'application/json' } });

            if (!jawaban.ok) {
                throw new Error(jawaban.status);
            }

            const rincian = await jawaban.json();

            // Jawaban yang datang terlambat diabaikan.
            if (urutan === this.urutan) {
                this.rincian = rincian;
                this.gagal = false;
            }
        } catch {
            this.gagal = urutan === this.urutan;
        }
    },
});
