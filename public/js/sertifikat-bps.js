/*
 * Sertifikat BPS Kota Batu: pratinjau langsung dan pembuatan PDF.
 * Dipakai di editor Admin dan halaman Penilaian & Sertifikat mahasiswa.
 * Membutuhkan html2canvas dan jsPDF (public/vendor/sertifikat).
 */
(function () {
    const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
        'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    function formatTanggal(iso) {
        const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
        if (!m) return '';
        return Number(m[3]) + ' ' + BULAN[Number(m[2]) - 1] + ' ' + m[1];
    }

    // Perkecil sertifikat (ukuran desain 1123 px) agar pas dengan lebar bingkainya.
    function sesuaikan(frame) {
        const cert = frame.querySelector('.bps-cert');
        if (!cert) return;
        const atur = () => { cert.style.transform = 'scale(' + (frame.clientWidth / 1123) + ')'; };
        atur();
        if (window.ResizeObserver) new ResizeObserver(atur).observe(frame);
        else window.addEventListener('resize', atur);
    }

    // Nama panjang diperkecil otomatis agar tetap satu baris.
    function pasNama(cert) {
        const el = cert.querySelector('[data-cert="nama"]');
        if (!el) return;
        let ukuran = 62;
        el.style.fontSize = ukuran + 'px';
        while (el.scrollWidth > 900 && ukuran > 30) {
            ukuran -= 2;
            el.style.fontSize = ukuran + 'px';
        }
    }

    // Isi teks sertifikat. data: {instansi, nomor, nama, nim, kampus, mulai, selesai, terbit, jabatan, pejabat, nip}
    // Tanggal boleh berformat YYYY-MM-DD; otomatis diubah ke "1 November 2026".
    function isi(cert, data) {
        cert.querySelectorAll('[data-cert]').forEach(el => {
            const kunci = el.dataset.cert === 'instansi-teks' ? 'instansi' : el.dataset.cert;
            if (!(kunci in data)) return;
            let nilai = String(data[kunci] ?? '').trim();
            if (['mulai', 'selesai', 'terbit'].includes(kunci) && /^\d{4}-\d{2}-\d{2}$/.test(nilai)) {
                nilai = formatTanggal(nilai);
            }
            const kosong = nilai === '';
            el.textContent = kosong ? (el.dataset.ph || '') : nilai;
            el.classList.toggle('is-empty', kosong && !!el.dataset.ph);
        });
        pasNama(cert);
    }

    // Buat PDF A4 lanskap dari elemen sertifikat (dirender ulang pada ukuran penuh).
    async function buatPdf(cert) {
        if (!window.html2canvas || !window.jspdf) throw new Error('Pustaka PDF belum dimuat.');
        if (document.fonts && document.fonts.ready) await document.fonts.ready;

        const wadah = document.createElement('div');
        wadah.style.cssText = 'position:fixed;left:-20000px;top:0;width:1123px;height:794px;overflow:hidden;';
        const salinan = cert.cloneNode(true);
        salinan.removeAttribute('id');
        salinan.style.transform = 'none';
        salinan.querySelectorAll('.is-empty').forEach(el => el.classList.remove('is-empty'));
        wadah.appendChild(salinan);
        document.body.appendChild(wadah);
        pasNama(salinan);

        try {
            const kanvas = await window.html2canvas(salinan, {
                scale: 2, useCORS: true, backgroundColor: '#faf6ea', width: 1123, height: 794,
                windowWidth: 1123, windowHeight: 794,
            });
            const pdf = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4', compress: true });
            pdf.addImage(kanvas.toDataURL('image/jpeg', 0.9), 'JPEG', 0, 0, 297, 210);
            return pdf.output('blob');
        } finally {
            wadah.remove();
        }
    }

    async function unduhPdf(cert, namaFile) {
        const blob = await buatPdf(cert);
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = namaFile || 'sertifikat-magang.pdf';
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 4000);
    }

    window.SertifikatBPS = { formatTanggal, sesuaikan, isi, buatPdf, unduhPdf };

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.bps-cert-frame').forEach(sesuaikan);
        document.querySelectorAll('.bps-cert').forEach(pasNama);
    });
})();
