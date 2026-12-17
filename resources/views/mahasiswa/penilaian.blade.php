@extends('layouts.app')

@section('title', 'Penilaian & Sertifikat - SIMASTA')
@section('page-title', 'Penilaian & Sertifikat')
@section('user-role', 'Mahasiswa')
@section('user-avatar', 'M')

@section('sidebar')
    @include('layouts.mahasiswa')
@endsection

@section('content')

@php
    $tabAktif = request('tab') === 'sertifikat'
        ? 'sertifikat'
        : 'penilaian';

    $modePreview = request()->routeIs('preview.mahasiswa.penilaian');

    $adaTemplate = $berkas
        && ($berkas->template_path || $berkas->template_url);

    $penilaianSelesai = $berkas?->status === 'selesai';

    $sertifikatTerbit = $sertifikat?->status === 'terbit';

    // Tautan apa pun boleh dibuka selama URL http/https yang aman (lihat App\Support\Tautan).
    $linkSertifikatValid = $sertifikatTerbit && \App\Support\Tautan::valid($sertifikat->file_url);

    $tanggalTemplate = $berkas?->template_dikirim_at
        ? $berkas->template_dikirim_at->format('d/m/Y H:i')
        : '-';

    $tanggalHasil = $berkas?->hasil_dikirim_at
        ? $berkas->hasil_dikirim_at->format('d/m/Y H:i')
        : '-';
@endphp

