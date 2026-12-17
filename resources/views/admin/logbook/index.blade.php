@extends('layouts.admin')

@section('title', 'Monitoring Logbook - SIMASTA')
@section('page-title', 'Monitoring Logbook')
@section('user-role', 'Admin')
@section('user-avatar', 'A')

@section('content')

@php
    $statistik = $statistik ?? [];
    $matriks = $matriks ?? [];
    $ringkasan = $ringkasan ?? [];
    $tanggalKalender = $tanggalKalender ?? [];
    $tampilan = $tampilan ?? 'logbook';
    $modePresensi = $tampilan === 'presensi';
    $presensiTersedia = $presensiTersedia ?? false;

    $periodeTampil = $daftarBulan[$bulan] . ' ' . $tahun;

    $statusPelaksanaan = [
        'belum_mulai' => 'Belum Mulai',
        'berlangsung' => 'Berlangsung',
        'selesai' => 'Selesai',
    ];

    $cards = [
        ['label' => 'Mahasiswa Diterima', 'value' => $statistik['mahasiswa'] ?? 0, 'icon' => 'bi-people', 'color' => 'blue', 'description' => ($statistik['mahasiswa_aktif'] ?? 0) . ' sedang berlangsung'],
        ['label' => 'Total Logbook', 'value' => $statistik['total'] ?? 0, 'icon' => 'bi-journals', 'color' => 'blue', 'description' => $periodeTampil],
        ['label' => 'Disetujui', 'value' => $statistik['disetujui'] ?? 0, 'icon' => 'bi-check-circle', 'color' => 'green', 'description' => 'Otomatis saat dikirim'],
        ['label' => 'Ditolak', 'value' => $statistik['ditolak'] ?? 0, 'icon' => 'bi-x-circle', 'color' => 'red', 'description' => $periodeTampil],
    ];
@endphp

