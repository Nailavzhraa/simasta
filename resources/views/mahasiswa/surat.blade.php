

{{-- resources/views/mahasiswa/surat.blade.php --}}

@extends('layouts.app')

@section('title', 'Surat Keterangan - SIMASTA')

@section('page-title', 'Surat Keterangan')

@section('user-role', 'Mahasiswa')

@section('sidebar')

    @include('layouts.mahasiswa')

@endsection

@section('content')

@php

    $tabAktif = request('tab') === 'selesai' ? 'selesai' : 'loa';

    $daftarSurat = collect($surat ?? []);

    $suratLoa = $daftarSurat->first(function ($item) {

        return data_get($item, 'jenis_surat', data_get($item, 'jenis')) === 'loa';

    });

    $suratSelesai = $daftarSurat->first(function ($item) {

        return data_get($item, 'jenis_surat', data_get($item, 'jenis')) === 'selesai_magang';

    });

    $statusLoa = data_get($suratLoa, 'status', 'belum_diajukan');

    $statusSelesai = data_get($suratSelesai, 'status', 'belum_diajukan');

    $labelStatus = [

        'belum_diajukan' => 'Belum Diajukan',

        'diajukan' => 'Diajukan',

        'diproses' => 'Sedang Diproses',

        'draft' => 'Menunggu Admin',

        'terbit' => 'Sudah Terbit',

        'ditolak' => 'Ditolak',

        'belum_terbit' => 'Belum Terbit',

    ];

    $linkLoa = data_get($suratLoa, 'file_url');

    $linkLoa = filter_var($linkLoa, FILTER_VALIDATE_URL) && str_starts_with($linkLoa, 'https://') ? $linkLoa : null;

    // LoA buatan editor SIMASTA berupa PDF di server.
    $pdfLoa = $suratLoa instanceof \App\Models\SuratKeterangan && $suratLoa->status === 'terbit' && $suratLoa->punyaPdf();

    if ($pdfLoa) {
        $linkLoa = route('mahasiswa.surat.loa.pdf');
    }

    $pdfSelesai = $suratSelesai instanceof \App\Models\SuratKeterangan && $suratSelesai->status === 'terbit' && $suratSelesai->punyaPdf();

    if ($pdfSelesai) {
        $linkSelesai = route('mahasiswa.surat.selesai.pdf');
    }

    $linkSelesai = data_get($suratSelesai, 'file_url');

    $linkSelesai = filter_var($linkSelesai, FILTER_VALIDATE_URL) && str_starts_with($linkSelesai, 'https://') ? $linkSelesai : null;

@endphp

