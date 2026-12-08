{{-- Partial tab "Surat Keterangan" pada halaman Penilaian & Sertifikat.
     Memakai komponen .ps-* dari admin/penilaian/index agar tampilan seragam. --}}
@php
    $labelPelaksanaan = ['belum_mulai' => 'Belum Mulai', 'berlangsung' => 'Berlangsung', 'selesai' => 'Selesai'];

    // Tautan apa pun selama URL http/https yang aman (lihat App\Support\Tautan).
    $linkAman = fn (?string $url): bool => \App\Support\Tautan::valid($url);
@endphp

<div class="ps-panel">
    <div class="ps-panel-head">
        <div>
            <h2>Daftar Surat Keterangan Mahasiswa</h2>
            <p>Terbitkan Surat Diterima Magang (LoA) atas permintaan mahasiswa dan Surat Selesai Magang setelah magang selesai.</p>
        </div>
        <a class="ps-btn" href="{{ route('admin.penilaian.index', ['tab' => 'surat', 'surat_status' => 'loa_menunggu']) }}"><i class="bi bi-funnel"></i> Lihat LoA Menunggu</a>
    </div>

    <form class="ps-filter" method="GET" action="{{ route('admin.penilaian.index') }}">
        <input type="hidden" name="tab" value="surat">
        <div class="ps-field">
            <label for="su-q">Cari Mahasiswa</label>
            <input id="su-q" type="search" name="surat_q" class="ps-input" placeholder="Nama, NIM, kampus, atau nomor surat..." value="{{ request('surat_q') }}">
        </div>
        <div class="ps-field">
            <label for="su-status">Status Surat</label>
            <select id="su-status" name="surat_status" class="ps-select">
                <option value="">Semua Status</option>
                @foreach(['loa_menunggu' => 'Permintaan LoA Menunggu', 'siap_selesai' => 'Siap Surat Selesai Magang', 'terbit' => 'Ada Surat Terbit', 'belum' => 'Belum Ada Surat'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('surat_status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="ps-buttons">
            <button type="submit" class="ps-btn">Cari / Filter</button>
            <a class="ps-btn ps-btn-light" href="{{ route('admin.penilaian.index', ['tab' => 'surat']) }}">Reset</a>
        </div>
    </form>

    <div class="ps-table-wrap">
        <table class="ps-table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Mahasiswa</th>
                    <th>Tim Kerja</th>
                    <th>Status Magang</th>
                    <th>Surat Diterima (LoA)</th>
                    <th>Surat Selesai Magang</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($suratRows as $pengajuan)
                @php
                    $akun = $pengajuan->user;
                    $nama = $akun?->mahasiswa?->nama ?: ($akun?->name ?? 'Mahasiswa tidak ditemukan');
                    $inisial = collect(preg_split('/\s+/', trim($nama)))->filter()->take(2)
                        ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))->implode('');
                    $loa = $pengajuan->suratKeterangans->firstWhere('jenis_surat', 'loa');
                    $selesai = $pengajuan->suratKeterangans->firstWhere('jenis_surat', 'selesai_magang');
                    $magangSelesai = $pengajuan->status_pelaksanaan === 'selesai';
                    $bisaLoa = $loa && $loa->status === 'draft';
                    $bisaSelesai = $magangSelesai && $selesai?->status !== 'terbit';
                @endphp
                <tr>
                    <td>{{ ($suratRows->firstItem() ?? 1) + $loop->index }}</td>
                    <td>
                        <div class="ps-student">
                            <x-avatar class="ps-avatar" :mahasiswa="$akun?->mahasiswa" :nama="$nama" />
                            <div>
                                <div class="ps-name">{{ $nama }}</div>
                                <div class="ps-sub">{{ $akun?->mahasiswa?->nim ?: ($akun?->email ?? '-') }}</div>
                                @if($akun?->mahasiswa?->perguruan_tinggi)
                                    <div class="ps-sub">{{ $akun->mahasiswa->perguruan_tinggi }}</div>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td>{{ $pengajuan->nama_penempatan ?? 'Belum ditentukan' }}</td>
                    <td>
                        <span class="ps-badge {{ $magangSelesai ? 'ps-done' : 'ps-wait' }}">{{ $labelPelaksanaan[$pengajuan->status_pelaksanaan] ?? '-' }}</span>
                    </td>

                    {{-- LoA --}}
                    <td>
                        @if(!$loa)
                            <span class="ps-badge ps-empty-status">Belum Diminta</span>
                        @elseif($loa->status === 'terbit')
                            <span class="ps-badge ps-done">Terbit</span>
                            @if($loa->nomor_surat)<div class="ps-sub" style="margin-top:6px">{{ $loa->nomor_surat }}</div>@endif
                            @if($linkAman($loa->file_url))<div style="margin-top:5px"><a class="ps-link" href="{{ $loa->file_url }}" target="_blank" rel="noopener noreferrer">Buka Dokumen</a></div>@endif
                            @if($loa->diterbitkan_at)<div class="ps-date">{{ $loa->diterbitkan_at->format('d/m/Y H:i') }}</div>@endif
                        @else
                            <span class="ps-badge ps-wait">Menunggu Admin</span>
                            @if($loa->deskripsi)<div class="ps-description"><strong>Keperluan:</strong> {{ $loa->deskripsi }}</div>@endif
                            <div class="ps-date">Diminta {{ $loa->created_at?->format('d/m/Y H:i') ?? '-' }}</div>
                        @endif
                    </td>

                    {{-- Surat selesai magang --}}
                    <td>
                        @if($selesai?->status === 'terbit')
                            <span class="ps-badge ps-done">Terbit</span>
                            @if($selesai->nomor_surat)<div class="ps-sub" style="margin-top:6px">{{ $selesai->nomor_surat }}</div>@endif
                            @if($linkAman($selesai->file_url))<div style="margin-top:5px"><a class="ps-link" href="{{ $selesai->file_url }}" target="_blank" rel="noopener noreferrer">Buka Dokumen</a></div>@endif
                            @if($selesai->diterbitkan_at)<div class="ps-date">{{ $selesai->diterbitkan_at->format('d/m/Y H:i') }}</div>@endif
                        @elseif($magangSelesai)
                            <span class="ps-badge ps-wait">Siap Diterbitkan</span>
                        @else
                            <span class="ps-sub"><i class="bi bi-lock"></i> Menunggu magang selesai</span>
                        @endif
                    </td>

                    <td>
                        <div class="ps-buttons">
                            @if($bisaLoa)
                                <button type="button" class="ps-btn ps-open-surat"
                                    data-action="{{ route('admin.surat.terbitkan', $pengajuan->id) }}"
                                    data-id="{{ $pengajuan->id }}"
                                    data-jenis="loa"
                                    data-nama="{{ $nama }}"
                                    data-url="{{ $loa->file_url ?? '' }}"
                                    data-nomor="{{ $loa->nomor_surat ?? '' }}"
                                    data-catatan="{{ $loa->catatan_admin ?? '' }}">Terbitkan LoA</button>
                            @endif
                            @if($bisaSelesai)
                                <button type="button" class="ps-btn ps-btn-outline ps-open-surat"
                                    data-action="{{ route('admin.surat.terbitkan', $pengajuan->id) }}"
                                    data-id="{{ $pengajuan->id }}"
                                    data-jenis="selesai_magang"
                                    data-nama="{{ $nama }}"
                                    data-url="{{ $selesai->file_url ?? '' }}"
                                    data-nomor="{{ $selesai->nomor_surat ?? '' }}"
                                    data-catatan="{{ $selesai->catatan_admin ?? '' }}">Terbitkan Surat Selesai</button>
                            @endif
                            @if(!$bisaLoa && !$bisaSelesai)
                                <span class="ps-sub">Tidak ada tindakan</span>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="ps-empty"><strong>Belum Ada Data</strong>Belum ada mahasiswa diterima yang sesuai dengan pencarian atau filter.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($suratRows->total() > 0)
        <div class="ps-footer">
            <span>Menampilkan {{ $suratRows->firstItem() }}–{{ $suratRows->lastItem() }} dari {{ $suratRows->total() }} data</span>
            @if($suratRows->hasPages())<div>{{ $suratRows->links() }}</div>@endif
        </div>
    @endif
</div>

<div class="ps-panel">
    <div class="ps-panel-head">
        <div>
            <h2>Alur Penerbitan Surat</h2>
            <p>LoA diterbitkan setelah mahasiswa mengajukan permintaan. Surat Selesai Magang dibuat Admin dan baru dapat diterbitkan setelah magang ditandai selesai di menu Penempatan. Siapkan PDF final di Google Drive resmi BPS dan beri akses kepada mahasiswa terkait.</p>
        </div>
        <span class="ps-badge ps-done">Berbasis Tautan</span>
    </div>
</div>

{{-- MODAL TERBITKAN SURAT --}}
<div id="ps-surat-modal" class="ps-modal" role="dialog" aria-modal="true" aria-labelledby="ps-surat-title" aria-hidden="true">
    <div class="ps-modal-card">
        <div class="ps-modal-head">
            <div><h3 id="ps-surat-title">Terbitkan Surat</h3><p id="ps-surat-student"></p></div>
            <button type="button" class="ps-close ps-surat-close" aria-label="Tutup modal">&times;</button>
        </div>
        <form id="ps-surat-form" method="POST">
            @csrf
            <input type="hidden" name="surat_form_id" id="ps-surat-id">
            <input type="hidden" name="jenis_surat" id="ps-surat-jenis">
            <div class="ps-modal-body">
                <div class="ps-info-item" style="margin-bottom:16px">Setelah diterbitkan, tautan langsung tersedia di akun mahasiswa dan status surat tidak dapat diubah dari halaman ini.</div>
                <div class="ps-field">
                    <label for="ps-surat-nomor">Nomor Surat (opsional)</label>
                    <input class="ps-input" id="ps-surat-nomor" name="nomor_surat" maxlength="255" placeholder="Contoh: B-123/35790/KP.650/2026">
                </div>
                <div class="ps-field">
                    <label for="ps-surat-url">Tautan Dokumen Surat *</label>
                    <input class="ps-input" id="ps-surat-url" name="file_url" type="url" required maxlength="2000" placeholder="https://drive.google.com/file/d/.../view">
                    <div class="ps-hint">Boleh dari Google Drive, OneDrive, atau layanan lain. Pastikan mahasiswa memiliki akses.</div>
                </div>
                <div class="ps-field">
                    <label for="ps-surat-catatan">Catatan untuk Mahasiswa (opsional)</label>
                    <textarea class="ps-textarea" id="ps-surat-catatan" name="catatan_admin" maxlength="2000"></textarea>
                </div>
                <div class="ps-modal-actions">
                    <button type="button" class="ps-btn ps-btn-light ps-surat-close">Batal</button>
                    <button type="submit" class="ps-btn" id="ps-surat-submit">Terbitkan Surat</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('ps-surat-modal');
    const form = document.getElementById('ps-surat-form');
    if (!modal || !form) return;

    const field = id => document.getElementById('ps-surat-' + id);
    const judul = { loa: 'Terbitkan Surat Diterima (LoA)', selesai_magang: 'Terbitkan Surat Selesai Magang' };
    const old = {{ \Illuminate\Support\Js::from([
        'id' => old('surat_form_id'),
        'jenis' => old('jenis_surat'),
        'url' => old('file_url'),
        'nomor' => old('nomor_surat'),
        'catatan' => old('catatan_admin'),
        'errors' => $errors->any(),
    ]) }};
    let previousFocus = null;

    function openModal(button, restore = false) {
        previousFocus = button;
        form.reset();
        form.action = button.dataset.action;
        field('id').value = button.dataset.id;
        field('jenis').value = button.dataset.jenis;
        field('title').textContent = judul[button.dataset.jenis] || 'Terbitkan Surat';
        field('submit').textContent = field('title').textContent;
        field('student').textContent = button.dataset.nama;
        for (const key of ['url', 'nomor', 'catatan']) {
            field(key).value = restore ? (old[key] ?? '') : (button.dataset[key] ?? '');
        }
        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        field('url').focus();
    }

    function closeModal() {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        if (previousFocus) previousFocus.focus();
    }

    const buttons = Array.from(document.querySelectorAll('.ps-open-surat'));
    buttons.forEach(button => button.addEventListener('click', () => openModal(button)));
    document.querySelectorAll('.ps-surat-close').forEach(button => button.addEventListener('click', closeModal));
    modal.addEventListener('click', event => { if (event.target === modal) closeModal(); });
    document.addEventListener('keydown', event => {
        if (modal.classList.contains('open') && event.key === 'Escape') closeModal();
    });
    form.addEventListener('submit', event => {
        if (!confirm('Terbitkan surat dan kirim tautan kepada mahasiswa? Pastikan dokumen sudah final.')) event.preventDefault();
    });

    // Buka kembali modal yang gagal divalidasi beserta isiannya.
    if (old.errors && old.id && old.jenis) {
        const target = buttons.find(b => b.dataset.id === String(old.id) && b.dataset.jenis === old.jenis);
        if (target) openModal(target, true);
    }
});
</script>