<style>
    .ml-page {
        font-family: Arial, Helvetica, sans-serif;
        color: #334155;
        min-width: 0;
    }

    .ml-page * {
        box-sizing: border-box;
    }

    .ml-page a {
        text-decoration: none;
    }

    /* HERO */

    .ml-hero-content h1 {
        font-size: 26px;
        color: #163f71;
        margin: 0 0 8px;
        font-weight: 700;
    }

    .ml-hero-content p {
        font-size: 12px;
        color: #64748b;
        line-height: 1.7;
        margin: 0;
    }

    .ml-hero-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 54px;
        height: 54px;
        background: #dbeafe;
        color: #2563eb;
        border-radius: 14px;
        font-size: 24px;
        flex-shrink: 0;
    }

    /* PANEL */

    .ml-panel {
        min-width: 0;
        overflow: hidden;
    }

    .ml-panel h2 {
        margin: 0 0 6px;
        font-size: 17px;
        color: #163f71;
        font-weight: 700;
    }

    .ml-description {
        margin: 0;
        font-size: 12px;
        line-height: 1.6;
        color: #64748b;
    }

    /* TAB MONITORING */

    .ml-tabs {
        display: flex;
        align-items: center;
        gap: 7px;
        margin: 20px 0;
        flex-wrap: wrap;
    }

    .ml-tab {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 10px 16px;
        min-height: 38px;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        background: #f8fafc;
        color: #64748b;
        font-size: 12px;
        font-weight: 700;
        font-family: inherit;
    }

    .ml-tab.active {
        background: #2563eb;
        color: #ffffff;
        border-color: #2563eb;
    }

    .ml-tab:disabled {
        background: #f1f5f9;
        color: #94a3b8;
        cursor: not-allowed;
    }

    /* FILTER */

    .ml-filter {
        display: flex;
        align-items: flex-end;
        flex-wrap: wrap;
        gap: 12px;
        padding-bottom: 18px;
        border-bottom: 1px solid #e2e8f0;
    }

    .ml-filter-item {
        display: flex;
        flex-direction: column;
        gap: 7px;
        flex: 1 1 130px;
        min-width: 0;
    }

    .ml-filter-search {
        flex: 2 1 240px;
    }

    .ml-filter-item label {
        font-size: 11px;
        font-weight: 700;
        color: #475569;
    }

    .ml-filter input,
    .ml-filter select {
        width: 100%;
        min-width: 0;
    }

    .ml-filter-actions {
        display: flex;
        align-items: center;
        gap: 7px;
    }

    /* PERIODE KALENDER */

    .ml-calendar-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin: 20px 0 15px;
    }

    .ml-period {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .ml-period-name {
        color: #163f71;
        font-weight: 700;
        font-size: 16px;
        min-width: 125px;
        text-align: center;
    }

    .ml-nav {
        width: 34px;
        height: 34px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        color: #475569;
        transition: .2s ease;
    }

    .ml-nav:hover {
        background: #eff6ff;
        color: #2563eb;
        border-color: #bfdbfe;
    }

    .ml-calendar-note {
        font-size: 11px;
        color: #94a3b8;
    }

    /* LEGENDA */

    .ml-legend {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px 18px;
        margin-bottom: 17px;
    }

    .ml-legend-item {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 11px;
        color: #64748b;
    }

    .ml-legend-color {
        width: 13px;
        height: 13px;
        border-radius: 4px;
        border: 1px solid rgba(0,0,0,.05);
    }

    /* MATRIKS KALENDER */

    .ml-calendar-scroll {
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 #f1f5f9;
    }

    .ml-calendar-scroll::-webkit-scrollbar {
        height: 8px;
    }

    .ml-calendar-scroll::-webkit-scrollbar-track {
        background: #f1f5f9;
    }

    .ml-calendar-scroll::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 20px;
    }

    .ml-calendar {
        width: max-content;
        min-width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        table-layout: fixed;
    }

    .ml-calendar th {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        border-right: 1px solid #edf2f7;
        color: #64748b;
        vertical-align: middle;
        font-size: 11px;
        font-weight: 700;
    }

    .ml-calendar td {
        border-bottom: 1px solid #edf2f7;
        border-right: 1px solid #edf2f7;
        background: #ffffff;
        vertical-align: middle;
    }

    .ml-calendar tr:last-child td {
        border-bottom: 0;
    }

    /* KOLOM MAHASISWA TETAP */

    .ml-sticky {
        position: sticky;
        left: 0;
        z-index: 3;
        width: 270px;
        min-width: 270px;
        max-width: 270px;
        box-shadow: 3px 0 6px rgba(15,23,42,.04);
    }

    .ml-calendar thead .ml-sticky {
        z-index: 4;
        text-align: left;
        padding: 16px;
        background: #f8fafc;
    }

    .ml-calendar tbody .ml-sticky {
        background: #ffffff;
        padding: 15px 13px;
    }

    .ml-student {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 0;
    }

    .ml-avatar {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        background: #dbeafe;
        color: #2563eb;
        font-size: 16px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        overflow: hidden;
        position: relative;
    }

    .ml-avatar img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .ml-student-info {
        min-width: 0;
        flex: 1;
    }

    .ml-name {
        font-size: 12px;
        font-weight: 700;
        color: #163f71;
        line-height: 1.5;
        overflow-wrap: anywhere;
        margin-bottom: 3px;
    }

    .ml-sub {
        font-size: 10px;
        color: #64748b;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .ml-student-detail {
        display: inline-block;
        margin-top: 6px;
        font-size: 10px;
        font-weight: 700;
        color: #2563eb;
    }

    .ml-student-detail:hover {
        text-decoration: underline;
    }

    /* HEADER TANGGAL */

    .ml-date-head {
        width: 47px;
        min-width: 47px;
        padding: 10px 4px;
        text-align: center;
    }

    .ml-date-number {
        display: flex;
        justify-content: center;
        align-items: center;
        width: 25px;
        height: 25px;
        border-radius: 50%;
        font-size: 12px;
        font-weight: 700;
        margin: 0 auto 4px;
        color: #334155;
    }

    .ml-day-name {
        display: block;
        font-size: 10px;
        font-weight: 400;
        color: #94a3b8;
    }

    .ml-date-head.weekend {
        background: #fff1f2;
    }

    .ml-date-head.weekend .ml-date-number {
        color: #dc2626;
        background: #fee2e2;
    }

    .ml-date-head.weekend .ml-day-name {
        color: #dc2626;
    }

    .ml-date-head.today .ml-date-number {
        outline: 2px solid #2563eb;
        outline-offset: 2px;
    }

    /* KOTAK STATUS */

    .ml-date-cell {
        padding: 5px;
        text-align: center;
        min-width: 47px;
    }

    .ml-cell {
        display: flex;
        justify-content: center;
        align-items: center;
        width: 36px;
        height: 44px;
        margin: 0 auto;
        border: 1px solid transparent;
        border-radius: 7px;
        font-family: inherit;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        transition: .15s ease;
    }

    .ml-cell:hover {
        border-color: currentColor;
        transform: translateY(-1px);
    }

    .ml-done {
        background: #16a34a;
        color: #ffffff;
    }

    .ml-wait {
        background: #ffedd5;
        color: #ea580c;
    }

    .ml-empty {
        background: #f1f5f9;
        color: #94a3b8;
    }

    .ml-holiday {
        background: #fee2e2;
        color: #dc2626;
    }

    .ml-future {
        background: #f8fafc;
        color: #cbd5e1;
    }

    .ml-outside {
        background: #ffffff;
        color: #cbd5e1;
        border: 1px dashed #e2e8f0;
    }

    .ml-total-head {
        min-width: 75px;
        padding: 10px;
        text-align: center;
    }

    .ml-total-cell {
        min-width: 75px;
        padding: 10px;
        text-align: center;
        font-size: 14px;
        font-weight: 700;
        color: #163f71;
    }

    /* EMPTY STATE */

    .ml-no-data {
        padding: 42px 20px;
        text-align: center;
        color: #94a3b8;
        font-size: 12px;
    }

    .ml-no-data i {
        display: block;
        font-size: 30px;
        margin-bottom: 12px;
    }

    /* FOOTER */

    .ml-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        padding-top: 17px;
        color: #64748b;
        font-size: 12px;
    }

    /* MODAL DETAIL */

    .ml-dialog {
        width: min(650px, calc(100vw - 32px));
        max-height: 90vh;
        margin: auto;
        padding: 0;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        background: #ffffff;
        color: #334155;
        box-shadow: 0 20px 60px rgba(15,23,42,.18);
        overflow: auto;
    }

    .ml-dialog::backdrop {
        background: rgba(15,23,42,.48);
        backdrop-filter: blur(2px);
    }

    .ml-dialog-header {
        padding: 20px 23px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
    }

    .ml-dialog-header h2 {
        font-size: 19px;
        color: #163f71;
        margin: 0 0 5px;
    }

    .ml-dialog-header p {
        margin: 0;
        color: #64748b;
        font-size: 12px;
    }

    .ml-close {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        border: 0;
        border-radius: 8px;
        background: #f1f5f9;
        color: #64748b;
        font-size: 18px;
        cursor: pointer;
    }

    .ml-close:hover {
        background: #fee2e2;
        color: #dc2626;
    }

    .ml-dialog-body {
        padding: 23px;
    }

    .ml-detail-profile {
        display: flex;
        align-items: center;
        gap: 12px;
        padding-bottom: 18px;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 18px;
    }

    .ml-detail-profile .ml-avatar {
        width: 49px;
        height: 49px;
    }

    .ml-detail-name {
        font-size: 14px;
        font-weight: 700;
        color: #163f71;
        margin-bottom: 5px;
    }

    .ml-detail-sub {
        color: #64748b;
        font-size: 11px;
        line-height: 1.6;
    }

    .ml-detail-grid {
        display: grid;
        grid-template-columns: repeat(2,minmax(0,1fr));
        gap: 12px;
        margin-bottom: 20px;
    }

    .ml-detail-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 13px;
    }

    .ml-detail-label {
        display: block;
        margin-bottom: 7px;
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
    }

    .ml-detail-value {
        font-size: 12px;
        font-weight: 700;
        line-height: 1.6;
        color: #163f71;
    }

    .ml-detail-status {
        display: inline-flex;
        align-items: center;
        border-radius: 7px;
        padding: 6px 9px;
        font-size: 11px;
        font-weight: 700;
    }

    .ml-detail-field {
        margin-bottom: 18px;
    }

    .ml-detail-field h3 {
        font-size: 12px;
        font-weight: 700;
        color: #163f71;
        margin: 0 0 8px;
    }

    .ml-detail-text {
        padding: 13px;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        background: #f8fafc;
        font-size: 13px;
        line-height: 1.7;
        color: #475569;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    .ml-detail-link {
        font-size: 12px;
        color: #2563eb;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .ml-dialog-footer {
        padding: 17px 23px;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 9px;
        flex-wrap: wrap;
        border-top: 1px solid #e2e8f0;
    }

    .ml-page [hidden],
    .ml-dialog [hidden] {
        display: none !important;
    }

    @media (max-width: 768px) {
        .ml-sticky {
            width: 210px;
            min-width: 210px;
            max-width: 210px;
        }

        .ml-filter-item {
            flex: 1 1 140px;
        }

        .ml-filter-search {
            flex-basis: 100%;
        }

        .ml-filter-actions {
            width: 100%;
        }

        .ml-hero-icon {
            display: none;
        }

        .ml-dialog-body {
            padding: 17px;
        }

        .ml-detail-grid {
            grid-template-columns: 1fr;
        }
    }

    /* ===== Tambahan: presensi, aksi Admin ===== */
    .ml-tab:hover:not(.active) { background:#eef4fb; color:#2563eb; }
    .ml-rejected { background:#fee2e2; color:#dc2626; border-color:#fecaca; }
    /* Warna pekat untuk setiap status presensi: H hijau, I oranye, S biru, A merah. */
    .ml-izin { background:#f59e0b; color:#ffffff; }
    .ml-sakit { background:#2563eb; color:#ffffff; }
    .ml-absent { background:#dc2626; color:#ffffff; }
    .ml-hadir { background:#16a34a; color:#ffffff; }
    .ml-unknown { background:#f8fafc; color:#cbd5e1; }
    .ml-cell { position:relative; }
    .ml-cell .ml-letter { font-size:13px; font-weight:800; }
    .ml-cell .ml-count { position:absolute; bottom:-4px; right:-4px; min-width:15px; height:15px; padding:0 3px; border-radius:8px; background:#193c63; color:#fff; font-size:9px; font-weight:800; line-height:15px; text-align:center; border:1px solid #fff; }
    .ml-entry-tabs { display:flex; flex-wrap:wrap; gap:6px; margin:0 0 14px; }
    .ml-entry-tabs[hidden] { display:none; }
    .ml-entry-tab { border:1px solid #d6e1ee; background:#f5f8fc; color:#35516d; border-radius:999px; padding:5px 12px; font:inherit; font-size:12px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:6px; }
    .ml-entry-tab i { width:8px; height:8px; border-radius:50%; background:#1fa95b; }
    .ml-entry-tab.ditolak i { background:#d93636; }
    .ml-entry-tab.aktif { background:#245fa6; border-color:#245fa6; color:#fff; }
    .ml-cell .ml-pdot { position:absolute; top:3px; right:3px; width:7px; height:7px; border-radius:50%; border:1px solid #fff; }
    .ml-pdot.hadir { background:#10b981; } .ml-pdot.izin { background:#f59e0b; } .ml-pdot.sakit { background:#3b82f6; } .ml-pdot.tidak_hadir { background:#ef4444; }
    .ml-present { box-shadow: inset 0 0 0 2px #a7f3d0; }

    /* ===== Tabel ringkas: kolom mahasiswa dan kotak tanggal lebih kecil ===== */
    .ml-sticky { width:180px; min-width:180px; max-width:180px; }
    .ml-calendar thead .ml-sticky { padding:10px 12px; }
    .ml-calendar tbody .ml-sticky { padding:4px 8px; }
    .ml-student { gap:8px; }
    .ml-avatar { width:26px; height:26px; font-size:11px; }
    .ml-name { font-size:11px; line-height:1.25; margin-bottom:1px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .ml-sub { font-size:9px; line-height:1.3; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .ml-student-detail { margin-top:0; font-size:9px; }
    .ml-date-head { width:30px; min-width:30px; padding:5px 1px; }
    .ml-date-number { width:19px; height:19px; font-size:10px; margin-bottom:1px; }
    .ml-day-name { font-size:8px; }
    .ml-date-cell { padding:2px 1px; min-width:30px; }
    .ml-cell { width:24px; height:24px; border-radius:5px; font-size:11px; }
    .ml-cell .ml-letter { font-size:10px; }
    .ml-cell .ml-count { min-width:13px; height:13px; font-size:8px; bottom:-3px; right:-3px; }
    .ml-cell .ml-pdot { top:2px; right:2px; width:6px; height:6px; }
    .ml-total-head, .ml-total-cell { min-width:64px; }
    @media (max-width: 768px) { .ml-sticky { width:160px; min-width:160px; max-width:160px; } }
    .ml-legend-group { font-size:10px; font-weight:800; color:#475569; text-transform:uppercase; letter-spacing:.05em; }
    .ml-legend-color.ml-absent, .ml-legend-color.ml-izin, .ml-legend-color.ml-sakit, .ml-legend-color.ml-hadir, .ml-legend-color.ml-done { display:inline-flex; align-items:center; justify-content:center; width:17px; height:17px; font-size:9px; font-weight:800; }
    .ml-sum { display:flex; gap:4px; justify-content:center; flex-wrap:wrap; }
    .ml-sum span { min-width:22px; padding:2px 5px; border-radius:6px; font-size:10px; font-weight:800; }
    .ml-banner { display:flex; gap:10px; align-items:flex-start; padding:12px 14px; margin-bottom:15px; border-radius:10px; font-size:12px; line-height:1.6; background:#fff8eb; border:1px solid #f9dcae; color:#8a5507; }
    .ml-banner code { background:#fff; padding:1px 5px; border-radius:4px; font-size:11px; }
    .ml-detail-value.hadir { color:#047857; } .ml-detail-value.izin { color:#c2410c; } .ml-detail-value.sakit { color:#1d4ed8; } .ml-detail-value.tidak_hadir { color:#dc2626; }
    .ml-detail-sub2 { display:block; margin-top:4px; font-size:11px; font-weight:400; color:#64748b; }
    .ml-actions { padding:16px 23px; border-top:1px solid #e2e8f0; background:#fbfdff; }
    .ml-actions-title { font-size:12px; font-weight:700; color:#163f71; margin:0 0 4px; }
    .ml-actions-hint { font-size:11px; color:#64748b; margin:0 0 12px; line-height:1.6; }
    .ml-actions-row { display:flex; gap:8px; flex-wrap:wrap; }
    .ml-btn { display:inline-flex; align-items:center; gap:6px; min-height:36px; padding:8px 14px; border-radius:9px; border:1px solid transparent; font:700 12px Arial,sans-serif; cursor:pointer; color:#fff; }
    .ml-btn-approve { background:#16a34a; } .ml-btn-approve:hover { background:#15803d; }
    .ml-btn-reject { background:#dc2626; } .ml-btn-reject:hover { background:#b91c1c; }
    .ml-btn-delete { background:#fff; color:#b91c1c; border-color:#fecaca; } .ml-btn-delete:hover { background:#fef2f2; }
    .ml-btn:disabled { opacity:.45; cursor:not-allowed; }
    .ml-reject-form { margin-top:12px; }
    .ml-reject-form textarea { width:100%; min-height:80px; padding:10px 12px; border:1px solid #fecaca; border-radius:9px; font:12px/1.6 Arial,sans-serif; resize:vertical; background:#fff; color:#334155; box-sizing:border-box; }
    .ml-reject-form textarea:focus { outline:2px solid rgba(220,38,38,.15); border-color:#dc2626; }
    .ml-reject-form .ml-actions-row { margin-top:8px; justify-content:flex-end; }
</style>

<div class="sa-page ml-page">

    <header class="sa-hero" style="display:flex;align-items:center;justify-content:space-between;gap:15px">
        <div class="ml-hero-content">
            <h1>Monitoring Logbook</h1>
            <p>Logbook mahasiswa langsung tercatat tanpa menunggu persetujuan. Pantau kegiatan dan kehadiran harian, lalu tolak atau hapus kegiatan yang tidak sesuai.</p>
        </div>
        <div class="ml-hero-icon"><i class="bi bi-journal-check"></i></div>
    </header>

    @if(session('success'))<div class="sa-alert sa-alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="sa-alert sa-alert-error">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="sa-alert sa-alert-error">{{ $errors->first() }}</div>@endif

    @unless($presensiTersedia)
        <div class="ml-banner" role="status">
            <i class="bi bi-exclamation-triangle"></i>
            <span>Data presensi belum dapat dibaca SIMASTA, jadi status hadir/izin/sakit/tidak masuk belum tampil. Di server, jalankan <code>deploy/presensi-read-grants.sql</code> sebagai postgres untuk memberi hak baca schema <code>presensi</code>.</span>
        </div>
    @endunless

    <section class="sa-stats">
        @foreach($cards as $card)
            <article class="sa-stat">
                <div class="sa-stat-icon sa-icon-{{ $card['color'] }}"><i class="bi {{ $card['icon'] }}"></i></div>
                <div class="sa-stat-content">
                    <div class="sa-stat-label">{{ $card['label'] }}</div>
                    <div class="sa-stat-value">{{ number_format($card['value'], 0, ',', '.') }}</div>
                    <div class="sa-stat-description">{{ $card['description'] }}</div>
                </div>
            </article>
        @endforeach
    </section>

    <section class="sa-panel ml-panel">
        <div>
            <h2>{{ $modePresensi ? 'Rekap Presensi Mahasiswa' : 'Monitoring Kegiatan Mahasiswa' }}</h2>
            <p class="ml-description">
                @if($modePresensi)
                    Kehadiran harian dari aplikasi Presensi: H hadir, I izin, S sakit, A tidak masuk tanpa keterangan.
                @else
                    Klik tanggal untuk melihat kegiatan, status presensi, serta menyetujui, menolak, atau menghapus logbook.
                @endif
            </p>
        </div>

        <nav class="ml-tabs" aria-label="Tampilan monitoring">
            <a href="{{ route('admin.logbook.index', array_merge(request()->except(['page', 'tampilan']), ['tampilan' => 'logbook'])) }}" class="ml-tab {{ $modePresensi ? '' : 'active' }}" @if(!$modePresensi) aria-current="page" @endif>
                <i class="bi bi-journal-text"></i> Logbook
            </a>
            <a href="{{ route('admin.logbook.index', array_merge(request()->except(['page', 'tampilan']), ['tampilan' => 'presensi'])) }}" class="ml-tab {{ $modePresensi ? 'active' : '' }}" @if($modePresensi) aria-current="page" @endif>
                <i class="bi bi-fingerprint"></i> Presensi
            </a>
        </nav>

        <form action="{{ route('admin.logbook.index') }}" method="GET" class="ml-filter">
            <input type="hidden" name="tampilan" value="{{ $tampilan }}">
            <div class="ml-filter-item ml-filter-search">
                <label for="mlSearch">Cari Mahasiswa</label>
                <input id="mlSearch" class="sa-input" type="search" name="q" placeholder="Nama, NIM, kampus..." value="{{ request('q') }}">
            </div>
            <div class="ml-filter-item">
                <label for="mlBulan">Bulan</label>
                <select id="mlBulan" name="bulan" class="sa-select">
                    @foreach($daftarBulan as $nomor => $namaBulan)
                        <option value="{{ $nomor }}" @selected((int) $bulan === (int) $nomor)>{{ $namaBulan }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ml-filter-item">
                <label for="mlTahun">Tahun</label>
                <input id="mlTahun" name="tahun" type="number" class="sa-input" min="2000" max="2100" value="{{ $tahun }}" required>
            </div>
            <div class="ml-filter-item">
                <label for="mlTimKerja">Tim Kerja</label>
                <select id="mlTimKerja" name="tim_kerja_id" class="sa-select">
                    <option value="">Semua Tim Kerja</option>
                    @foreach($timKerjas as $tim)
                        <option value="{{ $tim->id }}" @selected((string) request('tim_kerja_id') === (string) $tim->id)>{{ $tim->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ml-filter-item">
                <label for="mlPelaksanaan">Status Magang</label>
                <select id="mlPelaksanaan" name="pelaksanaan" class="sa-select">
                    <option value="">Semua Status</option>
                    @foreach($statusPelaksanaan as $key => $label)
                        <option value="{{ $key }}" @selected(request('pelaksanaan') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ml-filter-item">
                <label for="mlPengisian">Pengisian Logbook</label>
                <select id="mlPengisian" name="pengisian" class="sa-select">
                    <option value="">Semua Pengisian</option>
                    <option value="sudah" @selected(request('pengisian') === 'sudah')>Sudah Mengisi</option>
                    <option value="belum" @selected(request('pengisian') === 'belum')>Belum Mengisi</option>
                </select>
            </div>
            <div class="ml-filter-actions">
                <button type="submit" class="sa-btn sa-btn-primary"><i class="bi bi-search"></i> Filter</button>
                <a href="{{ route('admin.logbook.index', ['tampilan' => $tampilan]) }}" class="sa-btn sa-btn-light"><i class="bi bi-arrow-clockwise"></i> Reset</a>
            </div>
        </form>

        @php
            $prevMonth = $awalBulan->copy()->subMonthNoOverflow();
            $nextMonth = $awalBulan->copy()->addMonthNoOverflow();
            $queryPrev = array_merge(request()->except('page'), ['bulan' => $prevMonth->month, 'tahun' => $prevMonth->year]);
            $queryNext = array_merge(request()->except('page'), ['bulan' => $nextMonth->month, 'tahun' => $nextMonth->year]);
        @endphp

        <div class="ml-calendar-toolbar">
            <div class="ml-period">
                @if($prevMonth->year >= 2000)
                    <a href="{{ route('admin.logbook.index', $queryPrev) }}" class="ml-nav" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></a>
                @endif
                <span class="ml-period-name">{{ $periodeTampil }}</span>
                @if($nextMonth->year <= 2100)
                    <a href="{{ route('admin.logbook.index', $queryNext) }}" class="ml-nav" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"></i></a>
                @endif
            </div>
            <div class="ml-calendar-note"><i class="bi bi-arrows-angle-expand"></i> Geser tabel untuk melihat seluruh tanggal.</div>
        </div>

        <div class="ml-legend">
            @if($modePresensi)
                <span class="ml-legend-group">Presensi</span>
                <span class="ml-legend-item"><span class="ml-legend-color ml-hadir">H</span> Hadir</span>
                <span class="ml-legend-item"><span class="ml-legend-color ml-izin">I</span> Izin</span>
                <span class="ml-legend-item"><span class="ml-legend-color ml-sakit">S</span> Sakit</span>
                <span class="ml-legend-item"><span class="ml-legend-color ml-absent">A</span> Tidak masuk</span>
            @else
                <span class="ml-legend-group">Logbook</span>
                <span class="ml-legend-item"><span class="ml-legend-color ml-done">H</span> Hadir, logbook disetujui</span>
                <span class="ml-legend-item"><span class="ml-legend-color ml-rejected"></span> Ditolak</span>
                <span class="ml-legend-item"><span class="ml-legend-color ml-empty ml-present"></span> Hadir, belum isi</span>
                <span class="ml-legend-group">Tanpa logbook</span>
                <span class="ml-legend-item"><span class="ml-legend-color ml-izin">I</span> Izin</span>
                <span class="ml-legend-item"><span class="ml-legend-color ml-sakit">S</span> Sakit</span>
                <span class="ml-legend-item"><span class="ml-legend-color ml-absent">A</span> Tidak masuk</span>
            @endif
            <span class="ml-legend-item"><span class="ml-legend-color ml-holiday"></span> Sabtu / Minggu / Libur</span>
            <span class="ml-legend-item"><span class="ml-legend-color ml-future"></span> Mendatang</span>
            <span class="ml-legend-item"><span class="ml-legend-color ml-outside"></span> Di luar pelaksanaan</span>
        </div>

        @if($daftar->count() > 0)
            <div class="ml-calendar-scroll">
                <table class="ml-calendar">
                    <thead>
                        <tr>
                            <th class="ml-sticky">Mahasiswa</th>
                            @foreach($tanggalKalender as $tgl)
                                <th class="ml-date-head {{ $tgl['libur'] ? 'weekend' : '' }} {{ $tgl['hari_ini'] ? 'today' : '' }}" @if($tgl['nama_libur']) title="{{ $tgl['nama_libur'] }}" @endif>
                                    <span class="ml-date-number">{{ str_pad($tgl['angka'], 2, '0', STR_PAD_LEFT) }}</span>
                                    <span class="ml-day-name">{{ $tgl['hari'] }}</span>
                                </th>
                            @endforeach
                            <th class="ml-total-head">{{ $modePresensi ? 'H / I / S / A' : 'Logbook' }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($daftar as $pengajuan)
                            @php
                                $mhs = $pengajuan->user?->mahasiswa;
                                $nama = $mhs?->nama ?: ($pengajuan->user?->name ?? 'Mahasiswa');
                                $timNama = $pengajuan->timKerja?->nama ?: 'Tim Kerja belum ditentukan';
                                $pembimbingNama = $pengajuan->pembimbingRef?->nama ?: 'Belum ditentukan';
                                $inisial = mb_strtoupper(mb_substr(trim($nama), 0, 1)) ?: 'M';
                                $foto = $mhs?->foto_url;
                                $hit = $ringkasan[$pengajuan->id] ?? [];
                                $detailUrl = route('admin.logbook.show', ['user' => $pengajuan->user_id, 'pengajuan_id' => $pengajuan->id, 'bulan' => $bulan, 'tahun' => $tahun]);
                            @endphp
                            <tr>
                                <td class="ml-sticky">
                                    <div class="ml-student">
                                        <div class="ml-avatar">
                                            <span>{{ $inisial }}</span>
                                            @if($foto)<img src="{{ $foto }}" alt="Foto profil" loading="lazy" onerror="this.remove()">@endif
                                        </div>
                                        <div class="ml-student-info">
                                            <div class="ml-name" title="{{ $nama }}">{{ $nama }}</div>
                                            <div class="ml-sub">NIM: {{ $mhs?->nim ?: '—' }}</div>
                                            <div class="ml-sub" title="{{ $timNama }}">{{ $timNama }}</div>
                                            <a href="{{ $detailUrl }}" class="ml-student-detail">Lihat Detail <i class="bi bi-chevron-right"></i></a>
                                        </div>
                                    </div>
                                </td>

                                @foreach($tanggalKalender as $tgl)
                                    @php
                                        $tanggal = $tgl['tanggal'];
                                        $sel = $matriks[$pengajuan->id][$tanggal];
                                        $p = $sel['presensi'];
                                        $entry = $sel['entry'];
                                        $jumlahEntri = count($sel['entries']);

                                        if ($modePresensi) {
                                            [$kelas, $isi, $label] = match ($p['kode']) {
                                                'hadir' => ['ml-hadir', 'H', $p['label'] . ($p['jam_masuk'] ? ' · masuk ' . $p['jam_masuk'] : '')],
                                                'izin' => ['ml-izin', 'I', 'Izin'],
                                                'sakit' => ['ml-sakit', 'S', 'Sakit'],
                                                'tidak_hadir' => ['ml-absent', 'A', 'Tidak masuk'],
                                                'libur' => ['ml-holiday', '', $p['label']],
                                                'mendatang' => ['ml-future', '', 'Tanggal mendatang'],
                                                'luar' => ['ml-outside', '', 'Di luar pelaksanaan'],
                                                'belum_absen' => ['ml-empty', '', 'Belum absen hari ini'],
                                                default => ['ml-unknown', '', 'Data presensi tidak tersedia'],
                                            };
                                        } else {
                                            $kelas = $sel['kelas'];
                                            $isi = $sel['huruf'];
                                            $label = $sel['label'];
                                        }

                                        $modalData = [
                                            'nama' => $nama, 'inisial' => $inisial, 'foto' => $foto,
                                            'nim' => $mhs?->nim ?: '—', 'tim' => $timNama, 'pembimbing' => $pembimbingNama,
                                            'tanggal' => $tgl['label'], 'status' => $sel['label'], 'class' => $sel['kelas'],
                                            'presensi' => $p, 'entries' => $sel['entries'],
                                            'detail_url' => route('admin.logbook.show', ['user' => $pengajuan->user_id, 'pengajuan_id' => $pengajuan->id, 'tanggal' => $tanggal, 'bulan' => $bulan, 'tahun' => $tahun]),
                                        ];
                                        // Titik hanya untuk presensi yang tidak sesuai (logbook terisi saat izin/sakit/tidak masuk).
                                        $titik = !$modePresensi && $entry && in_array($p['kode'], ['izin', 'sakit', 'tidak_hadir'], true) ? $p['kode'] : null;
                                    @endphp
                                    <td class="ml-date-cell">
                                        <button type="button" class="ml-cell {{ $kelas }}"
                                            data-logbook="{{ json_encode($modalData, JSON_INVALID_UTF8_SUBSTITUTE) }}"
                                            title="{{ $nama }} · {{ $tanggal }} · {{ $label }}{{ !$modePresensi && $jumlahEntri > 1 ? ' · ' . $jumlahEntri . ' kegiatan' : '' }}{{ !$modePresensi && $entry ? ' · Presensi: ' . $p['label'] : '' }}"
                                            aria-label="{{ $nama }}, {{ $tanggal }}, {{ $label }}">
                                            @if($isi)
                                                <span class="ml-letter">{{ $isi }}</span>
                                            @elseif(!$modePresensi && $sel['ikon'])
                                                <i class="bi {{ $sel['ikon'] }}"></i>
                                            @endif
                                            @if($titik)<span class="ml-pdot {{ $titik }}"></span>@endif
                                            @if(!$modePresensi && $jumlahEntri > 1)<span class="ml-count" title="{{ $jumlahEntri }} kegiatan">{{ $jumlahEntri }}</span>@endif
                                        </button>
                                    </td>
                                @endforeach

                                <td class="ml-total-cell">
                                    @if($modePresensi)
                                        @if($presensiTersedia)
                                            <div class="ml-sum">
                                                <span class="ml-hadir" title="Hadir">{{ $hit['hadir'] ?? 0 }}</span>
                                                <span class="ml-izin" title="Izin">{{ $hit['izin'] ?? 0 }}</span>
                                                <span class="ml-sakit" title="Sakit">{{ $hit['sakit'] ?? 0 }}</span>
                                                <span class="ml-absent" title="Tidak masuk">{{ $hit['tidak_hadir'] ?? 0 }}</span>
                                            </div>
                                        @else — @endif
                                    @else
                                        {{ $hit['logbook'] ?? 0 }}
                                        @if(($hit['ditolak'] ?? 0) > 0)
                                            <div style="font-size:10px;color:#dc2626;font-weight:700">{{ $hit['ditolak'] }} ditolak</div>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="ml-no-data"><i class="bi bi-inbox"></i> Tidak ada mahasiswa yang sesuai dengan filter yang dipilih.</div>
        @endif

        <div class="ml-footer">
            <span>Menampilkan {{ $daftar->count() }} dari {{ $daftar->total() }} mahasiswa.</span>
            @if($daftar->hasPages())<div>{{ $daftar->links() }}</div>@endif
        </div>
    </section>
</div>

{{-- MODAL DETAIL --}}
<dialog id="mlDetailDialog" class="ml-dialog">
    <div class="ml-dialog-header">
        <div><h2>Detail Harian</h2><p id="mlModalTanggal">—</p></div>
        <button type="button" class="ml-close" data-close-logbook aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
    </div>

    <div class="ml-dialog-body">
        <div class="ml-detail-profile">
            <div class="ml-avatar"><span id="mlModalInisial">M</span><img id="mlModalFoto" alt="Foto mahasiswa" hidden></div>
            <div>
                <div class="ml-detail-name" id="mlModalNama">Mahasiswa</div>
                <div class="ml-detail-sub" id="mlModalNim">—</div>
                <div class="ml-detail-sub" id="mlModalTim">—</div>
            </div>
        </div>

        <div class="ml-detail-grid">
            <div class="ml-detail-box">
                <span class="ml-detail-label">Status Logbook</span>
                <span id="mlModalStatus" class="ml-detail-status ml-empty">—</span>
                <span class="ml-detail-sub2" id="mlModalRentang"></span>
            </div>
            <div class="ml-detail-box">
                <span class="ml-detail-label">Status Presensi</span>
                <span class="ml-detail-value" id="mlModalPresensi">—</span>
                <span class="ml-detail-sub2" id="mlModalPresensiSub"></span>
            </div>
        </div>

        <div class="ml-entry-tabs" id="mlEntriTabs" hidden></div>

        <div class="ml-detail-field"><h3>Pembimbing Lapangan</h3><div class="ml-detail-text" id="mlModalPembimbing">—</div></div>
        <div class="ml-detail-field"><h3>Deskripsi Aktivitas</h3><div class="ml-detail-text" id="mlModalKegiatan">—</div></div>
        <div class="ml-detail-field" data-entry-only><h3>Capaian</h3><div class="ml-detail-text" id="mlModalCapaian">—</div></div>
        <div class="ml-detail-field" data-entry-only>
            <h3>Bukti Kegiatan</h3>
            <a id="mlModalBukti" class="ml-detail-link" target="_blank" rel="noopener noreferrer" hidden></a>
            <div id="mlModalBuktiKosong" class="ml-detail-text">Tidak ada tautan bukti kegiatan.</div>
        </div>
        <div class="ml-detail-field" data-entry-only><h3>Catatan Admin</h3><div class="ml-detail-text" id="mlModalCatatan">—</div></div>
    </div>

    <div class="ml-actions" id="mlActions" hidden>
        <p class="ml-actions-title">Tindakan Admin</p>
        <p class="ml-actions-hint">Logbook otomatis diterima saat dikirim. Tolak jika tidak sesuai (mahasiswa dapat mengisi ulang), terima kembali bila penolakan keliru, atau hapus jika palsu.</p>
        <div class="ml-actions-row">
            <form method="POST" id="mlFormSetujui">
                @csrf
                <button type="submit" class="ml-btn ml-btn-approve" id="mlBtnSetujui"><i class="bi bi-check-circle"></i> <span id="mlLabelTerima">Terima Kembali</span></button>
            </form>
            <button type="button" class="ml-btn ml-btn-reject" id="mlBtnTolak"><i class="bi bi-x-circle"></i> Tolak</button>
            <form method="POST" id="mlFormHapus" onsubmit="return confirm('Hapus logbook ini secara permanen?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="ml-btn ml-btn-delete"><i class="bi bi-trash"></i> Hapus</button>
            </form>
        </div>
        <form method="POST" id="mlFormTolak" class="ml-reject-form" hidden>
            @csrf
            <label for="mlCatatanTolak" class="ml-detail-label">Alasan penolakan (dibaca mahasiswa) *</label>
            <textarea id="mlCatatanTolak" name="catatan_admin" minlength="5" maxlength="2000" required placeholder="Contoh: Deskripsi tidak sesuai dengan bukti kegiatan. Mohon isi ulang dengan rincian pekerjaan."></textarea>
            <div class="ml-actions-row">
                <button type="button" class="sa-btn sa-btn-light" id="mlBatalTolak">Batal</button>
                <button type="submit" class="ml-btn ml-btn-reject"><i class="bi bi-x-circle"></i> Tolak Logbook</button>
            </div>
        </form>
    </div>

    <div class="ml-dialog-footer">
        <button type="button" class="sa-btn sa-btn-light" data-close-logbook>Tutup</button>
        <a id="mlModalDetailUrl" class="sa-btn sa-btn-primary" hidden><i class="bi bi-eye"></i> Lihat Semua Logbook</a>
    </div>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const dialog = document.getElementById('mlDetailDialog');
    if (!dialog) return;
    const $ = id => document.getElementById(id);
    let lastTrigger = null;
    const setText = (id, value) => { const el = $(id); if (el) el.textContent = value || '—'; };
    const validUrl = value => { if (!value) return false; try { const u = new URL(value); return ['http:', 'https:'].includes(u.protocol) && !!u.hostname; } catch (e) { return false; } };
    const statusClasses = ['ml-done', 'ml-rejected', 'ml-izin', 'ml-sakit', 'ml-absent', 'ml-empty', 'ml-holiday', 'ml-future', 'ml-outside'];
    const kosong = {
        izin: 'Mahasiswa izin pada tanggal ini.', sakit: 'Mahasiswa sakit pada tanggal ini.',
        tidak_hadir: 'Mahasiswa tidak masuk tanpa izin/sakit dan tidak mengisi logbook.',
        hadir: 'Mahasiswa hadir tetapi belum mengisi logbook.', belum_absen: 'Mahasiswa belum absen hari ini.',
        libur: 'Tanggal ini hari libur.', mendatang: 'Tanggal kegiatan belum berlangsung.',
        luar: 'Tanggal berada di luar pelaksanaan magang.',
    };

    document.querySelectorAll('[data-logbook]').forEach(button => button.addEventListener('click', () => {
        let data;
        try { data = JSON.parse(button.dataset.logbook); } catch (e) { return; }
        lastTrigger = button;
        const p = data.presensi || {};

        setText('mlModalNama', data.nama);
        setText('mlModalInisial', data.inisial);
        setText('mlModalNim', 'NIM: ' + (data.nim || '—'));
        setText('mlModalTim', data.tim);
        setText('mlModalTanggal', data.tanggal);
        setText('mlModalPembimbing', data.pembimbing);

        const foto = $('mlModalFoto');
        foto.hidden = true; foto.removeAttribute('src'); foto.onerror = () => { foto.hidden = true; };
        if (validUrl(data.foto)) { foto.src = data.foto; foto.hidden = false; }

        const entries = data.entries || [];
        const tabs = $('mlEntriTabs');
        tabs.innerHTML = '';
        tabs.hidden = entries.length < 2;
        entries.forEach((e, i) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'ml-entry-tab' + (e.status === 'ditolak' ? ' ditolak' : '');
            b.innerHTML = '<i></i>';
            b.append('Kegiatan ' + (i + 1));
            b.title = e.kegiatan;
            b.addEventListener('click', () => tampilkan(i));
            tabs.append(b);
        });

        const tampilkan = idx => {
            const entry = entries[idx] || null;
            tabs.querySelectorAll('.ml-entry-tab').forEach((b, i) => b.classList.toggle('aktif', i === idx));
            const status = $('mlModalStatus');
            status.className = 'ml-detail-status';
            const kelasUtama = (data.class || '').split(' ')[0];
            status.classList.add(entry ? (entry.status === 'ditolak' ? 'ml-rejected' : 'ml-done') : (statusClasses.includes(kelasUtama) ? kelasUtama : 'ml-empty'));
            status.textContent = entry ? (entry.status === 'ditolak' ? 'Ditolak' : 'Disetujui') : 'Tidak ada logbook';
            $('mlModalRentang').textContent = entry ? [
                entry.jumlah_hari > 1 ? 'Kegiatan ' + entry.rentang + ' (' + entry.jumlah_hari + ' hari)' : '',
                entry.lanjutan ? 'Lanjutan kegiatan sebelumnya' : '',
                entry.berlanjut ? 'Belum selesai (berlanjut)' : '',
            ].filter(Boolean).join(' · ') : '';

            const pres = $('mlModalPresensi');
            pres.className = 'ml-detail-value ' + (p.kode || '');
            pres.textContent = p.label || '—';
            $('mlModalPresensiSub').textContent = p.kode === 'hadir'
                ? [p.jam_masuk && 'Masuk ' + p.jam_masuk, p.jam_pulang && 'Pulang ' + p.jam_pulang].filter(Boolean).join(' · ')
                : (p.keterangan || '');

            setText('mlModalKegiatan', entry ? entry.kegiatan : (kosong[p.kode] || 'Belum ada logbook pada tanggal ini.'));
            dialog.querySelectorAll('[data-entry-only]').forEach(el => el.hidden = !entry);
            if (entry) {
                setText('mlModalCapaian', entry.capaian);
                setText('mlModalCatatan', entry.catatan_admin || 'Tidak ada catatan Admin.');
                const bukti = $('mlModalBukti'), ok = validUrl(entry.link_bukti);
                bukti.hidden = !ok; $('mlModalBuktiKosong').hidden = ok;
                if (ok) { bukti.href = entry.link_bukti; bukti.textContent = '↗ ' + entry.link_bukti; } else bukti.removeAttribute('href');
            }

            const actions = $('mlActions');
            actions.hidden = !entry;
            $('mlFormTolak').hidden = true;
            $('mlCatatanTolak').value = '';
            if (entry) {
                $('mlFormSetujui').action = entry.url_setujui;
                $('mlFormTolak').action = entry.url_tolak;
                $('mlFormHapus').action = entry.url_hapus;
                const ditolak = entry.status === 'ditolak';
                // Satu tindakan sesuai status: diterima -> Tolak, ditolak -> Terima Kembali.
                $('mlFormSetujui').hidden = !ditolak;
                $('mlBtnTolak').hidden = ditolak;
            }

        };
        const pertama = entries.findIndex(e => e.status !== 'ditolak');
        tampilkan(pertama >= 0 ? pertama : 0);

        const detailUrl = $('mlModalDetailUrl');
        detailUrl.hidden = false;
        detailUrl.href = data.detail_url;

        dialog.showModal();
        document.body.style.overflow = 'hidden';
    }));

    $('mlBtnTolak').addEventListener('click', () => { $('mlFormTolak').hidden = false; $('mlCatatanTolak').focus(); });
    $('mlBatalTolak').addEventListener('click', () => { $('mlFormTolak').hidden = true; });
    document.querySelectorAll('[data-close-logbook]').forEach(b => b.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const r = dialog.getBoundingClientRect();
        if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) dialog.close();
    });
    dialog.addEventListener('close', () => { document.body.style.overflow = ''; lastTrigger?.focus(); });
});
</script>

@endsection
