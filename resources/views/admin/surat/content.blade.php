{{-- Partial: resources/views/admin/surat/content.blade.php --}}
<style>
    .su-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px;margin-bottom:18px}
    .su-stat{background:#fff;border:1px solid #e2e8f0;border-radius:13px;padding:17px}
    .su-stat small{display:block;color:#64748b;font-size:11px;margin-bottom:8px}
    .su-stat strong{font-size:23px;color:#163f71}
    .su-filters{display:grid;grid-template-columns:minmax(180px,1fr) 180px 150px auto;gap:10px;align-items:end}
    .su-record{border:1px solid #e2e8f0;border-radius:11px;margin:13px 0;overflow:hidden}
    .su-top{padding:15px;display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px}
    .su-name{color:#163f71;font-weight:700;font-size:13px}
    .su-muted{color:#64748b;font-size:11px;line-height:1.7;margin-top:5px}
    .su-detail summary{cursor:pointer;background:#f8fafc;color:#2563eb;padding:12px 15px;font-weight:700}
    .su-body{padding:16px;border-top:1px solid #e2e8f0}
    .su-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px}
    .su-field{margin-bottom:13px}
    .su-field label{display:block;font-size:11px;font-weight:700;color:#475569;margin-bottom:6px}
    .su-field input,.su-field textarea,.su-field select{width:100%;border:1px solid #dbe3ee;border-radius:8px;background:#fff;padding:10px 12px;font:12px Arial,sans-serif;color:#334155;min-height:39px}
    .su-field textarea{min-height:74px;resize:vertical;line-height:1.6}
    .su-description{white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.7;color:#475569;background:#f8fafc;padding:12px;border-radius:9px;border:1px solid #e2e8f0;margin:8px 0 18px}
    .su-status{display:inline-flex;border-radius:20px;padding:6px 10px;font-size:10px;font-weight:700;color:#b45309;background:#fff7ed}
    .su-status.done{color:#047857;background:#ecfdf5}
    .su-green{background:#059669}.su-green:hover{background:#047857}
    .su-actions{display:flex;flex-wrap:wrap;gap:9px;margin-top:12px}
    .su-help{font-size:11px;color:#64748b;line-height:1.6;margin-top:7px}
    .su-section{margin-top:16px;padding-top:15px;border-top:1px solid #e2e8f0}
    @media(max-width:950px){.su-summary{grid-template-columns:repeat(2,1fr)}.su-filters{grid-template-columns:1fr 1fr}}
    @media(max-width:650px){.su-summary,.su-filters,.su-grid{grid-template-columns:1fr}}
</style>

<div class="su-summary">
    <div class="su-stat"><small>Total Surat</small><strong>{{ $suratStats['total'] ?? 0 }}</strong></div>
    <div class="su-stat"><small>Permintaan LoA Menunggu</small><strong>{{ $suratStats['loa_menunggu'] ?? 0 }}</strong></div>
    <div class="su-stat"><small>Surat Selesai Magang</small><strong>{{ $suratStats['selesai'] ?? 0 }}</strong></div>
    <div class="su-stat"><small>Dokumen Terbit</small><strong>{{ $suratStats['terbit'] ?? 0 }}</strong></div>
</div>

<div class="ps-panel">
    <div class="ps-panel-head"><div>
        <h2>Surat Keterangan Magang</h2>
        <p>Kelola permintaan LoA dan penerbitan Surat Selesai Magang melalui link Google Drive.</p>
    </div><span class="ps-badge ps-done">Terhubung Database</span></div>
    <form method="GET" action="{{ route('admin.penilaian.index') }}" class="su-filters">
        <input type="hidden" name="tab" value="surat">
        <div class="su-field"><label for="su-q">Cari Mahasiswa</label><input id="su-q" type="search" name="surat_q" value="{{ request('surat_q') }}" placeholder="Nama, NIM, kampus, nomor surat"></div>
        <div class="su-field"><label for="su-jenis">Jenis Surat</label><select id="su-jenis" name="surat_jenis">
            <option value="semua">Semua Jenis</option>
            <option value="loa" @selected(request('surat_jenis') === 'loa')>Surat Diterima (LoA)</option>
            <option value="selesai_magang" @selected(request('surat_jenis') === 'selesai_magang')>Surat Selesai Magang</option>
        </select></div>
        <div class="su-field"><label for="su-status">Status</label><select id="su-status" name="surat_status">
            <option value="semua">Semua Status</option>
            <option value="draft" @selected(request('surat_status') === 'draft')>Menunggu Admin</option>
            <option value="terbit" @selected(request('surat_status') === 'terbit')>Terbit</option>
        </select></div>
        <div class="ps-buttons"><button type="submit" class="ps-btn">Cari / Filter</button><a href="{{ route('admin.penilaian.index',['tab'=>'surat']) }}" class="ps-btn ps-btn-light">Reset</a></div>
    </form>
</div>

<div class="ps-panel">
    <div class="ps-panel-head"><div><h2>Daftar Permintaan dan Dokumen</h2><p>Permintaan LoA mahasiswa yang sudah diterima akan muncul di sini.</p></div></div>
    @forelse($suratRows as $item)
        <div class="su-record">
            <div class="su-top">
                <div><div class="su-name">{{ $item->nama_mahasiswa }}</div>
                    <div class="su-muted">{{ $item->nim ?: 'NIM belum tersedia' }} · {{ $item->nama_kampus ?: 'Kampus belum tersedia' }}</div>
                    <div style="margin-top:7px"><span class="ps-badge ps-empty-status">{{ $item->jenis_surat === 'loa' ? 'Surat Diterima Magang (LoA)' : 'Surat Selesai Magang' }}</span></div>
                </div>
                <div><span class="su-status {{ $item->status === 'terbit' ? 'done' : '' }}">{{ $item->status === 'terbit' ? 'Sudah Terbit' : 'Menunggu Admin' }}</span>
                    <div class="su-muted">{{ $item->created_at?->format('d/m/Y H:i') ?? '-' }}</div></div>
            </div>
            <details class="su-detail">
                <summary>Lihat Detail & Kelola Surat</summary>
                <div class="su-body">
                    <strong style="color:#163f71">Keperluan / Deskripsi</strong>
                    <div class="su-description">{{ $item->deskripsi ?: 'Belum ada deskripsi.' }}</div>
                    @if($item->status === 'draft')
                        <form method="POST" action="{{ route('admin.surat.terbitkan', $item->pengajuan_id) }}" onsubmit="return confirm('Kirim link surat ke mahasiswa dan terbitkan sekarang?')">
                            @csrf
                            <input type="hidden" name="jenis_surat" value="{{ $item->jenis_surat }}">
                            <div class="su-field">
                                <label for="su-link-{{ $item->id }}">Link Google Drive Surat</label>
                                <input id="su-link-{{ $item->id }}" type="url" name="file_url" value="{{ old('file_url', $item->file_url) }}" placeholder="https://drive.google.com/file/d/..." maxlength="2000" required>
                                <div class="su-help">Pastikan file sudah final dan mahasiswa memiliki izin untuk membukanya.</div>
                            </div>
                            <div class="su-actions">
                                <button class="ps-btn su-green" type="submit">Kirim Link ke Mahasiswa</button>
                            </div>
                        </form>
                    @else
                        @if($item->file_url)
                            <a class="ps-btn su-green" href="{{ $item->file_url }}" target="_blank" rel="noopener noreferrer">Buka Dokumen Google Drive</a>
                        @endif
                    @endif
                </div>
            </details>
        </div>
    @empty
        <div class="ps-empty"><strong>Belum Ada Surat</strong>Permintaan LoA atau surat selesai magang akan tampil di sini.</div>
    @endforelse
    @if($suratRows->hasPages())<div class="ps-footer">{{ $suratRows->links() }}</div>@endif
</div>

<div class="ps-panel">
    <div class="ps-panel-head"><div><h2>Kirim Surat Keterangan Selesai Magang</h2><p>Surat ini dibuat Admin, bukan diajukan Mahasiswa. Hanya terbitkan setelah magang benar-benar selesai.</p></div></div>
    @forelse($suratPengajuans as $pengajuan)
        @php $mhs = $pengajuan->user?->mahasiswa; @endphp
        <details class="su-detail su-record">
            <summary>{{ $mhs?->nama ?: ($pengajuan->user?->name ?: 'Mahasiswa') }} — Kirim Surat Selesai Magang</summary>
            <div class="su-body">
                <form method="POST" action="{{ route('admin.surat.terbitkan', $pengajuan->id) }}" onsubmit="return confirm('Terbitkan Surat Selesai Magang dan kirim link kepada mahasiswa? Pastikan mahasiswa sudah menyelesaikan magang.')">
                    @csrf
                    <input type="hidden" name="jenis_surat" value="selesai_magang">
                    <div class="su-field">
                        <label>Link Google Drive Surat Selesai Magang</label>
                        <input type="url" name="file_url" placeholder="https://drive.google.com/file/d/..." maxlength="2000" required>
                        <div class="su-help">Surat harus sudah final dan masa magang mahasiswa sudah selesai.</div>
                    </div>
                    <button class="ps-btn su-green" type="submit">Kirim Link Surat Selesai Magang</button>
                </form>
                <p class="su-help">Setelah dikirim, surat langsung berstatus Terbit dan dapat dibuka mahasiswa.</p>
            </div>
        </details>
    @empty
        <p class="su-help">Tidak ada pengajuan magang diterima yang membutuhkan draft baru.</p>
    @endforelse
</div>