<style>
    .sim-penilaian {
        font-family: Arial, sans-serif;
        font-size: 12px;
        color: #334155;
        width: 100%;
    }

    .sim-penilaian * {
        box-sizing: border-box;
    }

    .sim-penilaian .sp-hero {
        padding: 23px;
        margin-bottom: 17px;
        border: 1px solid #dce8f4;
        border-radius: 14px;
        background: linear-gradient(
            110deg,
            #ffffff 0%,
            #edf5ff 65%,
            #e8f7f0 100%
        );
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
    }

    .sim-penilaian .sp-eyebrow {
        color: #2563eb;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: .7px;
        margin-bottom: 9px;
    }

    .sim-penilaian .sp-hero h1 {
        color: #163f71;
        font-size: 23px;
        font-weight: 700;
        margin: 0 0 8px;
    }

    .sim-penilaian .sp-hero p {
        max-width: 650px;
        margin: 0;
        color: #64748b;
        font-size: 12px;
        line-height: 1.7;
    }

    .sim-penilaian .sp-icon {
        width: 40px;
        height: 40px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        background: #e8f0ff;
        color: #2563eb;
    }

    .sim-penilaian .sp-icon.green {
        background: #dcfce7;
        color: #059669;
    }

    .sim-penilaian .sp-icon.orange {
        background: #ffedd5;
        color: #ea580c;
    }

    .sim-penilaian .sp-icon svg,
    .sim-penilaian .sp-btn svg {
        width: 19px;
        height: 19px;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.8;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .sim-penilaian .sp-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 13px;
        margin-bottom: 17px;
    }

    .sim-penilaian .sp-stat {
        min-width: 0;
        padding: 16px;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #ffffff;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .sim-penilaian .sp-stat-label {
        color: #64748b;
        font-size: 11px;
        margin-bottom: 6px;
    }

    .sim-penilaian .sp-stat-value {
        color: #163f71;
        font-size: 13px;
        font-weight: 700;
        line-height: 1.45;
    }

    .sim-penilaian .sp-info {
        display: flex;
        flex-wrap: wrap;
        gap: 9px;
        margin-bottom: 17px;
    }

    .sim-penilaian .sp-info span {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 9px 12px;
        color: #64748b;
        font-size: 11px;
    }

    .sim-penilaian .sp-info strong {
        color: #163f71;
    }

    .sim-penilaian .sp-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 17px;
    }

    .sim-penilaian .sp-tab {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 15px;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        color: #64748b;
        background: #ffffff;
        text-decoration: none;
        font-weight: 700;
        font-size: 12px;
    }

    .sim-penilaian .sp-tab.active {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #93c5fd;
    }

    .sim-penilaian .sp-panel {
        padding: 20px;
        margin-bottom: 17px;
        border: 1px solid #e2e8f0;
        border-radius: 13px;
        background: #ffffff;
    }

    .sim-penilaian .sp-panel-head {
        display: flex;
        align-items: center;
        gap: 11px;
        margin-bottom: 18px;
    }

    .sim-penilaian .sp-panel-head h2 {
        color: #163f71;
        font-size: 16px;
        font-weight: 700;
        margin: 0 0 5px;
    }

    .sim-penilaian .sp-panel-head p {
        color: #94a3b8;
        font-size: 11px;
        line-height: 1.6;
        margin: 0;
    }

    .sim-penilaian .sp-badge {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 11px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 700;
    }

    .sim-penilaian .sp-badge::before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    .sim-penilaian .sp-badge.wait {
        background: #fff7ed;
        color: #c2410c;
    }

    .sim-penilaian .sp-badge.done {
        background: #ecfdf5;
        color: #047857;
    }

    .sim-penilaian .sp-badge.empty {
        background: #f1f5f9;
        color: #64748b;
    }

    .sim-penilaian .sp-help {
        font-size: 11px;
        color: #94a3b8;
        line-height: 1.7;
        margin-top: 8px;
    }

    .sim-penilaian .sp-field {
        margin-bottom: 17px;
    }

    .sim-penilaian .sp-field label {
        display: block;
        margin-bottom: 8px;
        color: #334155;
        font-size: 12px;
        font-weight: 700;
    }

    .sim-penilaian .sp-input,
    .sim-penilaian .sp-textarea {
        display: block;
        width: 100%;
        border: 1px solid #dbe3ee;
        border-radius: 9px;
        background: #f8fafc;
        color: #334155;
        outline: none;
        padding: 11px 12px;
        font: 12px Arial, sans-serif;
    }

    .sim-penilaian .sp-textarea {
        min-height: 95px;
        line-height: 1.7;
        resize: vertical;
    }

    .sim-penilaian .sp-input:focus,
    .sim-penilaian .sp-textarea:focus {
        border-color: #2563eb;
        background: white;
        box-shadow: 0 0 0 3px rgba(37,99,235,.08);
    }

    .sim-penilaian .sp-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 39px;
        border: 1px solid transparent;
        border-radius: 9px;
        background: #2563eb;
        color: #ffffff;
        text-decoration: none;
        font: 700 12px Arial, sans-serif;
        padding: 10px 14px;
        cursor: pointer;
    }

    .sim-penilaian .sp-btn:hover {
        background: #1d4ed8;
        color: #ffffff;
    }

    .sim-penilaian .sp-btn.secondary {
        background: #eff6ff;
        border-color: #bfdbfe;
        color: #1d4ed8;
    }

    .sim-penilaian .sp-btn.secondary:hover {
        background: #dbeafe;
    }

    .sim-penilaian .sp-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding-top: 15px;
        border-top: 1px solid #f1f5f9;
    }

    .sim-penilaian .sp-document {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding: 15px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        margin-bottom: 12px;
    }

    .sim-penilaian .sp-document-main {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .sim-penilaian .sp-document-name {
        font-size: 12px;
        font-weight: 700;
        color: #163f71;
        margin-bottom: 5px;
        overflow-wrap: anywhere;
    }

    .sim-penilaian .sp-document-date {
        font-size: 11px;
        color: #94a3b8;
    }

    .sim-penilaian .sp-empty {
        text-align: center;
        padding: 28px 16px;
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 10px;
    }

    .sim-penilaian .sp-empty strong {
        display: block;
        margin-bottom: 7px;
        font-size: 13px;
        color: #163f71;
    }

    .sim-penilaian .sp-empty p {
        margin: 0;
        color: #94a3b8;
        font-size: 11px;
        line-height: 1.8;
    }

    .sim-penilaian .sp-note {
        padding: 9px 12px;
        margin-top: 10px;
        background: #eff6ff;
        border: 1px solid #dbeafe;
        border-radius: 8px;
        color: #475569;
        line-height: 1.5;
        overflow-wrap: anywhere;
        white-space: normal;
    }

    .sim-penilaian .sp-note strong {
        display: block;
        margin-bottom: 4px;
        color: #1d4ed8;
        font-size: 12px;
    }

    .sim-penilaian .sp-note-content {
        margin: 0;
        font-size: 12px;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    /* Compact document cards: only assessment history and results. */
    .sim-penilaian .sp-compact-panel {
        padding: 14px;
        margin-bottom: 12px;
        border-radius: 12px;
    }
    .sim-penilaian .sp-compact-panel .sp-panel-head {
        gap: 10px;
        margin-bottom: 12px;
    }
    .sim-penilaian .sp-compact-panel .sp-panel-head h2 {
        margin: 0;
        font-size: 14px;
        font-weight: 600;
    }
    .sim-penilaian .sp-compact-panel .sp-icon {
        width: 32px;
        height: 32px;
    }
    .sim-penilaian .sp-compact-panel .sp-icon svg {
        width: 16px;
        height: 16px;
    }
    .sim-penilaian .sp-compact-panel .sp-document {
        display: block;
        padding: 10px 12px;
        margin-bottom: 10px;
        border-radius: 10px;
    }
    .sim-penilaian .sp-compact-panel .sp-document-name {
        font-size: 13px;
        margin-bottom: 4px;
    }
    .sim-penilaian .sp-compact-panel .sp-badge {
        background: transparent;
        padding: 0;
        margin-top: 4px;
        font-size: 12px;
        font-weight: 500;
    }
    .sim-penilaian .sp-compact-panel .sp-btn {
        min-height: 0;
        padding: 6px 9px;
        border: 0;
        border-radius: 7px;
        font-size: 12px;
        font-weight: 600;
    }
    .sim-penilaian .sp-compact-panel .sp-btn svg {
        width: 13px;
        height: 13px;
    }
    .sim-penilaian .sp-compact-panel .sp-note {
        padding: 10px 12px;
        margin-top: 10px;
        background: #f3f6fa;
        border-color: #dce6f2;
        border-radius: 10px;
    }
    .sim-penilaian .sp-compact-panel .sp-note strong {
        color: #334155;
        font-size: 13px;
        font-weight: 600;
    }
    .sim-penilaian .sp-compact-panel .sp-note-content {
        color: #64748b;
        font-size: 13px;
    }

    .sim-penilaian .sp-alert {
        padding: 12px 15px;
        margin-bottom: 16px;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #047857;
        border-radius: 9px;
    }

    .sim-penilaian .sp-alert.error {
        background: #fef2f2;
        border-color: #fecaca;
        color: #b91c1c;
    }

    .sim-penilaian .sp-cert-bar { display:flex; align-items:center; gap:16px; flex-wrap:wrap; padding:16px 18px; border:1px solid #dbe5f0; border-radius:14px; background:linear-gradient(120deg,#f8fbff,#f0fdf4); }
    .sim-penilaian .sp-cert-bar-ikon { width:52px; height:52px; flex:none; display:grid; place-items:center; border-radius:12px; background:#fee2e2; color:#dc2626; font-size:24px; }
    .sim-penilaian .sp-cert-bar-info { flex:1; min-width:220px; }
    .sim-penilaian .sp-cert-bar-judul { display:flex; align-items:center; gap:10px; flex-wrap:wrap; color:#163f71; font-weight:700; font-size:15px; }
    .sim-penilaian .sp-cert-bar-meta { display:flex; flex-wrap:wrap; gap:6px 16px; margin-top:6px; color:#64748b; font-size:12.5px; }
    .sim-penilaian .sp-cert-bar-meta i { margin-right:5px; color:#94a3b8; }
    .sim-penilaian .sp-cert-bar-aksi { display:flex; gap:8px; flex-wrap:wrap; }
    .sim-penilaian .sp-btn-garis { background:#fff !important; color:#174a7c !important; border:1px solid #cbd5e1 !important; }

    .sim-penilaian .sp-certificate {
        text-align: center;
        padding: 35px 20px;
        border: 1px dashed #cbd5e1;
        border-radius: 12px;
        background: linear-gradient(
            120deg,
            #f8fbff,
            #f0fdf4
        );
    }

    .sim-penilaian .sp-certificate .sp-icon {
        width: 56px;
        height: 56px;
        margin: 0 auto 15px;
    }

    .sim-penilaian .sp-certificate h3 {
        color: #163f71;
        font-size: 17px;
        margin: 17px 0 9px;
    }

    .sim-penilaian .sp-certificate p {
        color: #64748b;
        line-height: 1.8;
        max-width: 470px;
        margin: 0 auto 14px;
    }

    @media (max-width: 800px) {
        .sim-penilaian .sp-stats {
            grid-template-columns: 1fr;
        }

        .sim-penilaian .sp-hero {
            padding: 18px;
        }

        .sim-penilaian .sp-hero h1 {
            font-size: 20px;
        }

        .sim-penilaian .sp-panel {
            padding: 15px;
        }

        .sim-penilaian .sp-actions .sp-btn {
            width: 100%;
        }
    }

    /* ===== Alur penilaian (3 langkah) ===== */
    .sim-penilaian .sp-flow{padding:0;overflow:hidden}
    .sim-penilaian .sp-steps{list-style:none;margin:0;padding:16px 20px;display:grid;grid-template-columns:repeat(3,1fr);gap:10px;background:#f7faff;border-bottom:1px solid #e6edf6}
    .sim-penilaian .sp-step{display:flex;align-items:center;gap:10px;color:#8496ab}
    .sim-penilaian .sp-step-dot{flex:0 0 30px;height:30px;border-radius:50%;display:grid;place-items:center;font-size:13px;font-weight:800;background:#fff;border:2px solid #d5dfeb;color:#8496ab}
    .sim-penilaian .sp-step-text{display:flex;flex-direction:column;line-height:1.3;min-width:0}
    .sim-penilaian .sp-step-text strong{font-size:12.5px;color:inherit}
    .sim-penilaian .sp-step-text small{font-size:10.5px;color:#9aaabb}
    .sim-penilaian .sp-step.active{color:#1d4f8b}
    .sim-penilaian .sp-step.active .sp-step-dot{background:#2563eb;border-color:#2563eb;color:#fff;box-shadow:0 0 0 4px #dbe7ff}
    .sim-penilaian .sp-step.done{color:#0f7a4f}
    .sim-penilaian .sp-step.done .sp-step-dot{background:#16a34a;border-color:#16a34a;color:#fff}
    .sim-penilaian .sp-flow-body{padding:20px 22px}
    .sim-penilaian .sp-flow-title h2{margin:6px 0 4px;font-size:17px;color:#173e6c}
    .sim-penilaian .sp-flow-title p{margin:0 0 14px;font-size:12px;color:#6a7e95;line-height:1.6}
    .sim-penilaian .sp-flow-badge{display:inline-block;font-size:10.5px;font-weight:800;padding:3px 9px;border-radius:20px;background:#e8f0ff;color:#2457a6}
    .sim-penilaian .sp-flow-badge.wait{background:#fff3e0;color:#b45309}
    .sim-penilaian .sp-flow-badge.done{background:#e6f7ee;color:#0f7a4f}
    .sim-penilaian .sp-howto{margin:0 0 16px;padding:12px 14px 12px 32px;background:#f8fafc;border:1px dashed #d6e1ee;border-radius:10px;font-size:12px;color:#40597a;line-height:1.8}
    .sim-penilaian .sp-flow-2col{display:grid;grid-template-columns:1fr 1fr;gap:12px}
    .sim-penilaian .sp-flow-2col .sp-textarea{min-height:80px}
    .sim-penilaian .sp-wajib{color:#dc2626}
    .sim-penilaian .sp-opsional{font-weight:500;color:#94a3b8}
    .sim-penilaian .sp-doc-row{display:flex;align-items:center;gap:12px;padding:12px 14px;border:1px solid #e2e9f2;border-radius:11px;background:#fbfdff}
    .sim-penilaian .sp-doc-row.hasil{border-color:#bfe6cf;background:#f3fbf6}
    .sim-penilaian .sp-doc-ico{font-size:24px;color:#2563eb}
    .sim-penilaian .sp-doc-row.hasil .sp-doc-ico{color:#16a34a}
    .sim-penilaian .sp-doc-info{flex:1;min-width:0;display:flex;flex-direction:column}
    .sim-penilaian .sp-doc-info strong{font-size:13px;color:#1e3a5f;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .sim-penilaian .sp-doc-info small{font-size:11px;color:#8496ab}
    .sim-penilaian .sp-btn-sm{padding:7px 12px;font-size:12px}
    .sim-penilaian .sp-kv{margin:12px 0 0;display:grid;grid-template-columns:140px 1fr;gap:6px 12px;font-size:12px}
    .sim-penilaian .sp-kv dt{color:#8496ab;font-weight:700}
    .sim-penilaian .sp-kv dd{margin:0;color:#334e6b;white-space:pre-wrap;overflow-wrap:anywhere}
    .sim-penilaian .sp-ganti{margin-top:14px;border-top:1px solid #edf2f8;padding-top:12px}
    .sim-penilaian .sp-ganti summary{cursor:pointer;font-size:12px;font-weight:700;color:#2563eb;list-style:none}
    .sim-penilaian .sp-ganti summary::-webkit-details-marker{display:none}
    .sim-penilaian .sp-ganti[open] summary{margin-bottom:12px}
    .sim-penilaian .sp-next{display:inline-flex;align-items:center;gap:7px;margin-top:14px;font-size:12.5px;font-weight:700;color:#2563eb;text-decoration:none}
    @media (max-width:760px){
        .sim-penilaian .sp-steps{grid-template-columns:1fr}
        .sim-penilaian .sp-flow-2col,.sim-penilaian .sp-kv{grid-template-columns:1fr}
    }

    /* ===== Alur sertifikat ===== */
    .sim-penilaian .sp-cek{display:flex;flex-direction:column;gap:7px;font-size:12.5px;color:#7b8da2}
    .sim-penilaian .sp-cek i{width:18px;display:inline-block}
    .sim-penilaian .sp-cek .ok{color:#0f7a4f;font-weight:600}
    .sim-penilaian .sp-cek .tunggu{color:#b45309;font-weight:600}
    .sim-penilaian .sp-cert-hitung{display:flex;align-items:center;gap:18px;padding:14px 16px;border:1px solid #e2e9f2;border-radius:12px;background:#fbfdff}
    .sim-penilaian .sp-cert-hitung-angka{flex:0 0 96px;height:96px;border-radius:14px;background:linear-gradient(135deg,#eff5ff,#e7f0ff);display:flex;flex-direction:column;align-items:center;justify-content:center;color:#1d4f8b}
    .sim-penilaian .sp-cert-hitung-angka strong{font-size:30px;line-height:1}
    .sim-penilaian .sp-cert-hitung-angka span{font-size:11px;margin-top:5px;color:#5d7594}
    .sim-penilaian .sp-flow-body .sp-cert-bar{margin:0}
    @media (max-width:760px){ .sim-penilaian .sp-cert-hitung{flex-direction:column;align-items:flex-start} }
</style>

<div class="sim-penilaian">

    <!-- HEADER -->
    <div class="sp-hero sim-hero">
        <div>

            <h1>Penilaian & Sertifikat</h1>

        </div>

        <div class="sp-icon sim-hero-icon">
            <svg viewBox="0 0 24 24">
                <circle cx="12" cy="8" r="5"/>
                <path d="m8 13-2 8 6-3 6 3-2-8"/>
            </svg>
        </div>
    </div>

    <!-- NOTIFIKASI -->
    @if(session('success'))
        <div class="sp-alert">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="sp-alert error">
            <strong>Periksa pengisian dokumen:</strong>
            <ul style="margin:8px 0 0;padding-left:18px">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- STATISTIK -->
    <div class="sp-stats">
        <div class="sp-stat">
            <div class="sp-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M4 4h16v16H4z"/>
                    <path d="M8 9h8M8 13h8"/>
                </svg>
            </div>

            <div>
                <div class="sp-stat-label">Template Kampus</div>
                <div class="sp-stat-value">
                    {{ $adaTemplate ? 'Sudah Dikirim' : 'Belum Dikirim' }}
                </div>
            </div>
        </div>

        <div class="sp-stat">
            <div class="sp-icon orange">
                <svg viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 7v5l3 2"/>
                </svg>
            </div>

            <div>
                <div class="sp-stat-label">Hasil Penilaian BPS</div>
                <div class="sp-stat-value">
                    {{ $penilaianSelesai ? 'Selesai' : 'Menunggu' }}
                </div>
            </div>
        </div>

        <div class="sp-stat">
            <div class="sp-icon green">
                <svg viewBox="0 0 24 24">
                    <circle cx="12" cy="8" r="5"/>
                    <path d="m8 13-2 8 6-3 6 3-2-8"/>
                </svg>
            </div>

            <div>
                <div class="sp-stat-label">Sertifikat Magang</div>
                <div class="sp-stat-value">
                    {{ $sertifikatTerbit ? 'Sudah Terbit' : 'Belum Terbit' }}
                </div>
            </div>
        </div>
    </div>

    <!-- INFORMASI PENEMPATAN -->
    <div class="sp-info">
        <span>
            Tim Kerja:
            <strong>
                {{ $pengajuan->nama_penempatan ?? 'Belum ditentukan' }}
            </strong>
        </span>

        <span>
            Pembimbing:
            <strong>
                {{ $pengajuan->pembimbingRef?->nama ?? 'Belum ditentukan' }}
            </strong>
        </span>

        <span>
            Status:
            <strong>Diterima Magang</strong>
        </span>
    </div>

    <!-- TAB -->
    <div class="sp-tabs">
        <a
            href="{{ route('mahasiswa.penilaian', ['tab' => 'penilaian']) }}"
            class="sp-tab {{ $tabAktif === 'penilaian' ? 'active' : '' }}"
        >
            Penilaian Magang
        </a>

        <a
            href="{{ route('mahasiswa.penilaian', ['tab' => 'sertifikat']) }}"
            class="sp-tab {{ $tabAktif === 'sertifikat' ? 'active' : '' }}"
        >
            Sertifikat Magang
        </a>
    </div>

    @if($tabAktif === 'penilaian')

        @php
            // 1 = kirim form, 2 = menunggu BPS, 3 = hasil tersedia
            $langkahAktif = $penilaianSelesai ? 3 : ($adaTemplate ? 2 : 1);
            $daftarLangkah = [
                1 => ['Kirim form penilaian kampus', 'Tempel link Google Drive form dari kampusmu'],
                2 => ['Diisi oleh BPS Kota Batu', 'Pembimbing lapangan mengisi nilai di form'],
                3 => ['Hasil penilaian siap', 'Unduh form yang sudah dinilai'],
            ];
        @endphp

        {{-- ALUR PENILAIAN: 3 langkah; hanya langkah yang sedang berjalan yang ditampilkan lengkap --}}
        <div class="sp-panel sp-flow">
            <ol class="sp-steps">
                @foreach($daftarLangkah as $no => [$judulLangkah, $ketLangkah])
                    @php $kelasLangkah = ($no < $langkahAktif || $penilaianSelesai) ? 'done' : ($no === $langkahAktif ? 'active' : ''); @endphp
                    <li class="sp-step {{ $kelasLangkah }}">
                        <span class="sp-step-dot">@if($kelasLangkah === 'done')<i class="bi bi-check-lg"></i>@else{{ $no }}@endif</span>
                        <span class="sp-step-text"><strong>{{ $judulLangkah }}</strong><small>{{ $ketLangkah }}</small></span>
                    </li>
                @endforeach
            </ol>

            @if($langkahAktif === 1)
                <div class="sp-flow-body">
                    <div class="sp-flow-title">
                        <span class="sp-flow-badge">Langkah 1</span>
                        <h2>Kirim form penilaian dari kampus</h2>
                        <p>BPS Kota Batu akan mengisi nilai magangmu memakai form resmi dari kampus.</p>
                    </div>

                    <ol class="sp-howto">
                        <li>Minta form penilaian magang ke kampus atau fakultasmu.</li>
                        <li>Unggah form ke Google Drive, lalu salin link-nya.</li>
                        <li>Tempel link di bawah dan klik <strong>Kirim ke Admin BPS</strong>.</li>
                    </ol>

                    <form id="sp-template-form" method="POST" action="{{ $modePreview ? '#' : route('mahasiswa.penilaian.template.kirim') }}">
                    @csrf

                    <div class="sp-field">
                        <label for="sp-template-url">Link Google Drive form penilaian <span class="sp-wajib">*</span></label>
                        <input id="sp-template-url" class="sp-input" type="url" name="template_url" required maxlength="2000"
                               placeholder="https://drive.google.com/..." value="{{ old('template_url', $berkas?->template_url) }}">
                        <div class="sp-help">Pastikan akses tautan diatur ke <strong>"Siapa saja yang memiliki link"</strong> agar Admin BPS bisa membukanya.</div>
                    </div>

                    <div class="sp-flow-2col">
                        <div class="sp-field">
                            <label for="sp-description">Keterangan form <span class="sp-opsional">(opsional)</span></label>
                            <textarea id="sp-description" name="deskripsi_template" class="sp-textarea" maxlength="3000"
                                      placeholder="Contoh: Form penilaian Fakultas Teknik, aspek kedisiplinan, kemampuan teknis, dan kerja sama.">{{ old('deskripsi_template', $berkas?->deskripsi_template) }}</textarea>
                        </div>
                        <div class="sp-field">
                            <label for="sp-note">Pesan untuk Admin <span class="sp-opsional">(opsional)</span></label>
                            <textarea id="sp-note" name="catatan_mahasiswa" class="sp-textarea" maxlength="2000"
                                      placeholder="Contoh: Mohon diisi bagian evaluasi dan ditandatangani pembimbing.">{{ old('catatan_mahasiswa', $berkas?->catatan_mahasiswa) }}</textarea>
                        </div>
                    </div>

                        <div class="sp-actions">
                            <span></span>
                            <button type="submit" class="sp-btn" @disabled($modePreview)><i class="bi bi-send"></i> Kirim ke Admin BPS</button>
                        </div>
                    </form>
                </div>

            @elseif($langkahAktif === 2)
                <div class="sp-flow-body">
                    <div class="sp-flow-title">
                        <span class="sp-flow-badge wait">Langkah 2</span>
                        <h2>Form terkirim, menunggu BPS mengisi penilaian</h2>
                        <p>Kamu tidak perlu melakukan apa-apa. Hasilnya muncul di halaman ini dan kamu mendapat notifikasi lonceng.</p>
                    </div>

                    <div class="sp-doc-row">
                        <i class="bi bi-file-earmark-text sp-doc-ico"></i>
                        <div class="sp-doc-info">
                            <strong>{{ $berkas->template_nama ?: 'Form Penilaian Kampus' }}</strong>
                            <small>Dikirim {{ $tanggalTemplate }}</small>
                        </div>
                        @if($berkas->template_url)
                            <a class="sp-btn secondary sp-btn-sm" href="{{ $berkas->template_url }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right"></i> Buka</a>
                        @endif
                    </div>

                    @if($berkas->deskripsi_template || $berkas->catatan_mahasiswa)
                        <dl class="sp-kv">
                            @if($berkas->deskripsi_template)<dt>Keterangan form</dt><dd>{{ $berkas->deskripsi_template }}</dd>@endif
                            @if($berkas->catatan_mahasiswa)<dt>Pesan untuk Admin</dt><dd>{{ $berkas->catatan_mahasiswa }}</dd>@endif
                        </dl>
                    @endif

                    <details class="sp-ganti" @if($errors->any()) open @endif>
                        <summary><i class="bi bi-pencil"></i> Salah kirim? Ganti link atau keterangan</summary>
                        <form id="sp-template-form" method="POST" action="{{ $modePreview ? '#' : route('mahasiswa.penilaian.template.kirim') }}">
                    @csrf

                    <div class="sp-field">
                        <label for="sp-template-url">Link Google Drive form penilaian <span class="sp-wajib">*</span></label>
                        <input id="sp-template-url" class="sp-input" type="url" name="template_url" required maxlength="2000"
                               placeholder="https://drive.google.com/..." value="{{ old('template_url', $berkas?->template_url) }}">
                        <div class="sp-help">Pastikan akses tautan diatur ke <strong>"Siapa saja yang memiliki link"</strong> agar Admin BPS bisa membukanya.</div>
                    </div>

                    <div class="sp-flow-2col">
                        <div class="sp-field">
                            <label for="sp-description">Keterangan form <span class="sp-opsional">(opsional)</span></label>
                            <textarea id="sp-description" name="deskripsi_template" class="sp-textarea" maxlength="3000"
                                      placeholder="Contoh: Form penilaian Fakultas Teknik, aspek kedisiplinan, kemampuan teknis, dan kerja sama.">{{ old('deskripsi_template', $berkas?->deskripsi_template) }}</textarea>
                        </div>
                        <div class="sp-field">
                            <label for="sp-note">Pesan untuk Admin <span class="sp-opsional">(opsional)</span></label>
                            <textarea id="sp-note" name="catatan_mahasiswa" class="sp-textarea" maxlength="2000"
                                      placeholder="Contoh: Mohon diisi bagian evaluasi dan ditandatangani pembimbing.">{{ old('catatan_mahasiswa', $berkas?->catatan_mahasiswa) }}</textarea>
                        </div>
                    </div>

                            <div class="sp-actions">
                                <span></span>
                                <button type="submit" class="sp-btn" @disabled($modePreview)><i class="bi bi-arrow-repeat"></i> Kirim Pembaruan</button>
                            </div>
                        </form>
                    </details>
                </div>

            @else
                <div class="sp-flow-body">
                    <div class="sp-flow-title">
                        <span class="sp-flow-badge done">Selesai</span>
                        <h2>Hasil penilaian magangmu sudah tersedia</h2>
                        <p>Unduh form yang sudah dinilai BPS Kota Batu, lalu serahkan ke kampus sesuai ketentuan kampusmu.</p>
                    </div>

                    @if($berkas->hasil_path || $berkas->hasil_url)
                        <div class="sp-doc-row hasil">
                            <i class="bi bi-file-earmark-check sp-doc-ico"></i>
                            <div class="sp-doc-info">
                                <strong>{{ $berkas->hasil_nama ?: 'Hasil Penilaian Magang BPS' }}</strong>
                                <small>Dikirim {{ $tanggalHasil }}</small>
                            </div>
                            @if($berkas->hasil_path)
                                <a class="sp-btn sp-btn-sm" href="{{ route('mahasiswa.penilaian.hasil.unduh', $berkas->id) }}"><i class="bi bi-download"></i> Unduh</a>
                            @endif
                            @if($berkas->hasil_url)
                                <a class="sp-btn {{ $berkas->hasil_path ? 'secondary' : '' }} sp-btn-sm" href="{{ $berkas->hasil_url }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right"></i> Buka</a>
                            @endif
                        </div>
                    @endif

                    @if($berkas->deskripsi_hasil)
                        <dl class="sp-kv"><dt>Keterangan dari BPS</dt><dd>{{ $berkas->deskripsi_hasil }}</dd></dl>
                    @endif

                    @if($berkas->template_url)
                        <p class="sp-help" style="margin-top:12px">Form kampus yang kamu kirim ({{ $tanggalTemplate }}):
                            <a href="{{ $berkas->template_url }}" target="_blank" rel="noopener noreferrer">buka form asli</a>.</p>
                    @endif

                    <a class="sp-next" href="{{ route('mahasiswa.penilaian', ['tab' => 'sertifikat']) }}">
                        <i class="bi bi-award"></i> Lihat Sertifikat Magang <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            @endif
        </div>

    @else

        @php
            $pelaksanaan = $pengajuan->status_pelaksanaan;
            $magangSelesai = $pelaksanaan === 'selesai';
            [, $akhirMagang] = \App\Http\Controllers\Mahasiswa\LogbookController::periode($pengajuan);
            $akhirMagang = $akhirMagang ? \Illuminate\Support\Carbon::parse($akhirMagang) : null;
            $sisaHari = $akhirMagang && !$magangSelesai ? (int) now()->startOfDay()->diffInDays($akhirMagang->copy()->startOfDay(), false) : null;
            // 1 = masih magang, 2 = menunggu admin menerbitkan, 3 = sertifikat terbit
            $langkahCert = $sertifikatTerbit ? 3 : ($magangSelesai ? 2 : 1);
            $langkahSertifikat = [
                1 => ['Selesaikan magang', 'Admin menandai magang selesai'],
                2 => ['Sertifikat diterbitkan', 'Admin BPS menyiapkan & menandatangani'],
                3 => ['Siap diunduh', 'Unduh PDF sertifikatmu'],
            ];
        @endphp

        {{-- ALUR SERTIFIKAT: 3 langkah --}}
        <div class="sp-panel sp-flow">
            <ol class="sp-steps">
                @foreach($langkahSertifikat as $no => [$judulLangkah, $ketLangkah])
                    @php $kelasLangkah = ($no < $langkahCert || $sertifikatTerbit) ? 'done' : ($no === $langkahCert ? 'active' : ''); @endphp
                    <li class="sp-step {{ $kelasLangkah }}">
                        <span class="sp-step-dot">@if($kelasLangkah === 'done')<i class="bi bi-check-lg"></i>@else{{ $no }}@endif</span>
                        <span class="sp-step-text"><strong>{{ $judulLangkah }}</strong><small>{{ $ketLangkah }}</small></span>
                    </li>
                @endforeach
            </ol>

            <div class="sp-flow-body">
                @if($sertifikatTerbit)
                    <div class="sp-flow-title">
                        <span class="sp-flow-badge done">Sudah Terbit</span>
                        <h2>Selamat, sertifikat magangmu sudah terbit 🎉</h2>
                        <p>Sertifikat resmi dari BPS Kota Batu. Unduh PDF-nya untuk disimpan atau dilampirkan ke kampus.</p>
                    </div>

                @php
                    $dariEditor = filled($sertifikat->nama_penandatangan);
                    $adaPdf = filled($sertifikat->file_path);
                    $isianCert = [
                        'instansi' => $sertifikat->nama_instansi && $sertifikat->nama_instansi !== 'BPS Kota Batu' ? $sertifikat->nama_instansi : 'Badan Pusat Statistik Kota Batu',
                        'nomor' => $sertifikat->nomor_sertifikat,
                        'nama' => $sertifikat->nama_penerima,
                        'nim' => $sertifikat->nim,
                        'kampus' => collect([$sertifikat->nama_kampus, $sertifikat->program_studi])->filter()->implode(' / '),
                        'mulai' => $sertifikat->tanggal_mulai?->translatedFormat('j F Y'),
                        'selesai' => $sertifikat->tanggal_selesai?->translatedFormat('j F Y'),
                        'terbit' => $sertifikat->tanggal_terbit?->translatedFormat('j F Y'),
                        'jabatan' => $sertifikat->jabatan_penandatangan,
                        'pejabat' => $sertifikat->nama_penandatangan,
                        'nip' => $sertifikat->nip_penandatangan,
                    ];
                @endphp
                <div class="sp-cert-bar">
                    <div class="sp-cert-bar-ikon"><i class="bi bi-file-earmark-pdf-fill"></i></div>
                    <div class="sp-cert-bar-info">
                        <div class="sp-cert-bar-judul">
                            Sertifikat Penyelesaian Magang
                            <span class="sp-badge done">Sudah Terbit</span>
                        </div>
                        <div class="sp-cert-bar-meta">
                            <span><i class="bi bi-hash"></i>{{ $sertifikat->nomor_sertifikat ?? '-' }}</span>
                            <span><i class="bi bi-calendar-check"></i>Terbit {{ $sertifikat->tanggal_terbit?->translatedFormat('j F Y') ?? '-' }}</span>
                            <span><i class="bi bi-person"></i>{{ $sertifikat->nama_penerima }}</span>
                        </div>
                    </div>
                    <div class="sp-cert-bar-aksi">
                        @if($adaPdf)
                            <a class="sp-btn sp-btn-garis" href="{{ route('mahasiswa.sertifikat.pdf') }}" target="_blank" rel="noopener"><i class="bi bi-eye"></i> Lihat</a>
                            <a class="sp-btn" href="{{ route('mahasiswa.sertifikat.pdf', ['unduh' => 1]) }}"><i class="bi bi-download"></i> Unduh PDF</a>
                        @elseif($dariEditor)
                            <button type="button" class="sp-btn" id="sp-unduh-cert" data-file="Sertifikat Magang - {{ $sertifikat->nama_penerima }}.pdf"><i class="bi bi-download"></i> Unduh PDF</button>
                        @elseif(\App\Support\Tautan::valid($sertifikat->file_url))
                            <a class="sp-btn" href="{{ $sertifikat->file_url }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-download"></i> Unduh Sertifikat</a>
                        @endif
                    </div>
                </div>

                @if($dariEditor && !$adaPdf)
                    {{-- Sumber PDF bila berkas belum tersimpan; tidak ditampilkan. --}}
                    <div aria-hidden="true" style="position:absolute;left:-10000px;top:0;width:1123px"><div class="bps-cert-frame"><x-sertifikat-bps id="sp-cert" :data="$isianCert" /></div></div>
                @endif
                @if($dariEditor && !$adaPdf)
                    <script src="{{ asset('vendor/sertifikat/html2canvas.min.js') }}"></script>
                    <script src="{{ asset('vendor/sertifikat/jspdf.umd.min.js') }}"></script>
                @endif
                @if($dariEditor)
                    <script src="{{ asset('js/sertifikat-bps.js') }}?v=1"></script>
                    <script>
                        document.getElementById('sp-unduh-cert')?.addEventListener('click', async function () {
                            this.disabled = true;
                            try { await SertifikatBPS.unduhPdf(document.getElementById('sp-cert'), this.dataset.file); }
                            catch (e) { alert('PDF belum bisa dibuat. Coba muat ulang halaman.'); }
                            finally { this.disabled = false; }
                        });
                    </script>
                @endif

                    @if($sertifikat->tanggal_mulai || $sertifikat->nama_penandatangan)
                        <dl class="sp-kv">
                            @if($sertifikat->tanggal_mulai)
                                <dt>Masa magang</dt>
                                <dd>{{ $sertifikat->tanggal_mulai->translatedFormat('j F Y') }} – {{ $sertifikat->tanggal_selesai?->translatedFormat('j F Y') ?? '-' }}</dd>
                            @endif
                            @if($sertifikat->nama_penandatangan)
                                <dt>Ditandatangani</dt>
                                <dd>{{ $sertifikat->nama_penandatangan }}@if($sertifikat->jabatan_penandatangan), {{ $sertifikat->jabatan_penandatangan }}@endif</dd>
                            @endif
                        </dl>
                    @endif

                @elseif($magangSelesai)
                    <div class="sp-flow-title">
                        <span class="sp-flow-badge wait">Langkah 2</span>
                        <h2>Magang selesai, sertifikat sedang disiapkan</h2>
                        <p>Admin BPS Kota Batu sedang menerbitkan sertifikatmu. Kamu tidak perlu melakukan apa-apa; kamu akan mendapat notifikasi lonceng saat sertifikat terbit.</p>
                    </div>
                    <div class="sp-cek">
                        <div class="ok"><i class="bi bi-check-circle-fill"></i> Magang ditandai selesai{{ $akhirMagang ? ' (' . $akhirMagang->translatedFormat('j F Y') . ')' : '' }}</div>
                        <div class="tunggu"><i class="bi bi-hourglass-split"></i> Menunggu penerbitan sertifikat oleh Admin</div>
                    </div>

                @else
                    <div class="sp-flow-title">
                        <span class="sp-flow-badge">Langkah 1</span>
                        <h2>Sertifikat terbit setelah magang selesai</h2>
                        <p>Selesaikan masa magangmu. Setelah Admin menandai magang selesai, sertifikat akan diterbitkan dan muncul di sini.</p>
                    </div>
                    <div class="sp-cert-hitung">
                        <div class="sp-cert-hitung-angka">
                            @if($pelaksanaan === 'belum_mulai')
                                <strong>—</strong><span>belum mulai</span>
                            @elseif($sisaHari !== null && $sisaHari > 0)
                                <strong>{{ $sisaHari }}</strong><span>hari lagi</span>
                            @else
                                <strong><i class="bi bi-flag-fill"></i></strong><span>periode berakhir</span>
                            @endif
                        </div>
                        <div class="sp-cek">
                            <div class="{{ $pelaksanaan === 'belum_mulai' ? '' : 'ok' }}"><i class="bi {{ $pelaksanaan === 'belum_mulai' ? 'bi-circle' : 'bi-check-circle-fill' }}"></i> Magang dimulai</div>
                            <div><i class="bi bi-circle"></i> Magang selesai{{ $akhirMagang ? ' — dijadwalkan ' . $akhirMagang->translatedFormat('j F Y') : '' }}</div>
                            <div><i class="bi bi-circle"></i> Sertifikat diterbitkan Admin BPS</div>
                        </div>
                    </div>
                    <p class="sp-help" style="margin-top:12px">Sambil menunggu, pastikan logbook dan penilaian magangmu sudah lengkap.</p>
                @endif
            </div>
        </div>

    @endif

</div>

@if($tabAktif === 'penilaian' && !$penilaianSelesai)
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('sp-template-form');
    const url = document.getElementById('sp-template-url');

    if (!form || !url) return;

    form.addEventListener('submit', function (event) {
        if (!url.value.trim()) {
            event.preventDefault();
            alert(
                'Isi link Google Drive terlebih dahulu.'
            );
        }
    });
});
</script>
@endif

@endsection
