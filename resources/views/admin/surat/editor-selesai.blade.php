{{--
    Editor Surat Keterangan Selesai Magang BPS Kota Batu (tab Surat Keterangan > Surat Selesai Magang).
    Kiri: isian; kanan: pratinjau langsung dari template yang sama dengan PDF.
    Logika editor ada di public/js/surat-bps.js (SuratBPS.pasangEditor).
--}}
@include('admin.surat.editor-gaya')

<div id="ls-modal" class="le-modal" role="dialog" aria-modal="true" aria-labelledby="ls-title" aria-hidden="true">
    <div class="le-card">
        <div class="le-head">
            <div><h3 id="ls-title" data-editor-judul>Terbitkan Surat Selesai Magang</h3><p data-editor-sub></p></div>
            <button type="button" class="le-close" data-editor-tutup aria-label="Tutup">&times;</button>
        </div>

        <form class="le-body" novalidate>
            @csrf
            <div class="le-form">
                <div class="le-permintaan" data-editor-permintaan hidden></div>

                @include('admin.surat.editor-umum', ['bagian' => 'nomor', 'p' => 'ls'])

                <div class="le-group">
                    <h4><i class="bi bi-person-badge"></i> Data Mahasiswa</h4>
                    <div class="le-field"><label for="ls-nama_mahasiswa">Nama Mahasiswa <b>*</b></label><input id="ls-nama_mahasiswa" name="nama_mahasiswa" maxlength="150"></div>
                    <div class="le-field"><label for="ls-nim">NIM <b>*</b></label><input id="ls-nim" name="nim" maxlength="50"></div>
                    <div class="le-field"><label for="ls-program_studi">Program Studi <b>*</b></label><input id="ls-program_studi" name="program_studi" maxlength="150"></div>
                    <div class="le-field"><label for="ls-nama_kampus">Perguruan Tinggi <b>*</b></label><input id="ls-nama_kampus" name="nama_kampus" maxlength="150"></div>
                </div>

                <div class="le-group">
                    <h4><i class="bi bi-calendar2-check"></i> Pelaksanaan Magang</h4>
                    <div class="le-row">
                        <div class="le-field"><label for="ls-tanggal_mulai">Tanggal Mulai <b>*</b></label><input id="ls-tanggal_mulai" name="tanggal_mulai" type="date"></div>
                        <div class="le-field"><label for="ls-tanggal_selesai">Tanggal Selesai <b>*</b></label><input id="ls-tanggal_selesai" name="tanggal_selesai" type="date"></div>
                    </div>
                    <div class="le-field"><label for="ls-nama_tim_kerja">Tim Kerja Penempatan</label><input id="ls-nama_tim_kerja" name="nama_tim_kerja" maxlength="200"></div>
                </div>

                @include('admin.surat.editor-umum', ['bagian' => 'pembimbing', 'p' => 'ls', 'wajibPembimbing' => false])
                @include('admin.surat.editor-umum', ['bagian' => 'penutup', 'p' => 'ls'])
            </div>

            <div class="le-preview">
                <div class="le-preview-label"><span></span> Pratinjau langsung — sama persis dengan PDF</div>
                <div class="bps-surat-frame"><x-surat-selesai id="ls-surat" /></div>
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
    // "ditempatkan pada Tim Kerja X"; nama yang sudah diawali Sub/Tim/Bagian tidak diberi awalan lagi.
    const penempatan = tim => !tim ? '' : ', ditempatkan pada ' + (/^(sub|tim|bagian)\b/i.test(tim) ? '' : 'Tim Kerja ') + tim;

    SuratBPS.pasangEditor({
        modal: 'ls-modal',
        tombol: '.ps-open-selesai',
        namaPdf: 'surat-selesai-magang.pdf',
        subjudul: 'Surat Keterangan Selesai Magang',
        judul: terbit => terbit ? 'Edit Surat Selesai Magang' : 'Terbitkan Surat Selesai Magang',
        pratinjau: v => {
            const pembimbing = SuratBPS.kalimatPembimbing(v('nama_pembimbing'), v('jabatan_pembimbing'), v('nip_pembimbing'));
            return {
                nama: v('nama_mahasiswa'), nim: v('nim'), prodi: v('program_studi'), kampus: v('nama_kampus'),
                mulai: v('tanggal_mulai'), selesai: v('tanggal_selesai'),
                penempatan: penempatan(v('nama_tim_kerja')) + (pembimbing ? ' dengan pembimbing lapangan ' + pembimbing : ''),
            };
        },
    });
});
</script>
