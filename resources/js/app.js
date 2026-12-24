import Alpine from 'alpinejs';
import { contohPembagian, geserKartu, latarSawah, penutup } from './beranda';
import formPanen from './form-panen';
import formPesan from './form-pesan';
import kelengkapan from './kelengkapan';
import pilihFoto from './pilih-foto';

window.Alpine = Alpine;
Alpine.data('pilihFoto', pilihFoto);
Alpine.data('kelengkapan', kelengkapan);
Alpine.data('formPanen', formPanen);
Alpine.data('formPesan', formPesan);
Alpine.data('latarSawah', latarSawah);
Alpine.data('geserKartu', geserKartu);
Alpine.data('contohPembagian', contohPembagian);
Alpine.data('penutup', penutup);
Alpine.start();

// Popup memakai <dialog> bawaan browser: Esc menutupnya dan fokus kembali ke tombol pembuka.
document.addEventListener('click', (kejadian) => {
    const pembuka = kejadian.target.closest('[data-buka-popup]');

    const popup = pembuka && document.getElementById(pembuka.dataset.bukaPopup);

    // Tautan yang dibuka di tab baru (Ctrl atau Cmd + klik) dibiarkan bekerja seperti biasa.
    if (popup && ! kejadian.ctrlKey && ! kejadian.metaKey) {
        kejadian.preventDefault();
        pembuka.closest('dialog')?.close();
        popup.showModal();

        // "Daftar jadi petani" langsung mencentang pilihan petani di formnya.
        if (pembuka.dataset.peran) {
            popup.querySelector('[name="peran"]').checked = true;
        }
    }

    // Isi popup ada di dalam kotak lain, jadi yang kena langsung di <dialog> pasti latar gelapnya.
    if (kejadian.target instanceof HTMLDialogElement || kejadian.target.closest('[data-tutup-popup]')) {
        kejadian.target.closest('dialog')?.close();
    }
});

// Alamat /masuk dan /daftar langsung membuka popupnya.
document.querySelector('dialog[data-langsung-buka]')?.showModal();

const kunciTombol = (form, terkunci) => {
    form.querySelectorAll('button:not([type="button"])').forEach((tombol) => {
        tombol.disabled = terkunci;
    });
};

// Tombol dikunci setelah form dikirim, supaya tidak terkirim dua kali.
document.addEventListener('submit', (kejadian) => {
    if (kejadian.defaultPrevented) {
        return;
    }

    // Ditunda sebentar, karena tombol yang terkunci tidak ikut mengirim nilainya.
    setTimeout(() => kunciTombol(kejadian.target, true));
});

// Tombol Kembali di browser bisa menampilkan halaman lama. Kuncinya dibuka lagi.
window.addEventListener('pageshow', (kejadian) => {
    if (kejadian.persisted) {
        document.querySelectorAll('form').forEach((form) => kunciTombol(form, false));
    }
});
