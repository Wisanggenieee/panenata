// Gerakan di Beranda. Kalau pengunjung mematikan animasi di perangkatnya, semuanya diam.
const diam = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Lapisan sawah bergeser sedikit mengikuti kursor. */
export const latarSawah = () => ({
    tujuan: [0, 0],
    kini: [0, 0],
    jalan: false,

    kursor(kejadian) {
        if (diam || kejadian.pointerType !== 'mouse') {
            return;
        }

        this.tujuan = [(kejadian.clientX / innerWidth - 0.5) * 2, Math.min(1, (kejadian.clientY / 800 - 0.5) * 2)];

        if (!this.jalan) {
            this.jalan = true;
            requestAnimationFrame(() => this.langkah());
        }
    },

    langkah() {
        // Tiap gambar hanya menempuh 6% sisa jaraknya, supaya gerakannya halus.
        this.kini = this.kini.map((nilai, i) => nilai + (this.tujuan[i] - nilai) * 0.06);
        this.$root.style.setProperty('--px', this.kini[0].toFixed(3));
        this.$root.style.setProperty('--py', this.kini[1].toFixed(3));
        this.jalan = this.kini.some((nilai, i) => Math.abs(this.tujuan[i] - nilai) > 0.002);

        if (this.jalan) {
            requestAnimationFrame(() => this.langkah());
        }
    },
});

/** Barisan kartu panen: digeser dengan tombol, ditarik dengan mouse, atau digulir dengan jari. */
export const geserKartu = () => ({
    tahan: null,
    baruDitarik: false,

    init() {
        if (diam || !this.$refs.jalur) {
            return;
        }

        const pengamat = new IntersectionObserver(([jalur]) => {
            if (jalur.isIntersecting) {
                jalur.target.classList.add('masuk');
                pengamat.disconnect();
            }
        });
        pengamat.observe(this.$refs.jalur);
    },

    geser(arah) {
        const jalur = this.$refs.jalur;
        jalur.scrollBy({ left: arah * (jalur.firstElementChild.offsetWidth + 24), behavior: diam ? 'auto' : 'smooth' });
    },

    pegang(kejadian) {
        this.baruDitarik = false;

        if (kejadian.pointerType === 'mouse') {
            this.tahan = { x: kejadian.clientX, awal: this.$refs.jalur.scrollLeft };
        }
    },

    tarik(kejadian) {
        if (!this.tahan) {
            return;
        }

        const jarak = kejadian.clientX - this.tahan.x;
        this.baruDitarik ||= Math.abs(jarak) > 4;
        this.$refs.jalur.scrollLeft = this.tahan.awal - jarak;
    },

    /** Melepas tarikan di atas kartu tidak dianggap mengklik kartunya. */
    klik(kejadian) {
        if (this.baruDitarik) {
            kejadian.preventDefault();
            this.baruDitarik = false;
        }
    },
});

/** Peraga pembagian. Jatah pesanan sungguhan dihitung di server, di App\Services\PembagianKuota. */
export const contohPembagian = (pesanan) => ({
    hasil: 70,

    /** Dihitung per 0,1 kg dari pesanan terkecil: tiap orang paling banyak dapat bagian rata dari sisanya. */
    get jatah() {
        let sisa = this.hasil * 10;

        return pesanan.map((jumlah, i) => {
            const jatah = Math.min(jumlah * 10, Math.ceil(sisa / (pesanan.length - i)));
            sisa -= jatah;

            return jatah / 10;
        });
    },

    get keterangan() {
        const kurang = pesanan.reduce((total, jumlah) => total + jumlah) - this.hasil;

        return kurang > 0
            ? `Kurang ${kurang}\u00a0kg, jadi tiap orang dapat paling banyak ${this.tulis(Math.max(...this.jatah))}.`
            : 'Panen cukup, semua pesanan terpenuhi.';
    },

    tulis: (kg) => `${String(kg).replace('.', ',')}\u00a0kg`,
});

/** Tulisan panenata naik dari balik sawah saat halaman digulir sampai bawah. */
export const penutup = () => ({
    init() {
        if (diam) {
            return;
        }

        const hitung = () => {
            const { top, height } = this.$root.getBoundingClientRect();
            const bagian = Math.max(0, Math.min(1, (innerHeight - top - height * 0.35) / (height * 0.6)));
            this.$root.style.setProperty('--naik', (1 - (1 - bagian) ** 2).toFixed(3));
        };

        hitung();
        addEventListener('scroll', () => requestAnimationFrame(hitung), { passive: true });
        addEventListener('resize', hitung);
    },
});
