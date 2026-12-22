{{--
    Editor Surat Diterima Magang (LoA) BPS Kota Batu (tab Surat Keterangan > LoA).
    Kiri: isian; kanan: pratinjau langsung dari template yang sama dengan PDF.
    Logika editor ada di public/js/surat-bps.js (SuratBPS.pasangEditor).
--}}
@include('admin.surat.editor-gaya')

<div id="le-modal" class="le-modal" role="dialog" aria-modal="true" aria-labelledby="le-title" aria-hidden="true">
    <div class="le-card">
        <div class="le-head">
            <div><h3 id="le-title" data-editor-judul>Terbitkan Surat Diterima Magang (LoA)</h3><p data-editor-sub></p></div>
            <button type="button" class="le-close" data-editor-tutup aria-label="Tutup">&times;</button>
        </div>

        <form class="le-body" novalidate>
            @csrf
            <div class="le-form">
                <div class="le-permintaan" data-editor-permintaan hidden></div>

                @include('admin.surat.editor-umum', ['bagian' => 'nomor', 'p' => 'le'])

                <div class="le-group">
                    <h4><i class="bi bi-send"></i> Tujuan Surat</h4>
                    <div class="le-field"><label for="le-tujuan_surat">Yth. (Jabatan) <b>*</b></label><input id="le-tujuan_surat" name="tujuan_surat" maxlength="150" placeholder="Dekan"></div>
                    <div class="le-field"><label for="le-nama_kampus">Perguruan Tinggi <b>*</b></label><input id="le-nama_kampus" name="nama_kampus" maxlength="150"></div>
                    <div class="le-field"><label for="le-fakultas">Fakultas</label><input id="le-fakultas" name="fakultas" maxlength="150" placeholder="Fakultas Vokasi"></div>
                </div>

                <div class="le-group">
                    <h4><i class="bi bi-envelope-paper"></i> Surat Permohonan dari Kampus</h4>
                    <div class="le-field"><label for="le-nomor_surat_kampus">Nomor Surat Kampus <b>*</b></label><input id="le-nomor_surat_kampus" name="nomor_surat_kampus" maxlength="150"></div>
                    <div class="le-field"><label for="le-tanggal_surat_kampus">Tanggal Surat Kampus <b>*</b></label><input id="le-tanggal_surat_kampus" name="tanggal_surat_kampus" type="date"></div>
                </div>

                <div class="le-group">
                    <h4><i class="bi bi-person-badge"></i> Data Mahasiswa</h4>
                    <div class="le-field"><label for="le-nama_mahasiswa">Nama Mahasiswa <b>*</b></label><input id="le-nama_mahasiswa" name="nama_mahasiswa" maxlength="150"></div>
                    <div class="le-field"><label for="le-nim">NIM <b>*</b></label><input id="le-nim" name="nim" maxlength="50"></div>
                    <div class="le-row">
                        <div class="le-field"><label for="le-tanggal_mulai">Tanggal Mulai <b>*</b></label><input id="le-tanggal_mulai" name="tanggal_mulai" type="date"></div>
                        <div class="le-field"><label for="le-tanggal_selesai">Tanggal Selesai <b>*</b></label><input id="le-tanggal_selesai" name="tanggal_selesai" type="date"></div>
                    </div>
                </div>

                @include('admin.surat.editor-umum', ['bagian' => 'pembimbing', 'p' => 'le'])
                @include('admin.surat.editor-umum', ['bagian' => 'penutup', 'p' => 'le'])
            </div>

            <div class="le-preview">
                <div class="le-preview-label"><span></span> Pratinjau langsung — sama persis dengan PDF</div>
                <div class="bps-surat-frame"><x-surat-loa id="le-surat" /></div>
            </div>
        </form>

        <div class="le-foot">
            <div class="le-status" data-editor-status role="status"><i class="bi bi-info-circle"></i> Perubahan di kiri langsung terlihat di surat.</div>
            <div class="le-actions">
                <button type="button" class="le-btn le-btn-light" data-editor-tutup>Batal</button>
                <button type="button" class="le-btn le-btn-primary" data-editor-simpan><i class="bi bi-file-earmark-pdf"></i> <span>Simpan &amp; Terbitkan PDF</span></button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    SuratBPS.pasangEditor({
        modal: 'le-modal',
        tombol: '.ps-open-loa',
        namaPdf: 'loa.pdf',
        subjudul: 'Tanggapan Permohonan Magang',
        judul: terbit => terbit ? 'Edit Surat Diterima Magang (LoA)' : 'Terbitkan Surat Diterima Magang (LoA)',
        pratinjau: v => ({
            tujuan: v('tujuan_surat'), kampus: v('nama_kampus'),
            nomor_kampus: v('nomor_surat_kampus'), tanggal_kampus: v('tanggal_surat_kampus'),
            nama: v('nama_mahasiswa'), nim: v('nim'), asal: v('fakultas') ? ' dari ' + v('fakultas') : '',
            mulai: v('tanggal_mulai'), selesai: v('tanggal_selesai'),
            pembimbing: SuratBPS.kalimatPembimbing(v('nama_pembimbing'), v('jabatan_pembimbing'), v('nip_pembimbing')),
        }),
    });
});
</script>
