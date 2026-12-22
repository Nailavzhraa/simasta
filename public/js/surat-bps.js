/*
 * Surat dinas BPS Kota Batu (LoA): pratinjau langsung dan pembuatan PDF A4 tegak.
 * Membutuhkan html2canvas dan jsPDF (public/vendor/sertifikat).
 */
(function () {
    const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
        'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const LEBAR = 794, TINGGI = 1123;

    function formatTanggal(iso) {
        const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
        if (!m) return '';
        return Number(m[3]) + ' ' + BULAN[Number(m[2]) - 1] + ' ' + m[1];
    }

    // Perkecil surat (ukuran desain 794 px) agar pas dengan lebar bingkainya.
    function sesuaikan(frame) {
        const surat = frame.querySelector('.bps-surat');
        if (!surat) return;
        const atur = () => { surat.style.transform = 'scale(' + (frame.clientWidth / LEBAR) + ')'; };
        atur();
        if (window.ResizeObserver) new ResizeObserver(atur).observe(frame);
        else window.addEventListener('resize', atur);
    }

    // Isi teks surat. Nilai berformat YYYY-MM-DD otomatis menjadi "3 Agustus 2026".
    function isi(surat, data) {
        surat.querySelectorAll('[data-surat]').forEach(el => {
            const kunci = el.dataset.surat;
            if (!(kunci in data)) return;
            let nilai = String(data[kunci] ?? '');
            if (/^\d{4}-\d{2}-\d{2}$/.test(nilai.trim())) nilai = formatTanggal(nilai.trim());
            const kosong = nilai.trim() === '';
            el.textContent = kosong ? (el.dataset.ph || '') : nilai;
            el.classList.toggle('is-empty', kosong && !!el.dataset.ph);
        });
    }

    async function buatPdf(surat) {
        if (!window.html2canvas || !window.jspdf) throw new Error('Pustaka PDF belum dimuat.');
        if (document.fonts && document.fonts.ready) await document.fonts.ready;

        const wadah = document.createElement('div');
        wadah.style.cssText = 'position:fixed;left:-20000px;top:0;width:' + LEBAR + 'px;height:' + TINGGI + 'px;overflow:hidden;';
        const salinan = surat.cloneNode(true);
        salinan.removeAttribute('id');
        salinan.style.transform = 'none';
        salinan.querySelectorAll('.is-empty').forEach(el => el.classList.remove('is-empty'));
        wadah.appendChild(salinan);
        document.body.appendChild(wadah);

        try {
            const kanvas = await window.html2canvas(salinan, {
                scale: 2.5, useCORS: true, backgroundColor: '#ffffff', width: LEBAR, height: TINGGI,
                windowWidth: LEBAR, windowHeight: TINGGI,
            });
            const pdf = new window.jspdf.jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4', compress: true });
            pdf.addImage(kanvas.toDataURL('image/jpeg', 0.92), 'JPEG', 0, 0, 210, 297);
            return pdf.output('blob');
        } finally {
            wadah.remove();
        }
    }

    /*
     * Editor surat (modal isian kiri + pratinjau kanan) untuk Admin.
     * opsi: { modal, tombol (selector), pratinjau(v) -> data isi(), judul(perbarui), subjudul,
     *         fokus (nama isian pertama), namaPdf }
     * Simpan: kirim isian ke data-action tombol, lalu buat PDF di browser dan unggah ke pdf_upload.
     */
    function pasangEditor(opsi) {
        const modal = document.getElementById(opsi.modal);
        if (!modal) return;
        const form = modal.querySelector('form');
        const surat = modal.querySelector('.bps-surat');
        const statusEl = modal.querySelector('[data-editor-status]');
        const tombol = modal.querySelector('[data-editor-simpan]');
        const csrf = form.querySelector('[name="_token"]').value;
        const input = name => form.querySelector('[name="' + name + '"]') || modal.querySelector('[data-isian="' + name + '"]');
        const nilai = name => (input(name)?.value || '').trim();
        let action = '', lastFocus = null, sibuk = false;

        function status(teks, ikon = 'bi-info-circle', galat = false) {
            statusEl.className = 'le-status' + (galat ? ' err' : '');
            statusEl.innerHTML = '<i class="bi ' + ikon + '"></i> ';
            statusEl.appendChild(document.createTextNode(teks));
        }

        function nomorSurat() {
            const tahun = nilai('tanggal_surat').slice(0, 4) || String(new Date().getFullYear());
            modal.querySelectorAll('[data-nomor-tahun]').forEach(el => { el.textContent = tahun; });
            const urut = nilai('nomor_urut'), kode = nilai('kode_klasifikasi');
            const hasil = 'B-' + urut + '/35790/' + kode + '/' + tahun;
            modal.querySelectorAll('[data-nomor-hasil]').forEach(el => { el.textContent = hasil; });
            return urut && kode ? hasil : '';
        }

        const perbarui = () => isi(surat, Object.assign({ nomor: nomorSurat(), tanggal: nilai('tanggal_surat') }, opsi.pratinjau(nilai)));

        function bersihkanError() {
            form.querySelectorAll('.le-field.is-invalid').forEach(f => f.classList.remove('is-invalid'));
            form.querySelectorAll('.le-err').forEach(e => e.remove());
        }

        // Tandai isian yang salah; kembalikan pesan yang tidak terkait isian mana pun.
        function tampilkanError(errors) {
            let pertama = null;
            const lain = [];
            Object.entries(errors || {}).forEach(([nama, pesan]) => {
                const el = input(nama);
                const field = el?.closest('.le-field');
                if (!field) { lain.push(Array.isArray(pesan) ? pesan[0] : pesan); return; }
                field.classList.add('is-invalid');
                const p = document.createElement('div');
                p.className = 'le-err';
                p.textContent = Array.isArray(pesan) ? pesan[0] : pesan;
                field.appendChild(p);
                pertama ??= el;
            });
            pertama?.focus();
            return lain.join(' ');
        }

        function buka(btn) {
            lastFocus = btn;
            action = btn.dataset.action;
            const isian = JSON.parse(btn.dataset.isian || '{}');
            bersihkanError();
            form.querySelectorAll('input[name], textarea[name]').forEach(el => { if (el.name !== '_token') el.value = ''; });
            Object.entries(isian).forEach(([k, v]) => { const el = form.querySelector('[name="' + k + '"]'); if (el) el.value = v ?? ''; });
            const permintaan = modal.querySelector('[data-editor-permintaan]');
            if (permintaan) {
                permintaan.hidden = !btn.dataset.permintaan;
                permintaan.innerHTML = '<strong>Keterangan dari mahasiswa</strong>';
                permintaan.appendChild(document.createTextNode(btn.dataset.permintaan || ''));
            }
            const sudahTerbit = btn.dataset.terbit === '1';
            modal.querySelector('[data-editor-judul]').textContent = opsi.judul(sudahTerbit);
            modal.querySelector('[data-editor-sub]').textContent = btn.dataset.nama + ' · ' + opsi.subjudul;
            tombol.querySelector('span').textContent = sudahTerbit ? 'Simpan Perubahan & Perbarui PDF' : 'Simpan & Terbitkan PDF';
            status('Perubahan di kiri langsung terlihat di surat.');
            modal.classList.add('open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            perbarui();
            sesuaikan(surat.parentElement);
            input(opsi.fokus || 'nomor_urut')?.focus();
        }

        function tutup() {
            if (sibuk) return;
            modal.classList.remove('open');
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            lastFocus?.focus();
        }

        document.querySelectorAll(opsi.tombol).forEach(b => b.addEventListener('click', () => buka(b)));
        modal.querySelectorAll('[data-editor-tutup]').forEach(b => b.addEventListener('click', tutup));
        document.addEventListener('keydown', e => { if (e.key === 'Escape' && modal.classList.contains('open')) tutup(); });
        form.addEventListener('input', e => {
            e.target.closest('.le-field')?.classList.remove('is-invalid');
            e.target.closest('.le-field')?.querySelector('.le-err')?.remove();
            perbarui();
        });
        form.addEventListener('submit', e => e.preventDefault());

        tombol.addEventListener('click', async () => {
            if (sibuk) return;
            bersihkanError();
            sibuk = true;
            tombol.disabled = true;
            status('Menyimpan data surat...', 'bi-hourglass-split');
            const header = { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' };
            try {
                const res = await fetch(action, { method: 'POST', headers: header, body: new FormData(form) });
                const data = await res.json().catch(() => ({}));
                if (res.status === 422) {
                    const lain = tampilkanError(data.errors);
                    status(lain || 'Periksa kembali isian yang ditandai merah.', 'bi-exclamation-circle', true);
                    return;
                }
                if (!res.ok) {
                    status(data.message || 'Surat gagal disimpan. Coba lagi.', 'bi-exclamation-circle', true);
                    return;
                }

                status('Data tersimpan. Membuat PDF surat...', 'bi-hourglass-split');
                try {
                    const unggah = new FormData();
                    unggah.append('pdf', await buatPdf(surat), opsi.namaPdf || 'surat.pdf');
                    const up = await fetch(data.pdf_upload, { method: 'POST', headers: header, body: unggah });
                    if (!up.ok) throw new Error('unggah');
                    status('Surat dan PDF tersimpan.', 'bi-check-circle');
                } catch (err) {
                    alert('Data surat sudah tersimpan, tetapi PDF gagal dibuat atau diunggah. Buka editor (Edit) lalu simpan sekali lagi untuk membuat ulang PDF.');
                }
                window.location.href = data.kembali;
            } catch (err) {
                status('Koneksi terputus. Surat belum tersimpan.', 'bi-wifi-off', true);
            } finally {
                sibuk = false;
                tombol.disabled = false;
            }
        });
    }

    /* Kalimat pembimbing lapangan: "{jabatan} BPS Kota Batu, Saudara {nama} (NIP. {nip})". */
    function kalimatPembimbing(nama, jabatan, nip) {
        if (!nama) return '';
        return (jabatan ? jabatan + ' BPS Kota Batu, ' : '') + 'Saudara ' + nama + (nip ? ' (NIP. ' + nip + ')' : '');
    }

    window.SuratBPS = { formatTanggal, sesuaikan, isi, buatPdf, pasangEditor, kalimatPembimbing };

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.bps-surat-frame').forEach(sesuaikan);
    });
})();
