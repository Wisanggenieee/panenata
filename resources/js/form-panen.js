import { bacaFoto, geserFoto } from './foto';

const angka = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });
const tanggal = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short' });

// Form buka panen: 1 sampai 4 foto, dan contoh kartu yang ikut berubah saat form diisi.
// Angka uang di sini hanya gambaran untuk petani. Uang yang dipakai dihitung di server.
export default ({ foto, persenDp }) => ({
    ...geserFoto,
    daftar: foto.map((lama) => ({ ...lama, x: 50, y: 50, bisaGeser: false, kunci: lama.lama })),
    urutan: 0,
    salah: '',
    dapat: '0',
    dp: '0',

    init() {
        this.hitung();
        this.$watch('daftar', () => this.hitung());
    },

    terpilih() {
        return this.daftar[this.urutan];
    },

    async tambah(kejadian) {
        const berkas = kejadian.target.files[0];
        kejadian.target.value = '';

        if (!berkas) {
            return;
        }

        const hasil = await bacaFoto(berkas);
        this.salah = hasil.salah ?? '';

        if (!hasil.salah && this.daftar.length < 4) {
            this.daftar.push({ ...hasil, kunci: hasil.src });
            this.urutan = this.daftar.length - 1;

            // Tiap foto punya isian berkas sendiri, supaya urutannya terkirim sama dengan yang terlihat.
            this.$nextTick(() => {
                const kiriman = new DataTransfer();
                kiriman.items.add(berkas);
                this.$root.querySelector(`[data-berkas="${hasil.src}"]`).files = kiriman.files;
            });
        }
    },

    jadikanSampul() {
        this.daftar.unshift(...this.daftar.splice(this.urutan, 1));
        this.urutan = 0;
    },

    buang() {
        this.daftar.splice(this.urutan, 1);
        this.urutan = 0;
    },

    hitung() {
        const isi = new FormData(this.$refs.form);
        const harga = Number(isi.get('harga')) || 0;
        const perkiraan = Number(isi.get('perkiraan_kg')) || 0;
        const panen = new Date(`${isi.get('tanggal_panen')}T00:00`);
        const sampul = this.daftar[0];
        const kartu = this.$refs.kartu;
        const tulis = (nama, teks) => (kartu.querySelector(`[data-kartu="${nama}"]`).textContent = teks);

        this.dapat = angka.format(Math.round(harga * perkiraan));
        this.dp = angka.format(Math.round((harga * perkiraan * persenDp) / 100));

        tulis('nama', isi.get('nama') || 'Nama hasil panen');
        tulis('harga', angka.format(harga));
        tulis('tanggal', isNaN(panen) ? '-' : tanggal.format(panen));
        tulis('kuota', `0 dari ${angka.format(perkiraan)}\u00a0kg`);

        const gambar = kartu.querySelector('[data-kartu="foto"]');
        gambar.hidden = !sampul;
        gambar.src = sampul?.src ?? '';
        gambar.style.objectPosition = sampul ? `${sampul.x}% ${sampul.y}%` : '';
    },
});
