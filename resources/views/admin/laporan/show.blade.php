@extends('layouts.admin')

@section('title', 'Detail Laporan Magang - SIMASTA')
@section('page-title', 'Detail Laporan Magang')

@section('content')
@php
    $akun = $laporan->user;
    $mhs = $akun?->mahasiswa;
    $pengajuan = $laporan->pengajuan;
    $nama = $mhs?->nama ?: ($akun?->name ?? 'Mahasiswa');

    $badge = [
        'menunggu'  => ['ld-wait', 'Menunggu Pemeriksaan'],
        'ditinjau'  => ['ld-info', 'Sedang Ditinjau'],
        'revisi'    => ['ld-danger', 'Perlu Revisi'],
        'disetujui' => ['ld-done', 'Disetujui'],
    ];
    [$kelasStatus, $teksStatus] = $badge[$laporan->status] ?? ['ld-muted', $laporan->status_label];

    $url = $laporan->file_url;
    $parts = $url ? parse_url($url) : false;
    $urlAman = is_array($parts) && strtolower($parts['scheme'] ?? '') === 'https'
        && !isset($parts['user']) && !isset($parts['pass']);

    $bisaDiubah = !in_array($laporan->status, ['disetujui', 'revisi'], true);
@endphp

<style>
    .ld-page{color:var(--sa-text)}
    .ld-back{display:inline-flex;align-items:center;gap:6px;margin-bottom:14px;color:var(--sa-primary);font-weight:700;font-size:12px;text-decoration:none}
    .ld-back:hover{text-decoration:underline}
    .ld-grid{display:grid;grid-template-columns:minmax(0,2fr) minmax(280px,1fr);gap:16px;align-items:start}
    .ld-panel{background:#fff;border:1px solid var(--sa-border);border-radius:var(--sa-radius-card);padding:20px;margin-bottom:16px}
    .ld-panel h2{font-size:16px;color:var(--sa-heading);margin-bottom:4px}
    .ld-panel > p{font-size:12px;color:var(--sa-muted);margin-bottom:16px;line-height:1.6}
    .ld-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:14px}
    .ld-badge{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:20px;font-size:11px;font-weight:700;white-space:nowrap}
    .ld-badge:before{content:'';width:6px;height:6px;border-radius:50%;background:currentColor}
    .ld-wait{color:#b45309;background:#fff7ed}.ld-info{color:#1d4ed8;background:#eff6ff}
    .ld-danger{color:#b91c1c;background:#fef2f2}.ld-done{color:#047857;background:#ecfdf5}.ld-muted{color:#64748b;background:#f1f5f9}
    .ld-list{display:grid;gap:0}
    .ld-row{display:grid;grid-template-columns:150px 1fr;gap:12px;padding:10px 0;border-bottom:1px solid #f1f5f9;font-size:12px}
    .ld-row:last-child{border-bottom:0}
    .ld-row span{color:var(--sa-muted)}.ld-row strong{color:var(--sa-text-dark);font-weight:600;overflow-wrap:anywhere}
    .ld-text{white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.7;font-size:12px;background:#f8fafc;border:1px solid var(--sa-border);border-radius:10px;padding:12px;color:#475569}
    .ld-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}
    .ld-btn{min-height:38px;display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:9px 14px;border-radius:var(--sa-radius-button);border:1px solid transparent;background:var(--sa-primary);color:#fff;font-size:12px;font-weight:700;text-decoration:none;cursor:pointer}
    .ld-btn:hover{background:var(--sa-primary-hover);color:#fff}
    .ld-btn-light{background:#fff;color:#475569;border-color:#dbe3ee}.ld-btn-light:hover{background:#f1f5f9;color:#334155}
    .ld-field{margin-bottom:14px}
    .ld-field label{display:block;font-size:11px;font-weight:700;color:#475569;margin-bottom:6px}
    .ld-field select,.ld-field textarea{width:100%;min-height:40px;padding:10px 12px;border:1px solid #dbe3ee;border-radius:9px;background:#fff;color:#334155;font-size:12px;outline:none}
    .ld-field textarea{min-height:110px;resize:vertical;line-height:1.6}
    .ld-field select:focus,.ld-field textarea:focus{border-color:var(--sa-primary);box-shadow:0 0 0 3px rgba(37,99,235,.08)}
    .ld-hint{font-size:11px;color:#94a3b8;margin-top:6px;line-height:1.6}
    .ld-alert{padding:12px 14px;margin-bottom:16px;border-radius:9px;border:1px solid #a7f3d0;background:#ecfdf5;color:#047857;font-size:12px}
    .ld-alert-error{border-color:#fecaca;background:#fef2f2;color:#b91c1c}
    @media(max-width:950px){.ld-grid{grid-template-columns:1fr}}
    @media(max-width:560px){.ld-row{grid-template-columns:1fr;gap:3px}.ld-panel{padding:15px}}
</style>

<div class="ld-page">
    <a class="ld-back" href="{{ route('admin.laporan.index') }}"><i class="bi bi-arrow-left"></i> Kembali ke daftar laporan</a>

    @if(session('success'))<div class="ld-alert" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="ld-alert ld-alert-error" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif

    <div class="ld-grid">
        <div>
            <section class="ld-panel">
                <div class="ld-head">
                    <div>
                        <h2>{{ $laporan->judul ?: 'Laporan Akhir Magang' }}</h2>
                        <p style="font-size:12px;color:var(--sa-muted)">Dikirim {{ $laporan->dikirim_at?->translatedFormat('d M Y, H:i') ?? '-' }}</p>
                    </div>
                    <span class="ld-badge {{ $kelasStatus }}">{{ $teksStatus }}</span>
                </div>

                <div class="ld-field" style="margin-bottom:0">
                    <label>Deskripsi Laporan</label>
                    <div class="ld-text">{{ $laporan->deskripsi ?: 'Mahasiswa tidak menambahkan deskripsi.' }}</div>
                </div>

                <div class="ld-actions">
                    @if($url && $urlAman)
                        <a class="ld-btn" href="{{ $url }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right"></i> Buka Tautan Laporan</a>
                    @endif
                    @if($laporan->file_path)
                        <a class="ld-btn ld-btn-light" href="{{ route('admin.laporan.unduh', $laporan->id) }}"><i class="bi bi-download"></i> Unduh {{ $laporan->file_nama ?: 'File Laporan' }}</a>
                    @endif
                    @if(!$laporan->file_path && !($url && $urlAman))
                        <span class="ld-hint">Tidak ada dokumen yang dapat dibuka.</span>
                    @endif
                </div>
            </section>

            <section class="ld-panel">
                <h2>Pemeriksaan Admin</h2>
                @if($bisaDiubah)
                    <p>Tandai laporan sebagai ditinjau, minta revisi dengan catatan, atau setujui laporan final.</p>
                    <form method="POST" action="{{ route('admin.laporan.status', $laporan->id) }}"
                          onsubmit="return this.status.value !== 'disetujui' || confirm('Setujui laporan ini? Laporan yang disetujui tidak dapat diubah lagi.')">
                        @csrf
                        <div class="ld-field">
                            <label for="ld-status">Keputusan</label>
                            <select id="ld-status" name="status" required>
                                <option value="ditinjau" @selected(old('status', $laporan->status) === 'ditinjau')>Sedang Ditinjau</option>
                                <option value="revisi" @selected(old('status') === 'revisi')>Minta Revisi</option>
                                <option value="disetujui" @selected(old('status') === 'disetujui')>Setujui Laporan</option>
                            </select>
                        </div>
                        <div class="ld-field">
                            <label for="ld-catatan">Catatan untuk Mahasiswa</label>
                            <textarea id="ld-catatan" name="catatan_admin" maxlength="5000" placeholder="Wajib diisi jika meminta revisi.">{{ old('catatan_admin', $laporan->catatan_admin) }}</textarea>
                            <div class="ld-hint">Catatan akan terlihat oleh mahasiswa.</div>
                        </div>
                        <button type="submit" class="ld-btn">Simpan Keputusan</button>
                    </form>
                @else
                    <p>{{ $laporan->status === 'disetujui' ? 'Laporan sudah disetujui dan bersifat final.' : 'Menunggu mahasiswa mengirim revisi laporan.' }}</p>
                    @if($laporan->catatan_admin)
                        <div class="ld-field" style="margin-bottom:0">
                            <label>Catatan Admin</label>
                            <div class="ld-text">{{ $laporan->catatan_admin }}</div>
                        </div>
                    @endif
                @endif
            </section>
        </div>

        <div>
            <section class="ld-panel">
                <h2>Data Mahasiswa</h2>
                <p>Identitas dan penempatan magang.</p>
                <div class="ld-list">
                    <div class="ld-row"><span>Nama</span><strong>{{ $nama }}</strong></div>
                    <div class="ld-row"><span>NIM</span><strong>{{ $mhs?->nim ?: '-' }}</strong></div>
                    <div class="ld-row"><span>Perguruan Tinggi</span><strong>{{ $mhs?->perguruan_tinggi ?: '-' }}</strong></div>
                    <div class="ld-row"><span>Program Studi</span><strong>{{ $mhs?->program_studi ?: '-' }}</strong></div>
                    <div class="ld-row"><span>Email</span><strong>{{ $akun?->email ?? '-' }}</strong></div>
                    <div class="ld-row"><span>Tim Kerja</span><strong>{{ $pengajuan?->nama_penempatan ?? '-' }}</strong></div>
                    <div class="ld-row"><span>Pembimbing</span><strong>{{ $pengajuan?->pembimbingRef?->nama ?? '-' }}</strong></div>
                </div>
            </section>

            <section class="ld-panel">
                <h2>Riwayat</h2>
                <div class="ld-list">
                    <div class="ld-row"><span>Dikirim</span><strong>{{ $laporan->dikirim_at?->format('d/m/Y H:i') ?? '-' }}</strong></div>
                    <div class="ld-row"><span>Ditinjau</span><strong>{{ $laporan->ditinjau_at?->format('d/m/Y H:i') ?? '-' }}</strong></div>
                    <div class="ld-row"><span>Disetujui</span><strong>{{ $laporan->disetujui_at?->format('d/m/Y H:i') ?? '-' }}</strong></div>
                    <div class="ld-row"><span>Pemeriksa</span><strong>{{ $laporan->reviewer?->name ?? '-' }}</strong></div>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