<style>

    .sk-page {

        font-family: Arial, sans-serif;

        color: #334155;

        display: flex;

        flex-direction: column;

        gap: 20px;

    }

    .sk-page * {

        box-sizing: border-box;

    }

    .sk-hero {

        background: linear-gradient(

            115deg,

            #ffffff 0%,

            #eaf3ff 64%,

            #e5f7ee 100%

        );

        border: 1px solid #dbeafe;

        border-radius: 16px;

        padding: 26px 28px;

        display: flex;

        align-items: center;

        justify-content: space-between;

        gap: 16px;

    }

    .sk-eyebrow {

        color: #2563eb;

        font-size: 11px;

        font-weight: 700;

        letter-spacing: .8px;

        margin-bottom: 9px;

    }

    .sk-hero h1 {

        color: #163f71;

        font-size: 25px;

        margin: 0 0 9px;

    }

    .sk-hero p {

        font-size: 13px;

        color: #64748b;

        line-height: 1.7;

        max-width: 650px;

        margin: 0;

    }

    .sk-hero-icon {

        width: 50px;

        height: 50px;

        background: #dbeafe;

        color: #2563eb;

        border-radius: 13px;

        display: grid;

        place-items: center;

        flex-shrink: 0;

        font-size: 24px;

    }

    .sk-stats {

        display: grid;

        grid-template-columns: repeat(3, minmax(0, 1fr));

        gap: 14px;

    }

    .sk-stat {

        display: flex;

        align-items: center;

        gap: 13px;

        padding: 18px;

        border: 1px solid #e2e8f0;

        border-radius: 13px;

        background: #fff;

        min-width: 0;

    }

    .sk-stat-icon {

        width: 42px;

        height: 42px;

        border-radius: 11px;

        display: grid;

        place-items: center;

        flex-shrink: 0;

        font-size: 19px;

    }

    .sk-blue { background: #dbeafe; color: #2563eb; }

    .sk-green { background: #dcfce7; color: #059669; }

    .sk-orange { background: #ffedd5; color: #ea580c; }

    .sk-stat-label {

        font-size: 11px;

        color: #64748b;

        margin-bottom: 5px;

    }

    .sk-stat-value {

        color: #163f71;

        font-size: 13px;

        font-weight: 700;

        line-height: 1.5;

    }

    .sk-tabs {

        display: flex;

        gap: 9px;

        flex-wrap: wrap;

    }

    .sk-tab {

        display: inline-flex;

        align-items: center;

        gap: 9px;

        padding: 12px 17px;

        color: #64748b;

        background: #fff;

        border: 1px solid #e2e8f0;

        border-radius: 10px;

        text-decoration: none;

        font-size: 12px;

        font-weight: 700;

        transition: .2s;

    }

    .sk-tab:hover {

        color: #2563eb;

        border-color: #93c5fd;

    }

    .sk-tab.active {

        background: #eff6ff;

        color: #1d4ed8;

        border-color: #93c5fd;

    }

    .sk-panel {

        padding: 22px;

        background: #fff;

        border: 1px solid #e2e8f0;

        border-radius: 14px;

        margin-bottom: 16px;

    }

    .sk-panel-title {

        display: flex;

        align-items: center;

        gap: 12px;

        margin-bottom: 20px;

    }

    .sk-panel-title h2 {

        color: #163f71;

        font-size: 17px;

        margin: 0 0 5px;

    }

    .sk-panel-title p {

        color: #94a3b8;

        font-size: 12px;

        margin: 0;

        line-height: 1.6;

    }

    .sk-form-grid {

        display: grid;

        grid-template-columns: repeat(2, minmax(0, 1fr));

        gap: 16px;

    }

    .sk-field {

        margin-bottom: 16px;

    }

    .sk-field label {

        display: block;

        font-size: 12px;

        font-weight: 700;

        color: #334155;

        margin-bottom: 8px;

    }

    .sk-input,

    .sk-select,

    .sk-textarea {

        display: block;

        width: 100%;

        min-height: 43px;

        padding: 11px 13px;

        border: 1px solid #dbe3ee;

        border-radius: 9px;

        background: #f8fafc;

        color: #334155;

        outline: none;

        font: 12px Arial, sans-serif;

    }

    .sk-textarea {

        min-height: 110px;

        resize: vertical;

        line-height: 1.7;

    }

    .sk-input:focus,

    .sk-select:focus,

    .sk-textarea:focus {

        background: #fff;

        border-color: #2563eb;

        box-shadow: 0 0 0 3px rgba(37,99,235,.08);

    }

    .sk-hint {

        font-size: 11px;

        color: #94a3b8;

        line-height: 1.7;

        margin-top: 7px;

    }

    .sk-actions {

        display: flex;

        justify-content: space-between;

        align-items: center;

        flex-wrap: wrap;

        gap: 12px;

        border-top: 1px solid #f1f5f9;

        padding-top: 18px;

        margin-top: 6px;

    }

    .sk-btn {

        display: inline-flex;

        align-items: center;

        justify-content: center;

        gap: 8px;

        padding: 11px 17px;

        min-height: 41px;

        border: 1px solid transparent;

        border-radius: 9px;

        color: #fff;

        background: #2563eb;

        font: 700 12px Arial, sans-serif;

        text-decoration: none;

        cursor: pointer;

    }

    .sk-btn:hover {

        background: #1d4ed8;

        color: #fff;

    }

    .sk-btn-secondary {

        color: #1d4ed8;

        border-color: #bfdbfe;

        background: #eff6ff;

    }

    .sk-btn-secondary:hover {

        background: #dbeafe;

        color: #1d4ed8;

    }

    .sk-btn:disabled {

        opacity: .55;

        cursor: not-allowed;

    }

    .sk-badge {

        display: inline-flex;

        align-items: center;

        gap: 7px;

        padding: 7px 12px;

        font-size: 11px;

        font-weight: 700;

        border-radius: 20px;

    }

    .sk-badge::before {

        content: "";

        width: 7px;

        height: 7px;

        background: currentColor;

        border-radius: 50%;

    }

    .sk-badge.wait {

        background: #fff7ed;

        color: #c2410c;

    }

    .sk-badge.done {

        background: #ecfdf5;

        color: #047857;

    }

    .sk-badge.empty {

        background: #f1f5f9;

        color: #64748b;

    }

    .sk-badge.rejected {

        background: #fef2f2;

        color: #b91c1c;

    }

    .sk-document {

        display: flex;

        align-items: center;

        justify-content: space-between;

        gap: 14px;

        flex-wrap: wrap;

        padding: 16px;

        border: 1px solid #e2e8f0;

        border-radius: 11px;

        background: #fff;

    }

    .sk-document-left {

        display: flex;

        align-items: center;

        gap: 12px;

        min-width: 0;

    }

    .sk-document-name {

        font-size: 13px;

        font-weight: 700;

        color: #163f71;

        margin-bottom: 5px;

    }

    .sk-document-desc {

        font-size: 11px;

        color: #64748b;

        line-height: 1.6;

    }

    .sk-note {

        margin-top: 15px;

        padding: 14px;

        border: 1px solid #dbeafe;

        background: #eff6ff;

        border-radius: 10px;

        font-size: 12px;

        line-height: 1.8;

        color: #475569;

    }

    .sk-note strong {

        display: block;

        color: #1d4ed8;

        margin-bottom: 4px;

    }

    .sk-empty {

        border: 1px dashed #cbd5e1;

        border-radius: 12px;

        background: #f8fafc;

        text-align: center;

        padding: 35px 18px;

    }

    .sk-empty-icon {

        width: 55px;

        height: 55px;

        margin: 0 auto 15px;

        border-radius: 50%;

        background: #eaf2ff;

        color: #2563eb;

        display: grid;

        place-items: center;

        font-size: 24px;

    }

    .sk-empty h3 {

        color: #163f71;

        font-size: 15px;

        margin: 0 0 9px;

    }

    .sk-empty p {

        font-size: 12px;

        color: #64748b;

        line-height: 1.8;

        margin: 0 auto;

        max-width: 470px;

    }

    .sk-flow {

        display: grid;

        grid-template-columns: repeat(3, minmax(0, 1fr));

        gap: 12px;

    }

    .sk-flow-item {

        padding: 15px;

        border: 1px solid #e2e8f0;

        border-radius: 10px;

        background: #f8fafc;

    }

    .sk-flow-number {

        display: grid;

        place-items: center;

        width: 28px;

        height: 28px;

        border-radius: 50%;

        background: #dbeafe;

        color: #1d4ed8;

        font-weight: 700;

        font-size: 12px;

        margin-bottom: 11px;

    }

    .sk-flow-item strong {

        display: block;

        font-size: 12px;

        color: #163f71;

        margin-bottom: 6px;

    }

    .sk-flow-item p {

        color: #64748b;

        font-size: 11px;

        line-height: 1.7;

        margin: 0;

    }

    .sk-preview-notice {

        padding: 12px 14px;

        background: #fff7ed;

        border: 1px solid #fed7aa;

        border-radius: 9px;

        color: #9a3412;

        font-size: 11px;

        line-height: 1.7;

    }

    .sk-info-grid {

        display: grid;

        grid-template-columns: repeat(2, minmax(0, 1fr));

        gap: 12px;

        margin-top: 15px;

    }

    .sk-info-item {

        padding: 13px;

        background: #f8fafc;

        border: 1px solid #e2e8f0;

        border-radius: 9px;

    }

    .sk-info-item span {

        display: block;

        font-size: 11px;

        color: #94a3b8;

        margin-bottom: 5px;

    }

    .sk-info-item strong {

        color: #163f71;

        font-size: 12px;

    }

    @media (max-width: 900px) {

        .sk-stats,

        .sk-flow {

            grid-template-columns: 1fr;

        }

    }

    @media (max-width: 650px) {

        .sk-hero,

        .sk-panel {

            padding: 18px;

        }

        .sk-form-grid,

        .sk-info-grid {

            grid-template-columns: 1fr;

        }

        .sk-hero h1 {

            font-size: 21px;

        }

        .sk-actions .sk-btn {

            width: 100%;

        }

    }

    /* Surat Selesai Magang — status sederhana, dokumen berbasis Google Drive */
    .sk-completion { border: 1px solid #dfe7f1; border-radius: 13px; padding: 20px; background: #fff; }
    .sk-completion-header { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px; }
    .sk-completion-ready { display:flex; align-items:flex-start; gap:11px; margin-top:17px; padding:14px 16px; border:1px solid #bbf7d0; border-radius:10px; background:#f0fdf4; color:#166534; font-size:12px; line-height:1.7; }
    .sk-completion-ready i { font-size:16px; flex-shrink:0; }
    .sk-completion-actions { margin-top:18px; }
    .sk-completion-wait { padding:32px 20px; border:1px dashed #cbd5e1; border-radius:13px; background:#f8fafc; text-align:center; }
    .sk-completion-wait-icon { display:grid; place-items:center; width:62px; height:62px; margin:0 auto 16px; border-radius:16px; background:#e2e8f0; color:#64748b; font-size:27px; }
    .sk-completion-wait h3 { color:#163f71; margin:0 0 10px; font-size:17px; }
    .sk-completion-wait p { margin:0 auto; max-width:540px; line-height:1.85; color:#64748b; font-size:12px; }
    .sk-completion-wait-status { display:inline-flex; align-items:center; gap:7px; margin-top:18px; padding:8px 13px; background:#fff7ed; border-radius:99px; color:#b45309; font-weight:700; font-size:11px; }
    .sk-completion-help { display:flex; gap:10px; align-items:flex-start; margin-top:16px; padding:14px 16px; border:1px solid #dbeafe; border-radius:10px; background:#eff6ff; color:#1e40af; line-height:1.7; font-size:12px; }
    @media(max-width:650px) { .sk-completion { padding:15px; } .sk-completion-actions .sk-btn { width:100%; } }

    /* ===== Alur LoA (3 langkah) ===== */
    .skf{padding:0 !important;overflow:hidden}
    .skf-steps{list-style:none;margin:0;padding:16px 20px;display:grid;grid-template-columns:repeat(3,1fr);gap:10px;background:#f7faff;border-bottom:1px solid #e6edf6}
    .skf-step{display:flex;align-items:center;gap:10px;color:#8496ab}
    .skf-dot{flex:0 0 30px;height:30px;border-radius:50%;display:grid;place-items:center;font-size:13px;font-weight:800;background:#fff;border:2px solid #d5dfeb;color:#8496ab}
    .skf-text{display:flex;flex-direction:column;line-height:1.3;min-width:0}
    .skf-text strong{font-size:12.5px;color:inherit}
    .skf-text small{font-size:10.5px;color:#9aaabb}
    .skf-step.active{color:#1d4f8b}
    .skf-step.active .skf-dot{background:#2563eb;border-color:#2563eb;color:#fff;box-shadow:0 0 0 4px #dbe7ff}
    .skf-step.done{color:#0f7a4f}
    .skf-step.done .skf-dot{background:#16a34a;border-color:#16a34a;color:#fff}
    .skf-step.gagal{color:#b91c1c}
    .skf-step.gagal .skf-dot{background:#dc2626;border-color:#dc2626;color:#fff}
    .skf-body{padding:20px 22px}
    .skf-title h2{margin:6px 0 4px;font-size:17px;color:#173e6c}
    .skf-title p{margin:0 0 14px;font-size:12px;color:#6a7e95;line-height:1.6}
    .skf-badge{display:inline-block;font-size:10.5px;font-weight:800;padding:3px 9px;border-radius:20px;background:#e8f0ff;color:#2457a6}
    .skf-badge.wait{background:#fff3e0;color:#b45309}
    .skf-badge.done{background:#e6f7ee;color:#0f7a4f}
    .skf-badge.gagal{background:#fdecec;color:#b91c1c}
    .skf-atas-nama{display:flex;align-items:center;gap:8px;padding:9px 12px;margin-bottom:14px;border-radius:9px;background:#f4f8fd;font-size:12px;color:#40597a}
    .skf-wajib{color:#dc2626}
    .skf-doc{display:flex;align-items:center;gap:12px;padding:12px 14px;border:1px solid #e2e9f2;border-radius:11px;background:#fbfdff}
    .skf-doc.terbit{border-color:#bfe6cf;background:#f3fbf6}
    .skf-doc-ico{font-size:24px;color:#16a34a}
    .skf-doc-ico.wait{color:#d97706}
    .skf-doc-info{flex:1;min-width:0;display:flex;flex-direction:column}
    .skf-doc-info strong{font-size:13px;color:#1e3a5f}
    .skf-doc-info small{font-size:11px;color:#8496ab}
    .skf-kv{margin:12px 0 0;display:grid;grid-template-columns:150px 1fr;gap:6px 12px;font-size:12px}
    .skf-kv dt{color:#8496ab;font-weight:700}
    .skf-kv dd{margin:0;color:#334e6b;white-space:pre-wrap;overflow-wrap:anywhere}
    .skf-catatan{margin-top:12px;padding:11px 13px;border-radius:10px;background:#fef2f2;border:1px solid #fecaca;color:#7f1d1d;font-size:12px;line-height:1.6;white-space:pre-wrap}
    .skf-catatan strong{display:block;margin-bottom:2px}
    .skf-catatan.info{background:#f4f8fd;border-color:#dbe7f5;color:#334e6b}
    @media (max-width:760px){ .skf-steps{grid-template-columns:1fr} .skf-kv{grid-template-columns:1fr} }
    .skf-loa-info{display:flex;gap:10px;align-items:flex-start;background:#eef5ff;border:1px solid #cfe0fb;color:#1e3a8a;border-radius:12px;padding:12px 14px;font-size:13px;line-height:1.55;margin:14px 0 16px}
    .skf-loa-info i{font-size:18px;color:#2563eb;margin-top:1px}
    .skf-loa-grup{border:1px solid #e2e8f0;border-radius:14px;padding:14px 16px 4px;margin-bottom:14px;background:#fbfdff}
    .skf-loa-grup h3{margin:0 0 12px;font-size:13px;font-weight:800;color:#163f71;display:flex;align-items:center;gap:8px}
    .skf-loa-grup h3 i{color:#f39a2b}
    .skf-loa-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
    .skf-loa-tetap{padding:10px 12px;border-radius:10px;background:#f1f5f9;color:#334155;font-size:13.5px;font-weight:700}
    .skf-loa-tetap small{font-weight:400;color:#64748b}
    .skf-loa-aksi{display:flex;gap:8px;flex-wrap:wrap}
    .skf-btn-light{background:#fff !important;color:#174a7c !important;border:1px solid #cbd8e6 !important}
    @media (max-width:640px){.skf-loa-grid{grid-template-columns:1fr}}
    .sk-tab-chip{display:inline-block;margin-left:4px;padding:2px 7px;border-radius:20px;background:#eef2f7;color:#64748b;font-size:9.5px;font-weight:800;letter-spacing:.2px}
    .sk-tab-chip.wajib{background:#fdecec;color:#b91c1c}
    .skf-badge.opsional{background:#eef2f7;color:#64748b}
    .skf-opsional{display:flex;gap:10px;align-items:flex-start;padding:11px 13px;margin-bottom:14px;border-radius:10px;background:#eff6ff;border:1px solid #dbeafe;color:#1e40af;font-size:12px;line-height:1.6}
    .skf-opsional i{font-size:15px;margin-top:1px}
    .skf-doc-ico.biru{color:#2563eb}
    .skf-hitung{padding:6px 12px;border-radius:10px;background:#e8f0ff;color:#2457a6;font-size:11px;white-space:nowrap}
    .skf-hitung strong{font-size:17px;margin-right:2px}
    .skf-cek-judul{margin:16px 0 8px;font-size:12px;font-weight:800;color:#173e6c}
    .skf-cek{list-style:none;margin:0;padding:0;display:grid;gap:7px}
    .skf-cek li{display:flex;align-items:center;gap:9px;padding:9px 12px;border:1px solid #e6edf6;border-radius:9px;font-size:12px;color:#40597a}
    .skf-cek li i{color:#2563eb;font-size:14px}
    .skf-cek li a{margin-left:auto;font-weight:700;color:#2563eb;text-decoration:none;white-space:nowrap}
</style>

<div class="sk-page">

    {{-- PESAN HASIL PENGIRIMAN --}}

    @if(session('success'))

        <div class="sk-note" role="status" style="margin-top:0">

            <strong>Permintaan Berhasil</strong>

            {{ session('success') }}

        </div>

    @endif

    @if($errors->any())

        <div class="sk-preview-notice" role="alert">

            <strong>Periksa pengajuan LoA:</strong>

            <ul style="margin:8px 0 0;padding-left:18px">

                @foreach($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif

    {{-- HEADER --}}

    <div class="sk-hero sim-hero">

        <div>

            <h1>Surat Keterangan</h1>

        </div>

        <div class="sk-hero-icon sim-hero-icon">

            <i class="bi bi-envelope-paper"></i>

        </div>

    </div>

    {{-- RINGKASAN --}}

    <div class="sk-stats">

        <div class="sk-stat">

            <div class="sk-stat-icon sk-blue">

                <i class="bi bi-file-earmark-text"></i>

            </div>

            <div>

                <div class="sk-stat-label">Permintaan LoA</div>

                <div class="sk-stat-value">

                    {{ $labelStatus[$statusLoa] ?? ucfirst($statusLoa) }}

                </div>

            </div>

        </div>

        <div class="sk-stat">

            <div class="sk-stat-icon sk-orange">

                <i class="bi bi-hourglass-split"></i>

            </div>

            <div>

                <div class="sk-stat-label">Surat Selesai Magang</div>

                <div class="sk-stat-value">

                    {{ $labelStatus[$statusSelesai] ?? ucfirst($statusSelesai) }}

                </div>

            </div>

        </div>

        <div class="sk-stat">

            <div class="sk-stat-icon sk-green">

                <i class="bi bi-patch-check"></i>

            </div>

            <div>

                <div class="sk-stat-label">Dokumen Terbit</div>

                <div class="sk-stat-value">

                    {{

                        collect([$suratLoa, $suratSelesai])

                            ->filter(fn ($s) => data_get($s, 'status') === 'terbit')

                            ->count()

                    }}

                </div>

            </div>

        </div>

    </div>

    {{-- TAB --}}

    <div class="sk-tabs">

        <a

            href="{{ route('mahasiswa.surat', ['tab' => 'loa']) }}"

            class="sk-tab {{ $tabAktif === 'loa' ? 'active' : '' }}"

        >

            <i class="bi bi-file-earmark-check"></i>

            Surat Diterima Magang (LoA)
            <span class="sk-tab-chip">Opsional</span>

        </a>

        <a

            href="{{ route('mahasiswa.surat', ['tab' => 'selesai']) }}"

            class="sk-tab {{ $tabAktif === 'selesai' ? 'active' : '' }}"

        >

            <i class="bi bi-award"></i>

            Surat Selesai Magang
            <span class="sk-tab-chip">Opsional</span>

        </a>

    </div>

    @if($tabAktif === 'loa')

        @php
            // 1 = belum ajukan, 2 = diproses admin (atau ditolak), 3 = LoA terbit
            $langkahLoa = !$suratLoa ? 1 : ($statusLoa === 'terbit' ? 3 : 2);
            $loaDitolak = $statusLoa === 'ditolak';
            $daftarLangkahLoa = [
                1 => ['Ajukan permintaan', 'Isi data surat permohonan kampus'],
                2 => ['Diproses Admin BPS', 'Surat disiapkan & ditandatangani'],
                3 => ['LoA terbit', 'Buka atau unduh suratnya'],
            ];
        @endphp

        {{-- ALUR LoA: 3 langkah --}}
        <div class="sk-panel skf">
            <ol class="skf-steps">
                @foreach($daftarLangkahLoa as $no => [$judulLangkah, $ketLangkah])
                    @php
                        $kelasLangkah = ($no < $langkahLoa || $langkahLoa === 3) ? 'done' : ($no === $langkahLoa ? 'active' : '');
                        if ($no === 2 && $loaDitolak) $kelasLangkah = 'gagal';
                    @endphp
                    <li class="skf-step {{ $kelasLangkah }}">
                        <span class="skf-dot">
                            @if($kelasLangkah === 'done')<i class="bi bi-check-lg"></i>@elseif($kelasLangkah === 'gagal')<i class="bi bi-x-lg"></i>@else{{ $no }}@endif
                        </span>
                        <span class="skf-text"><strong>{{ $judulLangkah }}</strong><small>{{ $ketLangkah }}</small></span>
                    </li>
                @endforeach
            </ol>

            <div class="skf-body">
                @if($langkahLoa === 1)
                    <div class="skf-title">
                        <span class="skf-badge">Langkah 1</span> <span class="skf-badge opsional">Opsional</span>
                        <h2>Ajukan Letter of Acceptance (LoA)</h2>
                        <p>LoA adalah surat resmi bahwa kamu <strong>diterima magang di BPS Kota Batu</strong>, biasanya diminta kampus untuk administrasi atau syarat akademik.</p>
                    </div>

                    <div class="skf-opsional">
                        <i class="bi bi-info-circle-fill"></i>
                        <div>
                            <strong>LoA tidak wajib.</strong>
                            Tidak semua kampus memintanya. Ajukan hanya jika kampus atau fakultasmu memerlukan surat ini. Kalau tidak perlu, lewati saja tab ini, karena magangmu tetap berjalan seperti biasa.
                        </div>
                    </div>

                    <form id="sk-loa-form" method="POST" action="{{ route('mahasiswa.surat.loa.ajukan') }}">
                        @csrf
                        <div class="skf-atas-nama"><i class="bi bi-person-badge"></i> Surat atas nama <strong>{{ auth()->user()->mahasiswa?->nama ?: (auth()->user()->name ?? '') }}</strong>@if(auth()->user()->mahasiswa?->nim) &middot; NIM {{ auth()->user()->mahasiswa->nim }}@endif</div>

                        <div class="skf-loa-info">
                            <i class="bi bi-envelope-paper"></i>
                            <div>LoA adalah <strong>balasan resmi BPS Kota Batu atas surat permohonan magang dari kampusmu</strong>. Siapkan surat permohonan/pengantar dari kampus, lalu salin nomor dan tanggalnya di bawah. Data ini tertulis langsung di LoA.</div>
                        </div>

                        <div class="skf-loa-grup">
                            <h3><i class="bi bi-send"></i> Surat ditujukan kepada</h3>
                            <div class="skf-loa-grid">
                                <div class="sk-field">
                                    <label for="sk-tujuan">Jabatan tujuan <span class="skf-wajib">*</span></label>
                                    <input id="sk-tujuan" class="sk-input" name="tujuan_surat" list="sk-tujuan-list" maxlength="150" required value="{{ old('tujuan_surat') }}" placeholder="Contoh: Dekan">
                                    <datalist id="sk-tujuan-list">
                                        <option value="Dekan"><option value="Wakil Dekan"><option value="Ketua Jurusan"><option value="Ketua Program Studi"><option value="Kepala Departemen">
                                    </datalist>
                                    <div class="sk-hint">Sesuai penandatangan surat permohonan dari kampus.</div>
                                </div>
                                <div class="sk-field">
                                    <label for="sk-fakultas">Fakultas</label>
                                    <input id="sk-fakultas" class="sk-input" name="fakultas" maxlength="150" value="{{ old('fakultas') }}" placeholder="Contoh: Fakultas Vokasi">
                                </div>
                            </div>
                            <div class="sk-field">
                                <label>Perguruan tinggi</label>
                                <div class="skf-loa-tetap">{{ auth()->user()->mahasiswa?->perguruan_tinggi ?: '-' }} <small>(dari Profil)</small></div>
                            </div>
                        </div>

                        <div class="skf-loa-grup">
                            <h3><i class="bi bi-file-earmark-text"></i> Surat permohonan magang dari kampus</h3>
                            <div class="skf-loa-grid">
                                <div class="sk-field">
                                    <label for="sk-nomor-kampus">Nomor surat <span class="skf-wajib">*</span></label>
                                    <input id="sk-nomor-kampus" class="sk-input" name="nomor_surat_kampus" maxlength="150" required value="{{ old('nomor_surat_kampus') }}" placeholder="Contoh: 1437/UN10.F1601/B/DI/2026">
                                </div>
                                <div class="sk-field">
                                    <label for="sk-tanggal-kampus">Tanggal surat <span class="skf-wajib">*</span></label>
                                    <input id="sk-tanggal-kampus" class="sk-input" type="date" name="tanggal_surat_kampus" max="{{ today()->format('Y-m-d') }}" required value="{{ old('tanggal_surat_kampus') }}">
                                </div>
                            </div>
                        </div>

                        <div class="sk-field">
                            <label for="sk-deskripsi">Keterangan tambahan</label>
                            <textarea id="sk-deskripsi" name="deskripsi" class="sk-textarea" maxlength="3000"
                                      placeholder="Opsional. Contoh: Mohon LoA dikirim sebelum 10 Agustus untuk syarat KRS magang.">{{ old('deskripsi') }}</textarea>
                        </div>

                        <div class="sk-actions">
                            <span class="sk-hint">Nama, NIM, periode magang, dan pembimbing lapangan diambil otomatis dari data magangmu. Permintaan hanya bisa dikirim sekali.</span>
                            <button type="submit" class="sk-btn"><i class="bi bi-send"></i> Ajukan Permintaan LoA</button>
                        </div>
                    </form>

                @elseif($langkahLoa === 2 && !$loaDitolak)
                    <div class="skf-title">
                        <span class="skf-badge wait">Langkah 2</span>
                        <h2>Permintaan terkirim, LoA sedang disiapkan</h2>
                        <p>Kamu tidak perlu melakukan apa-apa. Saat LoA terbit, tautannya muncul di sini dan kamu mendapat notifikasi lonceng.</p>
                    </div>
                    <div class="skf-doc">
                        <i class="bi bi-hourglass-split skf-doc-ico wait"></i>
                        <div class="skf-doc-info">
                            <strong>Letter of Acceptance (LoA)</strong>
                            <small>Diajukan {{ data_get($suratLoa, 'created_at')?->translatedFormat('j F Y, H.i') ?? '-' }}</small>
                        </div>
                        <span class="sk-badge wait">{{ $labelStatus[$statusLoa] ?? 'Menunggu Admin' }}</span>
                    </div>
                    <dl class="skf-kv">
                        @if(data_get($suratLoa, 'tujuan_surat'))
                            <dt>Ditujukan kepada</dt><dd>{{ data_get($suratLoa, 'tujuan_surat') }}{{ data_get($suratLoa, 'fakultas') ? ' ' . data_get($suratLoa, 'fakultas') : '' }} · {{ data_get($suratLoa, 'nama_kampus') ?: '-' }}</dd>
                        @endif
                        @if(data_get($suratLoa, 'nomor_surat_kampus'))
                            <dt>Surat permohonan kampus</dt><dd>{{ data_get($suratLoa, 'nomor_surat_kampus') }} · {{ data_get($suratLoa, 'tanggal_surat_kampus')?->translatedFormat('j F Y') }}</dd>
                        @endif
                        @if(data_get($suratLoa, 'deskripsi'))
                            <dt>Keterangan</dt><dd>{{ data_get($suratLoa, 'deskripsi') }}</dd>
                        @endif
                    </dl>

                @elseif($loaDitolak)
                    <div class="skf-title">
                        <span class="skf-badge gagal">Ditolak</span>
                        <h2>Permintaan LoA ditolak</h2>
                        <p>Baca catatan Admin di bawah. Jika perlu mengajukan ulang, hubungi Admin BPS Kota Batu (menu <a href="{{ route('mahasiswa.bantuan') }}">Bantuan</a>).</p>
                    </div>
                    @if(data_get($suratLoa, 'catatan_admin'))
                        <div class="skf-catatan"><strong>Catatan Admin</strong>{{ data_get($suratLoa, 'catatan_admin') }}</div>
                    @endif

                @else
                    <div class="skf-title">
                        <span class="skf-badge done">Sudah Terbit</span>
                        <h2>LoA kamu sudah terbit</h2>
                        <p>Buka suratnya, lalu unduh atau cetak untuk diserahkan ke kampus.</p>
                    </div>
                    <div class="skf-doc terbit">
                        <i class="bi bi-file-earmark-check skf-doc-ico"></i>
                        <div class="skf-doc-info">
                            <strong>Letter of Acceptance (LoA){{ data_get($suratLoa, 'nomor_surat') ? ' · ' . data_get($suratLoa, 'nomor_surat') : '' }}</strong>
                            <small>Terbit {{ (data_get($suratLoa, 'diterbitkan_at') ?? data_get($suratLoa, 'tanggal_surat'))?->translatedFormat('j F Y') ?? '-' }} · BPS Kota Batu</small>
                        </div>
                        @if($pdfLoa)
                            <div class="skf-loa-aksi">
                                <a href="{{ $linkLoa }}" class="sk-btn" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf"></i> Buka LoA</a>
                                <a href="{{ route('mahasiswa.surat.loa.pdf', ['unduh' => 1]) }}" class="sk-btn skf-btn-light"><i class="bi bi-download"></i> Unduh PDF</a>
                            </div>
                        @elseif($linkLoa)
                            <a href="{{ $linkLoa }}" class="sk-btn" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right"></i> Buka LoA</a>
                        @else
                            <span class="sk-badge wait">PDF sedang disiapkan</span>
                        @endif
                    </div>
                    @if(data_get($suratLoa, 'catatan_admin'))
                        <div class="skf-catatan info"><strong>Catatan Admin</strong>{{ data_get($suratLoa, 'catatan_admin') }}</div>
                    @endif
                @endif
            </div>
        </div>

    @else

        @php
            // 1 = belum ajukan, 2 = menunggu (magang berjalan / disiapkan Admin), 3 = surat terbit
            [, $akhirMagang] = \App\Http\Controllers\Mahasiswa\LogbookController::periode($pengajuan);
            $akhirMagang = $akhirMagang ? \Illuminate\Support\Carbon::parse($akhirMagang) : null;
            $magangSelesai = $pengajuan->status_pelaksanaan === 'selesai';
            $langkahSel = !$suratSelesai ? 1 : ($statusSelesai === 'terbit' ? 3 : 2);
            $sisaHariSel = $akhirMagang ? (int) now()->startOfDay()->diffInDays($akhirMagang->copy()->startOfDay(), false) : null;
            $daftarLangkahSel = [
                1 => ['Ajukan permintaan', 'Hanya jika kampus memerlukan'],
                2 => ['Diterbitkan Admin BPS', $akhirMagang ? 'Setelah magang selesai ' . $akhirMagang->translatedFormat('j M Y') : 'Setelah magang selesai'],
                3 => ['Surat terbit', 'Buka atau unduh suratnya'],
            ];
        @endphp

        {{-- ALUR SURAT SELESAI MAGANG: 3 langkah, opsional --}}
        <div class="sk-panel skf">
            <ol class="skf-steps">
                @foreach($daftarLangkahSel as $no => [$judulLangkah, $ketLangkah])
                    @php
                        $kelasLangkah = ($no < $langkahSel || $langkahSel === 3) ? 'done' : ($no === $langkahSel ? 'active' : '');
                    @endphp
                    <li class="skf-step {{ $kelasLangkah }}">
                        <span class="skf-dot">
                            @if($kelasLangkah === 'done')<i class="bi bi-check-lg"></i>@else{{ $no }}@endif
                        </span>
                        <span class="skf-text"><strong>{{ $judulLangkah }}</strong><small>{{ $ketLangkah }}</small></span>
                    </li>
                @endforeach
            </ol>

            <div class="skf-body">
                @if($langkahSel === 1)
                    <div class="skf-title">
                        <span class="skf-badge">Langkah 1</span> <span class="skf-badge opsional">Opsional</span>
                        <h2>Ajukan Surat Keterangan Selesai Magang</h2>
                        <p>Surat resmi dari BPS Kota Batu bahwa kamu <strong>telah menyelesaikan magang</strong>, biasanya diminta kampus untuk penilaian atau syarat akademik.</p>
                    </div>

                    <div class="skf-opsional">
                        <i class="bi bi-info-circle-fill"></i>
                        <div>
                            <strong>Surat ini tidak wajib.</strong>
                            Setiap kampus punya aturan berbeda. Ajukan hanya jika kampus atau fakultasmu memerlukannya. Sertifikat magang tetap kamu terima walaupun tidak mengajukan surat ini.
                        </div>
                    </div>

                    <div class="skf-doc">
                        <i class="bi bi-calendar2-check skf-doc-ico biru"></i>
                        <div class="skf-doc-info">
                            <strong>Masa magang berakhir {{ $akhirMagang?->translatedFormat('l, j F Y') ?? '-' }}</strong>
                            <small>
                                @if($magangSelesai) Magangmu sudah selesai, surat bisa langsung diproses setelah diajukan
                                @elseif($sisaHariSel === null) Tanggal selesai belum ditentukan
                                @elseif($sisaHariSel > 0) Sisa {{ $sisaHariSel }} hari lagi. Kamu boleh mengajukan sekarang; surat terbit setelah magang selesai
                                @else Periode sudah berakhir, menunggu Admin menandai magangmu selesai
                                @endif
                            </small>
                        </div>
                        @if(!$magangSelesai && $sisaHariSel !== null && $sisaHariSel > 0)
                            <span class="skf-hitung"><strong>{{ $sisaHariSel }}</strong> hari</span>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('mahasiswa.surat.selesai.ajukan') }}" style="margin-top:16px">
                        @csrf
                        <div class="skf-atas-nama"><i class="bi bi-person-badge"></i> Surat atas nama <strong>{{ auth()->user()->mahasiswa?->nama ?: (auth()->user()->name ?? '') }}</strong>@if(auth()->user()->mahasiswa?->nim) &middot; NIM {{ auth()->user()->mahasiswa->nim }}@endif</div>
                        <div class="sk-field">
                            <label for="sk-deskripsi-selesai">Keterangan tambahan</label>
                            <textarea id="sk-deskripsi-selesai" name="deskripsi" class="sk-textarea" maxlength="3000"
                                      placeholder="Opsional. Contoh: Surat ditujukan kepada Ketua Program Studi untuk syarat nilai magang.">{{ old('deskripsi') }}</textarea>
                        </div>
                        <div class="sk-actions">
                            <span class="sk-hint">Pastikan nama dan NIM di profil sudah benar, karena data ini yang tertulis di surat. Permintaan hanya bisa dikirim sekali.</span>
                            <button type="submit" class="sk-btn"><i class="bi bi-send"></i> Ajukan Surat Selesai Magang</button>
                        </div>
                    </form>

                @elseif($langkahSel === 2)
                    <div class="skf-title">
                        <span class="skf-badge wait">Langkah 2</span>
                        @if($magangSelesai)
                            <h2>Magang selesai, surat sedang disiapkan</h2>
                            <p>Admin BPS Kota Batu sedang menyiapkan suratmu. Saat terbit, suratnya muncul di sini dan kamu mendapat notifikasi lonceng.</p>
                        @else
                            <h2>Permintaan tercatat, surat terbit setelah magang selesai</h2>
                            <p>Selesaikan masa magangmu sampai {{ $akhirMagang?->translatedFormat('j F Y') ?? 'akhir periode' }}. Setelah magang ditandai selesai, Admin menerbitkan suratmu.</p>
                        @endif
                    </div>
                    <div class="skf-doc">
                        <i class="bi bi-hourglass-split skf-doc-ico wait"></i>
                        <div class="skf-doc-info">
                            <strong>Surat Keterangan Selesai Magang</strong>
                            <small>Diajukan {{ data_get($suratSelesai, 'created_at')?->translatedFormat('j F Y, H.i') ?? '-' }}</small>
                        </div>
                        <span class="sk-badge wait">{{ $magangSelesai ? 'Menunggu Penerbitan' : 'Menunggu Magang Selesai' }}</span>
                    </div>
                    @if(data_get($suratSelesai, 'deskripsi'))
                        <dl class="skf-kv"><dt>Keterangan</dt><dd>{{ data_get($suratSelesai, 'deskripsi') }}</dd></dl>
                    @endif
                    @unless($magangSelesai)
                        <div class="skf-cek-judul">Supaya suratmu cepat terbit:</div>
                        <ul class="skf-cek">
                            <li><i class="bi bi-journal-check"></i> Isi logbook harian sampai hari terakhir magang. <a href="{{ route('mahasiswa.logbook') }}">Buka Logbook</a></li>
                            <li><i class="bi bi-fingerprint"></i> Absen setiap hari kerja sesuai jam absen.</li>
                        </ul>
                    @endunless

                @else
                    <div class="skf-title">
                        <span class="skf-badge done">Sudah Terbit</span>
                        <h2>Surat selesai magangmu sudah terbit</h2>
                        <p>Buka suratnya, lalu unduh atau cetak untuk diserahkan ke kampus.</p>
                    </div>
                    <div class="skf-doc terbit">
                        <i class="bi bi-file-earmark-check skf-doc-ico"></i>
                        <div class="skf-doc-info">
                            <strong>Surat Keterangan Selesai Magang{{ data_get($suratSelesai, 'nomor_surat') ? ' · ' . data_get($suratSelesai, 'nomor_surat') : '' }}</strong>
                            <small>Terbit {{ (data_get($suratSelesai, 'diterbitkan_at') ?? data_get($suratSelesai, 'tanggal_surat'))?->translatedFormat('j F Y') ?? '-' }} · BPS Kota Batu</small>
                        </div>
                        @if($pdfSelesai)
                            <div class="skf-loa-aksi">
                                <a href="{{ $linkSelesai }}" class="sk-btn" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf"></i> Buka Surat</a>
                                <a href="{{ route('mahasiswa.surat.selesai.pdf', ['unduh' => 1]) }}" class="sk-btn skf-btn-light"><i class="bi bi-download"></i> Unduh PDF</a>
                            </div>
                        @elseif($linkSelesai)
                            <a href="{{ $linkSelesai }}" class="sk-btn" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right"></i> Buka Surat</a>
                        @else
                            <span class="sk-badge wait">PDF sedang disiapkan</span>
                        @endif
                    </div>
                    @if(data_get($suratSelesai, 'catatan_admin'))
                        <div class="skf-catatan info"><strong>Catatan Admin</strong>{{ data_get($suratSelesai, 'catatan_admin') }}</div>
                    @endif
                @endif
            </div>
        </div>
    @endif
</div>
@endsection
