{{-- Kelompok isian yang sama di editor LoA dan Surat Selesai Magang. $bagian: nomor | pembimbing | penutup --}}
@if($bagian === 'nomor')
    <div class="le-group">
        <h4><i class="bi bi-hash"></i> Nomor &amp; Tanggal Surat</h4>
        <div class="le-field">
            <label for="{{ $p }}-nomor_urut">Nomor Surat <b>*</b></label>
            <div class="le-nomor">
                <span class="tetap">B-</span>
                <input id="{{ $p }}-nomor_urut" name="nomor_urut" maxlength="20" placeholder="226" style="width:64px">
                <span class="tetap">/35790/</span>
                <input id="{{ $p }}-kode_klasifikasi" name="kode_klasifikasi" maxlength="30" placeholder="HM.340" style="width:78px">
                <span class="tetap">/<span data-nomor-tahun>{{ now()->year }}</span></span>
            </div>
            <div class="le-hint">Hasil: <code data-nomor-hasil>B-/35790/HM.340/{{ now()->year }}</code></div>
        </div>
        <div class="le-field"><label for="{{ $p }}-tanggal_surat">Tanggal Surat <b>*</b></label><input id="{{ $p }}-tanggal_surat" name="tanggal_surat" type="date"></div>
    </div>
@elseif($bagian === 'pembimbing')
    <div class="le-group">
        <h4><i class="bi bi-person-workspace"></i> Pembimbing Lapangan</h4>
        <div class="le-field"><label for="{{ $p }}-nama_pembimbing">Nama Pembimbing @if($wajibPembimbing ?? true)<b>*</b>@endif</label><input id="{{ $p }}-nama_pembimbing" name="nama_pembimbing" maxlength="150"></div>
        <div class="le-field"><label for="{{ $p }}-jabatan_pembimbing">Jabatan</label><input id="{{ $p }}-jabatan_pembimbing" name="jabatan_pembimbing" maxlength="150" placeholder="Statistisi Ahli Pertama"></div>
        <div class="le-field"><label for="{{ $p }}-nip_pembimbing">NIP</label><input id="{{ $p }}-nip_pembimbing" name="nip_pembimbing" maxlength="50"></div>
    </div>
@else
    <div class="le-group">
        <h4><i class="bi bi-chat-left-text"></i> Catatan untuk Mahasiswa</h4>
        <div class="le-field"><label for="{{ $p }}-catatan_admin">Catatan (opsional, tidak tercetak di surat)</label><textarea id="{{ $p }}-catatan_admin" name="catatan_admin" maxlength="2000"></textarea></div>
    </div>

    <div class="le-group">
        <h4><i class="bi bi-pen"></i> Penandatangan <span class="le-lock"><i class="bi bi-lock-fill"></i> Terkunci</span></h4>
        <div class="le-field"><label for="{{ $p }}-jabatan_pj">Jabatan</label><input id="{{ $p }}-jabatan_pj" value="{{ config('sertifikat.jabatan') }}" readonly tabindex="-1"></div>
        <div class="le-field"><label for="{{ $p }}-nama_pj">Nama Pejabat</label><input id="{{ $p }}-nama_pj" value="{{ \App\Support\SuratDinas::namaPejabat() }}" readonly tabindex="-1"></div>
        <div class="le-field"><label for="{{ $p }}-nip_pj">NIP</label><input id="{{ $p }}-nip_pj" value="{{ config('sertifikat.nip') }}" readonly tabindex="-1"></div>
        @if(\App\Support\Penandatangan::gambarLengkap())
            <p class="le-note"><i class="bi bi-patch-check-fill"></i> Tanda tangan dan stempel otomatis terpasang di surat.</p>
        @else
            <p class="le-note le-note-warn"><i class="bi bi-exclamation-triangle-fill"></i> File tanda tangan/stempel belum terpasang di server (storage/app/private/penandatangan).</p>
        @endif
    </div>
@endif
