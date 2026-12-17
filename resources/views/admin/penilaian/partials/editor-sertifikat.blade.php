{{--
    Editor Sertifikat BPS Kota Batu (tab Sertifikat).
    Kiri: isian; kanan: pratinjau langsung dari template yang sama dengan PDF.
    Simpan: data dikirim ke server, lalu PDF dibuat di browser dan diunggah.
--}}
<style>
    .ce-modal { position:fixed; inset:0; z-index:9999; display:none; align-items:center; justify-content:center; padding:16px; background:rgba(15,23,42,.62); font-family:Arial,sans-serif; }
    .ce-modal.open { display:flex; }
    .ce-card { width:min(1320px,100%); height:min(92vh,880px); background:#fff; border-radius:16px; display:flex; flex-direction:column; overflow:hidden; box-shadow:0 25px 70px rgba(15,23,42,.35); }
    .ce-head { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:15px 20px; border-bottom:1px solid #e2e8f0; background:linear-gradient(90deg,#174a7c,#1f6fb2); color:#fff; }
    .ce-head h3 { margin:0; font-size:17px; } .ce-head p { margin:3px 0 0; font-size:12px; opacity:.85; }
    .ce-close { width:34px; height:34px; border-radius:9px; border:1px solid rgba(255,255,255,.4); background:rgba(255,255,255,.12); color:#fff; font-size:20px; cursor:pointer; }
    .ce-body { flex:1; min-height:0; display:grid; grid-template-columns:380px 1fr; }
    .ce-form { overflow-y:auto; padding:16px 18px 20px; border-right:1px solid #e2e8f0; background:#f8fafc; }
    .ce-group { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:13px 13px 4px; margin-bottom:12px; }
    .ce-group h4 { margin:0 0 10px; font-size:11px; font-weight:800; letter-spacing:.06em; text-transform:uppercase; color:#174a7c; display:flex; align-items:center; gap:7px; }
    .ce-group h4 i { color:#f39a2b; }
    .ce-row { display:grid; grid-template-columns:1fr 1fr; gap:9px; }
    .ce-field { margin-bottom:10px; min-width:0; }
    .ce-field label { display:block; font-size:11px; font-weight:700; color:#475569; margin-bottom:5px; }
    .ce-field label b { color:#dc2626; }
    .ce-field input { width:100%; height:36px; padding:7px 10px; border:1px solid #d6e0eb; border-radius:8px; font:12.5px Arial,sans-serif; color:#1e293b; background:#fff; }
    .ce-field input:focus { outline:none; border-color:#2563eb; box-shadow:0 0 0 3px rgba(37,99,235,.1); }
    .ce-field input[readonly] { background:#f1f5f9; color:#475569; cursor:not-allowed; }
    .ce-lock { margin-left:auto; font-size:10px; letter-spacing:.03em; color:#64748b; background:#eef2f7; border-radius:999px; padding:3px 8px; text-transform:none; }
    .ce-lock i { color:#64748b !important; }
    .ce-note { margin:2px 0 10px; font-size:11.5px; color:#166534; display:flex; gap:6px; align-items:flex-start; line-height:1.4; }
    .ce-note-warn { color:#b45309; }
    .ce-field.is-invalid input { border-color:#dc2626; background:#fffafa; }
    .ce-err { color:#b91c1c; font-size:11px; font-weight:600; margin-top:4px; }
    .ce-preview { overflow:auto; padding:22px; background:#e9eef5; display:flex; flex-direction:column; gap:10px; }
    .ce-preview-label { font-size:11px; font-weight:800; letter-spacing:.08em; color:#64748b; text-transform:uppercase; display:flex; align-items:center; gap:7px; }
    /* Sertifikat utuh terlihat: lebar mengikuti tinggi area pratinjau, dan tidak ikut menyusut (bisa digulir bila layar kecil). */
    .ce-preview .bps-cert-frame { flex:none; width:min(100%, calc((min(92vh, 880px) - 235px) * 1.4144)); margin:0 auto; }
    .ce-preview-label span { width:8px; height:8px; border-radius:50%; background:#16a34a; box-shadow:0 0 0 3px rgba(22,163,74,.2); }
    .ce-foot { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:12px 20px; border-top:1px solid #e2e8f0; background:#fff; }
    .ce-status { font-size:12px; color:#475569; display:flex; align-items:center; gap:8px; }
    .ce-status.err { color:#b91c1c; }
    .ce-actions { display:flex; gap:9px; }
    .ce-btn { height:40px; padding:0 18px; border-radius:9px; border:1px solid transparent; font:700 13px Arial,sans-serif; cursor:pointer; display:inline-flex; align-items:center; gap:7px; }
    .ce-btn-light { background:#f1f5f9; border-color:#e2e8f0; color:#334155; }
    .ce-btn-primary { background:#174a7c; color:#fff; } .ce-btn-primary:hover { background:#1f5f9d; }
    .ce-btn[disabled] { opacity:.6; cursor:wait; }
    @media (max-width: 980px) { .ce-body { grid-template-columns:1fr; } .ce-form { border-right:0; border-bottom:1px solid #e2e8f0; max-height:46vh; } }
</style>

<div id="ce-modal" class="ce-modal" role="dialog" aria-modal="true" aria-labelledby="ce-title" aria-hidden="true">
    <div class="ce-card">
        <div class="ce-head">
            <div><h3 id="ce-title">Terbitkan Sertifikat</h3><p id="ce-student"></p></div>
            <button type="button" class="ce-close" data-ce-close aria-label="Tutup">&times;</button>
        </div>

        <form id="ce-form" class="ce-body" novalidate>
            @csrf
            <div class="ce-form">
                <div class="ce-group">
                    <h4><i class="bi bi-person-badge"></i> Data Mahasiswa</h4>
                    <div class="ce-field"><label for="ce-nama_penerima">Nama Mahasiswa <b>*</b></label><input id="ce-nama_penerima" name="nama_penerima" maxlength="150" data-cert-key="nama"></div>
                    <div class="ce-row">
                        <div class="ce-field"><label for="ce-nim">NIM <b>*</b></label><input id="ce-nim" name="nim" maxlength="50" data-cert-key="nim"></div>
                        <div class="ce-field"><label for="ce-program_studi">Jurusan / Prodi <b>*</b></label><input id="ce-program_studi" name="program_studi" maxlength="150"></div>
                    </div>
                    <div class="ce-field"><label for="ce-nama_kampus">Perguruan Tinggi <b>*</b></label><input id="ce-nama_kampus" name="nama_kampus" maxlength="150"></div>
                </div>

                <div class="ce-group">
                    <h4><i class="bi bi-award"></i> Data Sertifikat</h4>
                    <div class="ce-field"><label for="ce-nomor_sertifikat">Nomor Sertifikat <b>*</b></label><input id="ce-nomor_sertifikat" name="nomor_sertifikat" maxlength="100" data-cert-key="nomor"></div>
                    <div class="ce-row">
                        <div class="ce-field"><label for="ce-tanggal_mulai">Masa Mulai <b>*</b></label><input id="ce-tanggal_mulai" name="tanggal_mulai" type="date" data-cert-key="mulai"></div>
                        <div class="ce-field"><label for="ce-tanggal_selesai">Masa Selesai <b>*</b></label><input id="ce-tanggal_selesai" name="tanggal_selesai" type="date" data-cert-key="selesai"></div>
                    </div>
                    <div class="ce-field"><label for="ce-tanggal_terbit">Tanggal Terbit <b>*</b></label><input id="ce-tanggal_terbit" name="tanggal_terbit" type="date" max="{{ today()->format('Y-m-d') }}" data-cert-key="terbit"></div>
                </div>

                @php($pj = \App\Support\Penandatangan::kolom())
                <div class="ce-group ce-locked">
                    <h4><i class="bi bi-building"></i> Instansi &amp; Pejabat <span class="ce-lock"><i class="bi bi-lock-fill"></i> Terkunci</span></h4>
                    {{-- Tanpa atribut name: tidak dikirim, server selalu memakai config/sertifikat.php. --}}
                    <div class="ce-field"><label for="ce-nama_instansi">Nama Instansi</label><input id="ce-nama_instansi" value="{{ $pj['nama_instansi'] }}" readonly tabindex="-1"></div>
                    <div class="ce-field"><label for="ce-jabatan_penandatangan">Jabatan Pejabat</label><input id="ce-jabatan_penandatangan" value="{{ $pj['jabatan_penandatangan'] }}" readonly tabindex="-1"></div>
                    <div class="ce-field"><label for="ce-nama_penandatangan">Nama Pejabat</label><input id="ce-nama_penandatangan" value="{{ $pj['nama_penandatangan'] }}" readonly tabindex="-1"></div>
                    <div class="ce-field"><label for="ce-nip_penandatangan">NIP Pejabat</label><input id="ce-nip_penandatangan" value="{{ $pj['nip_penandatangan'] }}" readonly tabindex="-1"></div>
                    @if(\App\Support\Penandatangan::gambarLengkap())
                        <p class="ce-note"><i class="bi bi-patch-check-fill"></i> Tanda tangan dan stempel otomatis terpasang di sertifikat.</p>
                    @else
                        <p class="ce-note ce-note-warn"><i class="bi bi-exclamation-triangle-fill"></i> File tanda tangan/stempel belum terpasang di server (storage/app/private/penandatangan).</p>
                    @endif
                </div>
            </div>

            <div class="ce-preview">
                <div class="ce-preview-label"><span></span> Pratinjau langsung — sama persis dengan PDF</div>
                <div class="bps-cert-frame"><x-sertifikat-bps id="ce-cert" :data="['instansi' => $pj['nama_instansi'], 'jabatan' => $pj['jabatan_penandatangan'], 'pejabat' => $pj['nama_penandatangan'], 'nip' => $pj['nip_penandatangan']]" /></div>
            </div>
        </form>

        <div class="ce-foot">
            <div class="ce-status" id="ce-status" role="status"><i class="bi bi-info-circle"></i> Perubahan di kiri langsung terlihat di sertifikat.</div>
            <div class="ce-actions">
                <button type="button" class="ce-btn ce-btn-light" data-ce-close>Batal</button>
                <button type="button" class="ce-btn ce-btn-primary" id="ce-simpan"><i class="bi bi-file-earmark-pdf"></i> <span>Simpan &amp; Terbitkan PDF</span></button>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('vendor/sertifikat/html2canvas.min.js') }}"></script>
<script src="{{ asset('vendor/sertifikat/jspdf.umd.min.js') }}"></script>
<script src="{{ asset('js/sertifikat-bps.js') }}?v=1"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('ce-modal');
    const form = document.getElementById('ce-form');
    const cert = document.getElementById('ce-cert');
    const statusEl = document.getElementById('ce-status');
    const tombol = document.getElementById('ce-simpan');
    const csrf = form.querySelector('[name="_token"]').value;
    const input = name => document.getElementById('ce-' + name);
    let action = '', lastFocus = null, sibuk = false;

    function status(teks, ikon = 'bi-info-circle', galat = false) {
        statusEl.className = 'ce-status' + (galat ? ' err' : '');
        statusEl.innerHTML = '<i class="bi ' + ikon + '"></i> ';
        statusEl.appendChild(document.createTextNode(teks));
    }

    function perbaruiPratinjau() {
        const v = n => input(n).value;
        const kampus = [v('nama_kampus'), v('program_studi')].map(x => x.trim()).filter(Boolean).join(' / ');
        SertifikatBPS.isi(cert, {
            nama: v('nama_penerima'), nim: v('nim'), kampus,
            nomor: v('nomor_sertifikat'), instansi: v('nama_instansi'),
            mulai: v('tanggal_mulai'), selesai: v('tanggal_selesai'), terbit: v('tanggal_terbit'),
            jabatan: v('jabatan_penandatangan'), pejabat: v('nama_penandatangan'), nip: v('nip_penandatangan'),
        });
    }

    function bersihkanError() {
        form.querySelectorAll('.ce-field.is-invalid').forEach(f => f.classList.remove('is-invalid'));
        form.querySelectorAll('.ce-err').forEach(e => e.remove());
    }

    function tampilkanError(errors) {
        let pertama = null;
        Object.entries(errors || {}).forEach(([nama, pesan]) => {
            const el = input(nama);
            if (!el) return;
            const field = el.closest('.ce-field');
            field.classList.add('is-invalid');
            const p = document.createElement('div');
            p.className = 'ce-err';
            p.textContent = Array.isArray(pesan) ? pesan[0] : pesan;
            field.appendChild(p);
            pertama ??= el;
        });
        pertama?.focus();
    }

    function buka(btn) {
        lastFocus = btn;
        action = btn.dataset.action;
        const isian = JSON.parse(btn.dataset.isian || '{}');
        bersihkanError();
        Object.entries(isian).forEach(([k, v]) => { if (input(k)) input(k).value = v ?? ''; });
        const perbarui = btn.dataset.terbit === '1';
        document.getElementById('ce-title').textContent = perbarui ? 'Edit Sertifikat' : 'Terbitkan Sertifikat';
        document.getElementById('ce-student').textContent = btn.dataset.nama + ' · Sertifikat Penyelesaian Magang';
        tombol.querySelector('span').textContent = perbarui ? 'Simpan Perubahan & Perbarui PDF' : 'Simpan & Terbitkan PDF';
        status('Perubahan di kiri langsung terlihat di sertifikat.');
        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        perbaruiPratinjau();
        SertifikatBPS.sesuaikan(cert.parentElement);
        input('nama_penerima').focus();
    }

    function tutup() {
        if (sibuk) return;
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        lastFocus?.focus();
    }

    document.querySelectorAll('.ps-open-cert').forEach(b => b.addEventListener('click', () => buka(b)));
    modal.querySelectorAll('[data-ce-close]').forEach(b => b.addEventListener('click', tutup));
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && modal.classList.contains('open')) tutup(); });
    form.addEventListener('input', e => {
        e.target.closest('.ce-field')?.classList.remove('is-invalid');
        e.target.closest('.ce-field')?.querySelector('.ce-err')?.remove();
        perbaruiPratinjau();
    });
    form.addEventListener('submit', e => e.preventDefault());

    tombol.addEventListener('click', async () => {
        if (sibuk) return;
        bersihkanError();
        sibuk = true;
        tombol.disabled = true;
        status('Menyimpan data sertifikat...', 'bi-hourglass-split');
        try {
            const res = await fetch(action, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form),
            });
            const data = await res.json().catch(() => ({}));
            if (res.status === 422) {
                status('Periksa kembali isian yang ditandai merah.', 'bi-exclamation-circle', true);
                tampilkanError(data.errors);
                return;
            }
            if (!res.ok) {
                status(data.message || 'Sertifikat gagal disimpan. Coba lagi.', 'bi-exclamation-circle', true);
                return;
            }

            status('Data tersimpan. Membuat PDF sertifikat...', 'bi-hourglass-split');
            try {
                const blob = await SertifikatBPS.buatPdf(cert);
                const unggah = new FormData();
                unggah.append('pdf', blob, 'sertifikat.pdf');
                const up = await fetch(data.pdf_upload, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                    body: unggah,
                });
                if (!up.ok) throw new Error('unggah');
                status('Sertifikat dan PDF tersimpan.', 'bi-check-circle');
            } catch (err) {
                alert('Data sertifikat sudah tersimpan, tetapi PDF gagal dibuat atau diunggah. Buka editor lalu simpan sekali lagi untuk membuat ulang PDF.');
            }
            window.location.href = data.kembali;
        } catch (err) {
            status('Koneksi terputus. Sertifikat belum tersimpan.', 'bi-wifi-off', true);
        } finally {
            sibuk = false;
            tombol.disabled = false;
        }
    });
});
</script>
