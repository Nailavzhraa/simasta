@extends('layouts.admin')

@section('title', 'Penilaian & Sertifikat - SIMASTA')
@section('page-title', 'Penilaian & Sertifikat')

@section('content')
@php
    // Tiga tab aktif: Penilaian, Sertifikat, dan Surat Keterangan.
    $tabAktif = in_array(request('tab', $tab ?? 'penilaian'), ['penilaian', 'sertifikat', 'surat'], true)
        ? request('tab', $tab ?? 'penilaian') : 'penilaian';
@endphp
<style>
    .ps-page{font-family:Arial,sans-serif;color:#1e293b;font-size:12px}
    .ps-page *, .ps-modal *{box-sizing:border-box}
    .ps-hero{padding:24px;margin-bottom:18px;border:1px solid #dce8f4;border-radius:15px;background:linear-gradient(110deg,#fff 0%,#edf5ff 65%,#e9f8f1 100%);display:flex;align-items:center;justify-content:space-between;gap:15px}
    .ps-hero h1{font-size:24px;color:#163f71;margin:0 0 8px}
    .ps-hero p{margin:0;font-size:12px;line-height:1.7;color:#64748b}
    .ps-symbol{display:grid;place-items:center;width:46px;height:46px;flex-shrink:0;background:#dbeafe;color:#2563eb;border-radius:12px}
    .ps-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:17px}
    .ps-tab{display:inline-flex;align-items:center;justify-content:center;min-height:38px;padding:9px 17px;border:1px solid #e2e8f0;border-radius:9px;background:#fff;color:#64748b;font-weight:700;font-size:12px;text-decoration:none}
    .ps-tab:hover{color:#2563eb;border-color:#bfdbfe}.ps-tab.active{color:#1d4ed8;background:#eff6ff;border-color:#93c5fd}
    .ps-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px;margin-bottom:18px}
    .ps-stat{display:flex;align-items:center;gap:12px;padding:17px;min-width:0;background:#fff;border:1px solid #e2e8f0;border-radius:13px}
    .ps-stat-icon{display:grid;place-items:center;width:42px;height:42px;flex-shrink:0;border-radius:10px;font-size:19px}
    .ps-blue{background:#dbeafe;color:#2563eb}.ps-orange{background:#ffedd5;color:#ea580c}.ps-green{background:#dcfce7;color:#059669}.ps-purple{background:#ede9fe;color:#7c3aed}
    .ps-stat-label{color:#64748b;font-size:11px;line-height:1.45;margin-bottom:5px}.ps-stat-value{font-size:25px;font-weight:700;color:#163f71}
    .ps-panel{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px;margin-bottom:18px}
    .ps-panel-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:17px}
    .ps-panel-head h2{color:#163f71;font-size:16px;margin:0 0 5px}.ps-panel-head p{color:#94a3b8;font-size:12px;line-height:1.6;margin:0}
    .ps-filter{display:grid;grid-template-columns:minmax(220px,1fr) 175px auto;align-items:end;gap:10px;padding:14px;border:1px solid #e2e8f0;background:#f8fafc;border-radius:10px;margin-bottom:17px}
    .ps-field{margin-bottom:0}.ps-field label{display:block;color:#475569;font-size:11px;font-weight:700;margin-bottom:7px}
    .ps-input,.ps-select,.ps-textarea{width:100%;min-height:40px;padding:10px 12px;border-radius:9px;border:1px solid #dbe3ee;outline:none;background:#fff;color:#334155;font:12px Arial,sans-serif}
    .ps-textarea{min-height:90px;resize:vertical;line-height:1.7}.ps-input:focus,.ps-select:focus,.ps-textarea:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.08)}
    .ps-buttons{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
    .ps-btn{min-height:38px;display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:9px 13px;border-radius:8px;border:1px solid transparent;background:#2563eb;color:#fff;text-decoration:none;cursor:pointer;font:700 11px Arial,sans-serif;white-space:nowrap}
    .ps-btn:hover{background:#1d4ed8;color:#fff}.ps-btn-light{background:#fff;color:#475569;border-color:#dbe3ee}.ps-btn-light:hover{background:#f1f5f9;color:#334155}.ps-btn-outline{background:#eff6ff;color:#1d4ed8;border-color:#bfdbfe}.ps-btn-outline:hover{background:#dbeafe;color:#1d4ed8}.ps-btn:disabled{opacity:.45;cursor:not-allowed}
    .ps-table-wrap{overflow-x:auto;width:100%}.ps-table{width:100%;border-collapse:collapse;text-align:left}.ps-table th{padding:13px 11px;background:#f8fafc;border-bottom:1px solid #e2e8f0;color:#64748b;font-size:10px;letter-spacing:.25px;white-space:nowrap}.ps-table td{padding:14px 11px;border-bottom:1px solid #f1f5f9;vertical-align:middle;font-size:12px;color:#475569}.ps-table tbody tr:hover{background:#fafcff}
    .ps-student{display:flex;align-items:center;gap:10px;min-width:160px}.ps-avatar{display:grid;place-items:center;flex-shrink:0;width:36px;height:36px;border-radius:10px;background:#e8f0ff;color:#2563eb;font-weight:700}.ps-name{color:#163f71;font-weight:700;margin-bottom:5px}.ps-sub{font-size:11px;color:#94a3b8;overflow-wrap:anywhere;line-height:1.6}
    .ps-badge{display:inline-flex;align-items:center;gap:6px;padding:6px 9px;border-radius:20px;font-size:10px;font-weight:700;white-space:nowrap}.ps-badge:before{content:'';width:6px;height:6px;background:currentColor;border-radius:50%}.ps-wait{color:#b45309;background:#fff7ed}.ps-done{color:#047857;background:#ecfdf5}.ps-empty-status{color:#64748b;background:#f1f5f9}
    .ps-link{display:inline-block;color:#2563eb;text-decoration:none;font-size:11px;font-weight:700;overflow-wrap:anywhere}.ps-link:hover{text-decoration:underline}.ps-date{margin-top:6px;color:#94a3b8;font-size:10px}.ps-description{margin-top:7px;font-size:11px;line-height:1.55;color:#475569;max-width:240px;white-space:pre-wrap;overflow-wrap:anywhere}
    .ps-empty{padding:45px 16px;text-align:center;color:#94a3b8;line-height:1.8}.ps-empty strong{display:block;color:#334155;font-size:14px;margin-bottom:6px}.ps-footer{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-top:15px;font-size:11px;color:#94a3b8}
    .ps-alert{padding:12px 14px;margin-bottom:16px;border:1px solid #a7f3d0;background:#ecfdf5;color:#047857;border-radius:9px}.ps-alert-error{border-color:#fecaca;background:#fef2f2;color:#b91c1c}
    .ps-modal{position:fixed;inset:0;z-index:9999;display:none;align-items:center;justify-content:center;padding:18px;background:rgba(15,23,42,.58);font-family:Arial,sans-serif}.ps-modal.open{display:flex}.ps-modal-card{width:100%;max-width:620px;max-height:calc(100vh - 36px);overflow-y:auto;border-radius:16px;background:#fff;box-shadow:0 20px 65px rgba(15,23,42,.2)}
    .ps-modal-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:20px;border-bottom:1px solid #e2e8f0}.ps-modal-head h3{margin:0 0 5px;font-size:18px;color:#163f71}.ps-modal-head p{margin:0;font-size:12px;color:#64748b}.ps-close{flex-shrink:0;width:34px;height:34px;border:1px solid #e2e8f0;background:#fff;border-radius:9px;cursor:pointer;color:#64748b;font-size:22px}.ps-modal-body{padding:20px}.ps-modal .ps-field{margin-bottom:17px}.ps-hint{font-size:11px;line-height:1.6;color:#94a3b8;margin-top:7px}.ps-modal-actions{display:flex;justify-content:flex-end;gap:9px;padding-top:15px;border-top:1px solid #e2e8f0}
    .ps-info-list{display:grid;gap:12px}.ps-info-item{padding:14px;border:1px solid #e2e8f0;border-radius:10px;background:#f8fafc;font-size:12px;line-height:1.7;color:#475569}
    @media(max-width:1100px){.ps-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:700px){.ps-hero{padding:18px}.ps-hero h1{font-size:21px}.ps-stats,.ps-filter{grid-template-columns:1fr}.ps-panel{padding:14px}.ps-stat{padding:14px}.ps-modal-actions{flex-wrap:wrap}}
</style>

<div class="ps-page">
    <div class="ps-hero"><div><h1>Penilaian & Sertifikat</h1><p>Kelola penilaian dari universitas, kirim hasil penilaian BPS, serta pantau sertifikat dan surat keterangan magang.</p></div><div class="ps-symbol"><i class="bi bi-award" style="font-size:23px"></i></div></div>

    <nav class="ps-tabs" aria-label="Tab pengelolaan dokumen">
        <a class="ps-tab {{ $tabAktif === 'penilaian' ? 'active' : '' }}" href="{{ route('admin.penilaian.index', array_merge(request()->except(['page', 'status']), ['tab' => 'penilaian'])) }}">Penilaian</a>
        <a class="ps-tab {{ $tabAktif === 'sertifikat' ? 'active' : '' }}" href="{{ route('admin.penilaian.index', array_merge(request()->except(['page', 'status']), ['tab' => 'sertifikat'])) }}">Sertifikat</a>
        <a class="ps-tab {{ $tabAktif === 'surat' ? 'active' : '' }}" href="{{ route('admin.penilaian.index', array_merge(request()->except(['page', 'status']), ['tab' => 'surat'])) }}">Surat Keterangan</a>
    </nav>

    @if(session('success')) <div class="ps-alert" role="status">{{ session('success') }}</div> @endif
    @if($errors->any()) <div class="ps-alert ps-alert-error" role="alert"><strong>Periksa data berikut:</strong><ul style="margin:7px 0 0;padding-left:18px">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif

    @if($tabAktif === 'sertifikat')
    <div class="ps-stats">
    @foreach([
        ['pengajuan','Pengajuan Diterima','ps-blue','bi-people'],
        ['siap','Siap Diterbitkan','ps-green','bi-check-circle'],
        ['belum_sertifikat','Belum Ada Sertifikat','ps-orange','bi-clock-history'],
        ['sertifikat','Sertifikat Terbit','ps-purple','bi-award']
    ] as [$key,$label,$warna,$ikon])
        <div class="ps-stat"><div class="ps-stat-icon {{ $warna }}"><i class="bi {{ $ikon }}"></i></div><div><div class="ps-stat-label">{{ $label }}</div><div class="ps-stat-value">{{ isset($statistik[$key]) ? number_format($statistik[$key], 0, ',', '.') : '—' }}</div></div></div>
    @endforeach
    </div>
    @elseif($tabAktif === 'penilaian')
    <div class="ps-stats">
        <div class="ps-stat"><div class="ps-stat-icon ps-blue"><i class="bi bi-people"></i></div><div><div class="ps-stat-label">Mahasiswa Diterima</div><div class="ps-stat-value">{{ number_format($statistik['mahasiswa'] ?? 0, 0, ',', '.') }}</div></div></div>
        <div class="ps-stat"><div class="ps-stat-icon ps-orange"><i class="bi bi-clock-history"></i></div><div><div class="ps-stat-label">Menunggu Penilaian BPS</div><div class="ps-stat-value">{{ number_format($statistik['menunggu'] ?? 0, 0, ',', '.') }}</div></div></div>
        <div class="ps-stat"><div class="ps-stat-icon ps-green"><i class="bi bi-check-circle"></i></div><div><div class="ps-stat-label">Penilaian Selesai</div><div class="ps-stat-value">{{ number_format($statistik['selesai'] ?? 0, 0, ',', '.') }}</div></div></div>
        <div class="ps-stat"><div class="ps-stat-icon ps-purple"><i class="bi bi-award"></i></div><div><div class="ps-stat-label">Sertifikat Terbit</div><div class="ps-stat-value">{{ number_format($statistik['sertifikat'] ?? 0, 0, ',', '.') }}</div></div></div>
    </div>
    @else
    <div class="ps-stats">
    @foreach([
        ['mahasiswa','Mahasiswa Diterima','ps-blue','bi-people'],
        ['loa_menunggu','Permintaan LoA Menunggu','ps-orange','bi-hourglass-split'],
        ['siap_selesai','Siap Surat Selesai Magang','ps-green','bi-check-circle'],
        ['terbit','Surat Terbit','ps-purple','bi-envelope-check']
    ] as [$key,$label,$warna,$ikon])
        <div class="ps-stat"><div class="ps-stat-icon {{ $warna }}"><i class="bi {{ $ikon }}"></i></div><div><div class="ps-stat-label">{{ $label }}</div><div class="ps-stat-value">{{ number_format($suratStats[$key] ?? 0, 0, ',', '.') }}</div></div></div>
    @endforeach
    </div>
    @endif

    @if($tabAktif === 'surat')
        @include('admin.surat.content')
    @else
        <div class="ps-panel">
            <div class="ps-panel-head"><div><h2>{{ $tabAktif === 'penilaian' ? 'Daftar Penilaian Mahasiswa' : 'Daftar Sertifikat Mahasiswa' }}</h2><p>{{ $tabAktif === 'penilaian' ? 'Pantau dokumen kampus, deskripsi, catatan, dan hasil penilaian BPS.' : 'Terbitkan dan perbarui sertifikat melalui tautan dokumen.' }}</p></div>@if($tabAktif === 'sertifikat')<a class="ps-btn" href="{{ route('admin.penilaian.index', ['tab'=>'sertifikat','status'=>'siap']) }}"><i class="bi bi-funnel"></i> Lihat Siap Diterbitkan</a>@else<span class="ps-badge ps-done">Terhubung Database</span>@endif</div>
            <form class="ps-filter" method="GET" action="{{ route('admin.penilaian.index') }}">
                <input type="hidden" name="tab" value="{{ $tabAktif }}">
                <div class="ps-field"><label for="ps-search">Cari Mahasiswa</label><input id="ps-search" type="search" name="q" class="ps-input" placeholder="{{ $tabAktif === 'sertifikat' ? 'Nama, NIM, atau nomor sertifikat...' : 'Nama, email, atau NIM mahasiswa...' }}" value="{{ request('q') }}"></div>
                @if($tabAktif === 'sertifikat')
                <div class="ps-field"><label for="ps-status">Status Sertifikat</label><select id="ps-status" name="status" class="ps-select"><option value="">Semua Status</option>@foreach(['belum'=>'Belum Ada Sertifikat','siap'=>'Siap Diterbitkan','draft'=>'Draft Lama','terbit'=>'Terbit'] as $value=>$label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select></div>
                @else
                <div class="ps-field"><label for="ps-status">Status Penilaian</label><select id="ps-status" name="status" class="ps-select"><option value="">Semua Status</option><option value="belum" @selected(request('status') === 'belum')>Belum Kirim Template</option><option value="menunggu" @selected(request('status') === 'menunggu')>Menunggu BPS</option><option value="selesai" @selected(request('status') === 'selesai')>Selesai</option></select></div>
                @endif
                <div class="ps-buttons"><button type="submit" class="ps-btn">Cari / Filter</button><a class="ps-btn ps-btn-light" href="{{ route('admin.penilaian.index', ['tab' => $tabAktif]) }}">Reset</a></div>
            </form>
            <div class="ps-table-wrap"><table class="ps-table">
                @if($tabAktif === 'penilaian')
                    <thead><tr><th>No.</th><th>Mahasiswa</th><th>Tim Kerja</th><th>Dokumen Kampus</th><th>Deskripsi & Catatan Mahasiswa</th><th>Hasil Penilaian BPS</th><th>Status</th><th>Aksi</th></tr></thead>
                @else
                    <thead><tr><th>No.</th><th>Mahasiswa</th><th>Tim Kerja</th><th>Status Magang</th><th>Nomor Sertifikat</th><th>Tanggal Terbit</th><th>Status</th><th>Aksi</th></tr></thead>
                @endif
                <tbody>
                @forelse($daftar as $pengajuan)
                    @php
                        $mahasiswa = $pengajuan->user;
                        $berkas = $pengajuan->penilaianBerkas;
                        $sertifikat = $pengajuan->sertifikat;
                        $nama = $mahasiswa?->mahasiswa?->nama ?: ($mahasiswa?->name ?? 'Mahasiswa tidak ditemukan');
                        $inisial = collect(preg_split('/\s+/', trim($nama)))->filter()->take(2)->map(fn($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))->implode('');
                        $adaTemplate = $berkas && ($berkas->template_path || $berkas->template_url);
                    @endphp
                    <tr>
                        <td>{{ ($daftar->firstItem() ?? 1) + $loop->index }}</td>
                        <td><div class="ps-student"><x-avatar class="ps-avatar" :mahasiswa="$mahasiswa?->mahasiswa" :nama="$nama" /><div><div class="ps-name">{{ $nama }}</div><div class="ps-sub">{{ $mahasiswa?->mahasiswa?->nim ?: ($mahasiswa?->email ?? '-') }}</div></div></div></td>
                        <td>{{ $pengajuan->nama_penempatan ?? 'Belum ditentukan' }}</td>
                        @if($tabAktif === 'penilaian')
                            <td>
                                @if($berkas?->template_url)<a class="ps-link" href="{{ $berkas->template_url }}" target="_blank" rel="noopener noreferrer">Buka Dokumen</a>@endif
                                @if($berkas?->template_path)<div style="margin-top:5px"><a class="ps-link" href="{{ route('admin.penilaian.template.unduh', $berkas->id) }}">Unduh File Kampus</a></div>@endif
                                @if(!$adaTemplate)<span class="ps-sub">Belum dikirim</span>@endif
                                @if($berkas?->template_dikirim_at)<div class="ps-date">{{ $berkas->template_dikirim_at->format('d/m/Y H:i') }}</div>@endif
                            </td>
                            <td>
                                @if($berkas?->deskripsi_template)<div class="ps-description"><strong>Deskripsi:</strong> {{ $berkas->deskripsi_template }}</div>@endif
                                @if($berkas?->catatan_mahasiswa)<div class="ps-description"><strong>Catatan:</strong> {{ $berkas->catatan_mahasiswa }}</div>@endif
                                @if(!$berkas?->deskripsi_template && !$berkas?->catatan_mahasiswa)<span class="ps-sub">Belum ada deskripsi atau catatan</span>@endif
                            </td>
                            <td>
                                @if($berkas?->hasil_url)<a class="ps-link" href="{{ $berkas->hasil_url }}" target="_blank" rel="noopener noreferrer">Buka Hasil BPS</a>@endif
                                @if($berkas?->hasil_path)<div style="margin-top:5px"><span class="ps-badge ps-done">File hasil tersimpan</span></div>@endif
                                @if(!$berkas?->hasil_path && !$berkas?->hasil_url)<span class="ps-sub">Belum tersedia</span>@endif
                                @if($berkas?->deskripsi_hasil)<div class="ps-description">{{ $berkas->deskripsi_hasil }}</div>@endif
                                @if($berkas?->hasil_dikirim_at)<div class="ps-date">{{ $berkas->hasil_dikirim_at->format('d/m/Y H:i') }}</div>@endif
                            </td>
                            <td>
                                @if($berkas?->status === 'selesai')<span class="ps-badge ps-done">Selesai</span>
                                @elseif($adaTemplate)<span class="ps-badge ps-wait">Menunggu BPS</span>
                                @else<span class="ps-badge ps-empty-status">Menunggu Mahasiswa</span>@endif
                            </td>
                            <td>@if(!$adaTemplate)<span class="ps-sub">Menunggu mahasiswa mengirim form penilaian</span>@else<button type="button" class="ps-btn ps-btn-outline ps-open-modal" data-action="{{ route('admin.penilaian.hasil.kirim', $pengajuan->id) }}" data-mahasiswa="{{ $nama }}" data-hasil-url="{{ $berkas?->hasil_url ?? '' }}" data-deskripsi-hasil="{{ $berkas?->deskripsi_hasil ?? '' }}" data-catatan-admin="{{ $berkas?->catatan_admin ?? '' }}">{{ $berkas?->status === 'selesai' ? 'Perbarui Hasil' : 'Kirim Hasil' }}</button>@endif</td>
                        @else
                            <td><span class="ps-badge {{ $pengajuan->status_pelaksanaan === 'selesai' ? 'ps-done' : 'ps-wait' }}">{{ ['belum_mulai'=>'Belum Mulai','berlangsung'=>'Berlangsung','selesai'=>'Selesai'][$pengajuan->status_pelaksanaan] ?? '-' }}</span></td>
                            <td>{{ $sertifikat?->nomor_sertifikat ?? '-' }}</td>
                            <td>{{ $sertifikat?->tanggal_terbit?->format('d/m/Y') ?? '-' }}</td>
                            <td>@if($sertifikat?->status === 'terbit')<span class="ps-badge ps-done">Terbit</span>@elseif($sertifikat)<span class="ps-badge ps-wait">Draft Lama</span>@else<span class="ps-badge ps-empty-status">Belum Terbit</span>@endif</td>
                            <td>
                                @php
                                    $sudahTerbit = $sertifikat?->status === 'terbit';
                                    $bisaTerbit = $pengajuan->status === 'diterima'
                                        && $pengajuan->status_pelaksanaan === 'selesai'
                                        && $pengajuan->tanggal_mulai_aktual
                                        && $pengajuan->tanggal_selesai_aktual
                                        && $pengajuan->tanggal_selesai_aktual->gte($pengajuan->tanggal_mulai_aktual)
                                        && $pengajuan->tanggal_selesai_aktual->lte(today());
                                    $routeSertifikat = $sudahTerbit ? 'admin.sertifikat.perbarui' : 'admin.sertifikat.terbitkan';
                                    $linkAman = \App\Support\Tautan::valid($sertifikat?->file_url);
                                @endphp
                                <div class="ps-buttons">
                                    @if($sudahTerbit && $linkAman)
                                        <a class="ps-btn ps-btn-light" href="{{ $sertifikat->file_url }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right"></i> Buka Sertifikat</a>
                                    @endif
                                    @if($bisaTerbit && \Illuminate\Support\Facades\Route::has($routeSertifikat))
                                        <button type="button" class="ps-btn ps-open-cert"
                                            data-action="{{ route($routeSertifikat, $pengajuan->id) }}"
                                            data-id="{{ $pengajuan->id }}"
                                            data-nama="{{ $nama }}"
                                            data-nomor="{{ $sertifikat?->nomor_sertifikat ?? '' }}"
                                            data-tanggal="{{ $sertifikat?->tanggal_terbit?->format('Y-m-d') ?? today()->format('Y-m-d') }}"
                                            data-min="{{ $pengajuan->tanggal_selesai_aktual->format('Y-m-d') }}"
                                            data-url="{{ $sertifikat?->file_url ?? '' }}"
                                            data-deskripsi="{{ $sertifikat?->deskripsi ?? '' }}"
                                            data-terbit="{{ $sudahTerbit ? '1' : '0' }}">{{ $sudahTerbit ? 'Perbarui' : 'Terbitkan' }}</button>
                                    @elseif(!$bisaTerbit)
                                        <span class="ps-sub"><i class="bi bi-lock"></i> Magang belum selesai atau tanggal aktual belum valid</span>
                                    @else
                                        <span class="ps-sub">Route penerbitan belum dipasang</span>
                                    @endif
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ 8 }}"><div class="ps-empty"><strong>Belum Ada Data</strong>Belum ada mahasiswa diterima yang sesuai dengan pencarian atau filter.</div></td></tr>
                @endforelse
                </tbody>
            </table></div>
            @if($daftar->total() > 0)<div class="ps-footer"><span>Menampilkan {{ $daftar->firstItem() }}–{{ $daftar->lastItem() }} dari {{ $daftar->total() }} data</span>@if($daftar->hasPages())<div>{{ $daftar->links() }}</div>@endif</div>@endif
        </div>
        @if($tabAktif === 'sertifikat')
            <div class="ps-panel"><div class="ps-panel-head"><div><h2>Penerbitan Sertifikat BPS</h2><p>Siapkan PDF yang sudah disahkan (Google Drive, OneDrive, atau layanan lain), berikan akses kepada mahasiswa terkait, lalu pilih Terbitkan pada baris mahasiswa. SIMASTA hanya menyimpan informasi dan tautan dokumen.</p></div><span class="ps-badge ps-done">Berbasis Tautan</span></div></div>
        @endif
    @endif
</div>

@if($tabAktif === 'penilaian')
<div id="ps-result-modal" class="ps-modal" role="dialog" aria-modal="true" aria-labelledby="ps-modal-title" aria-hidden="true">
    <div class="ps-modal-card">
        <div class="ps-modal-head"><div><h3 id="ps-modal-title">Kirim Hasil Penilaian</h3><p id="ps-modal-student">Mahasiswa</p></div><button type="button" class="ps-close ps-close-modal" aria-label="Tutup modal">&times;</button></div>
        <form id="ps-result-form" method="POST">@csrf
            <div class="ps-modal-body">
                <div class="ps-field"><label for="ps-hasil-url">Tautan Dokumen Hasil Penilaian</label><input id="ps-hasil-url" class="ps-input" type="url" name="hasil_url" required maxlength="2000" placeholder="https://drive.google.com/..."><div class="ps-hint">Pastikan mahasiswa telah diberi akses. Boleh dari Google Drive, OneDrive, atau layanan lain.</div></div>
                <div class="ps-field"><label for="ps-deskripsi-hasil">Deskripsi Hasil Penilaian</label><textarea id="ps-deskripsi-hasil" class="ps-textarea" name="deskripsi_hasil" maxlength="3000" placeholder="Contoh: Dokumen penilaian akhir yang sudah ditandatangani pembimbing BPS."></textarea></div>
                <div class="ps-field"><label for="ps-catatan-admin">Catatan Admin</label><textarea id="ps-catatan-admin" class="ps-textarea" name="catatan_admin" maxlength="2000" placeholder="Contoh: Form telah diisi dan ditandatangani oleh pembimbing lapangan."></textarea></div>
                <div class="ps-modal-actions"><button type="button" class="ps-btn ps-btn-light ps-close-modal">Batal</button><button type="submit" class="ps-btn">Simpan & Kirim ke Mahasiswa</button></div>
            </div>
        </form>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('ps-result-modal');
    const form = document.getElementById('ps-result-form');
    const student = document.getElementById('ps-modal-student');
    const urlInput = document.getElementById('ps-hasil-url');
    const descInput = document.getElementById('ps-deskripsi-hasil');
    const noteInput = document.getElementById('ps-catatan-admin');
    if (!modal || !form) return;
    let previousFocus = null;
    function closeModal() {modal.classList.remove('open');modal.setAttribute('aria-hidden','true');document.body.style.overflow='';if(previousFocus)previousFocus.focus();}
    document.querySelectorAll('.ps-open-modal').forEach(function(button) {
        button.addEventListener('click', function() {
            if(button.disabled)return;
            previousFocus=button;
            form.reset();form.action=button.dataset.action;
            student.textContent=button.dataset.mahasiswa;
            urlInput.value=button.dataset.hasilUrl || '';
            descInput.value=button.dataset.deskripsiHasil || '';
            noteInput.value=button.dataset.catatanAdmin || '';
            modal.classList.add('open');modal.setAttribute('aria-hidden','false');document.body.style.overflow='hidden';urlInput.focus();
        });
    });
    document.querySelectorAll('.ps-close-modal').forEach(function(button){button.addEventListener('click',closeModal);});
    modal.addEventListener('click',function(event){if(event.target===modal)closeModal();});
    document.addEventListener('keydown',function(event){if(event.key==='Escape' && modal.classList.contains('open'))closeModal();});
    form.addEventListener('submit',function(event){if(!urlInput.value.trim()){event.preventDefault();alert('Masukkan tautan dokumen terlebih dahulu.');}});
});
</script>
@elseif($tabAktif === 'sertifikat')
<div id="ps-cert-modal" class="ps-modal" role="dialog" aria-modal="true" aria-labelledby="ps-cert-title" aria-hidden="true">
    <div class="ps-modal-card">
        <div class="ps-modal-head">
            <div><h3 id="ps-cert-title">Terbitkan Sertifikat</h3><p id="ps-cert-student"></p></div>
            <button type="button" class="ps-close ps-cert-close" aria-label="Tutup modal">&times;</button>
        </div>
        <form id="ps-cert-form" method="POST">
            @csrf
            <input type="hidden" name="sertifikat_form_id" id="ps-cert-id">
            <div class="ps-modal-body">
                <div class="ps-info-item" style="margin-bottom:16px">Gunakan sertifikat PDF resmi yang sudah disahkan. Pastikan akses dokumen diberikan hanya kepada pihak yang berhak.</div>
                <div class="ps-field"><label for="ps-cert-nomor">Nomor Sertifikat *</label><input class="ps-input" id="ps-cert-nomor" name="nomor_sertifikat" required maxlength="255"></div>
                <div class="ps-field"><label for="ps-cert-tanggal">Tanggal Terbit *</label><input class="ps-input" id="ps-cert-tanggal" name="tanggal_terbit" type="date" required max="{{ today()->format('Y-m-d') }}"></div>
                <div class="ps-field"><label for="ps-cert-url">Tautan Dokumen Sertifikat *</label><input class="ps-input" id="ps-cert-url" name="file_url" type="url" required maxlength="2000" placeholder="https://drive.google.com/file/d/.../view"><div class="ps-hint">Boleh dari layanan apa pun. Tidak ada unggahan file ke server SIMASTA.</div></div>
                <div class="ps-field"><label for="ps-cert-deskripsi">Keterangan (opsional)</label><textarea class="ps-textarea" id="ps-cert-deskripsi" name="deskripsi" maxlength="2000"></textarea></div>
                <div class="ps-modal-actions"><button type="button" class="ps-btn ps-btn-light ps-cert-close">Batal</button><button type="submit" class="ps-btn" id="ps-cert-submit">Terbitkan Sertifikat</button></div>
            </div>
        </form>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('ps-cert-modal');
    const form = document.getElementById('ps-cert-form');
    const field = id => document.getElementById('ps-cert-' + id);
    const old = {{ \Illuminate\Support\Js::from([
        'id' => old('sertifikat_form_id'),
        'nomor' => old('nomor_sertifikat'),
        'tanggal' => old('tanggal_terbit'),
        'url' => old('file_url'),
        'deskripsi' => old('deskripsi'),
        'errors' => $errors->any(),
    ]) }};
    let previousFocus = null;
    let previousOverflow = '';
    function openModal(button, restore = false) {
        previousFocus = button;
        previousOverflow = document.body.style.overflow;
        form.reset();
        form.action = button.dataset.action;
        field('id').value = button.dataset.id;
        field('title').textContent = button.dataset.terbit === '1' ? 'Perbarui Sertifikat' : 'Terbitkan Sertifikat';
        field('submit').textContent = field('title').textContent;
        field('student').textContent = button.dataset.nama;
        field('tanggal').min = button.dataset.min;
        for (const key of ['nomor','tanggal','url','deskripsi']) {
            field(key).value = restore ? (old[key] ?? '') : (button.dataset[key] ?? '');
        }
        modal.classList.add('open');
        modal.setAttribute('aria-hidden','false');
        document.body.style.overflow = 'hidden';
        field('nomor').focus();
    }
    function closeModal() {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden','true');
        document.body.style.overflow = previousOverflow;
        if (previousFocus) previousFocus.focus();
    }
    const buttons = Array.from(document.querySelectorAll('.ps-open-cert'));
    buttons.forEach(button => button.addEventListener('click', () => openModal(button)));
    document.querySelectorAll('.ps-cert-close').forEach(button => button.addEventListener('click', closeModal));
    modal.addEventListener('click', event => { if (event.target === modal) closeModal(); });
    document.addEventListener('keydown', event => {
        if (!modal.classList.contains('open')) return;
        if (event.key === 'Escape') closeModal();
        if (event.key === 'Tab') {
            const items = Array.from(modal.querySelectorAll('button, input:not([type="hidden"]), textarea')).filter(el => !el.disabled);
            const first = items[0], last = items[items.length-1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        }
    });
    form.addEventListener('submit', event => {
        if (!confirm('Pastikan dokumen sudah disahkan dan mahasiswa memiliki izin akses. Lanjutkan?')) event.preventDefault();
    });
    if (old.errors && old.id) {
        const target = buttons.find(button => button.dataset.id === String(old.id));
        if (target) openModal(target, true);
    }
});
</script>
@endif
@endsection
