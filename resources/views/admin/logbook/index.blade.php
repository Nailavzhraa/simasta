@extends('layouts.admin')

@section('title', 'Monitoring Logbook - SIMASTA')
@section('page-title', 'Monitoring Logbook')
@section('user-role', 'Admin')
@section('user-avatar', 'A')

@section('content')

@php
    $statistik = $statistik ?? [];
    $kalenderLogbooks = $kalenderLogbooks ?? [];
    $tanggalKalender = $tanggalKalender ?? [];
    $jumlahLogbook = $jumlahLogbook ?? collect();

    $periodeTampil = $daftarBulan[$bulan] . ' ' . $tahun;

    $statusPelaksanaan = [
        'belum_mulai' => 'Belum Mulai',
        'berlangsung' => 'Berlangsung',
        'selesai' => 'Selesai',
    ];

    $cards = [
        [
            'label' => 'Mahasiswa Diterima',
            'value' => $statistik['mahasiswa'] ?? 0,
            'icon' => 'bi-people',
            'color' => 'blue',
            'description' => 'Seluruh mahasiswa magang',
        ],
        [
            'label' => 'Total Logbook',
            'value' => $statistik['total'] ?? 0,
            'icon' => 'bi-journals',
            'color' => 'blue',
            'description' => $periodeTampil,
        ],
        [
            'label' => 'Sudah Ditinjau',
            'value' => $statistik['ditinjau'] ?? 0,
            'icon' => 'bi-check-circle',
            'color' => 'green',
            'description' => $periodeTampil,
        ],
        [
            'label' => 'Menunggu Tinjauan',
            'value' => $statistik['menunggu'] ?? 0,
            'icon' => 'bi-clock-history',
            'color' => 'orange',
            'description' => $periodeTampil,
        ],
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
        background: #dcfce7;
        color: #059669;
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
        width: min(610px, calc(100vw - 30px));
        max-height: 90vh;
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
</style>

<div class="sa-page ml-page">

    {{-- HERO --}}

    <header class="sa-hero"
        style="display:flex;align-items:center;justify-content:space-between;gap:15px">

        <div class="ml-hero-content">
            <h1>Monitoring Logbook</h1>

            <p>
                Pantau aktivitas dan perkembangan kegiatan harian
                mahasiswa magang BPS Kota Batu.
            </p>
        </div>

        <div class="ml-hero-icon">
            <i class="bi bi-journal-check"></i>
        </div>

    </header>

    {{-- NOTIFIKASI --}}

    @if(session('success'))
        <div class="sa-alert sa-alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="sa-alert sa-alert-error">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="sa-alert sa-alert-error">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- STATISTIK --}}

    <section class="sa-stats">

        @foreach($cards as $card)

            <article class="sa-stat">

                <div class="sa-stat-icon sa-icon-{{ $card['color'] }}">
                    <i class="bi {{ $card['icon'] }}"></i>
                </div>

                <div class="sa-stat-content">

                    <div class="sa-stat-label">
                        {{ $card['label'] }}
                    </div>

                    <div class="sa-stat-value">
                        {{ number_format($card['value'], 0, ',', '.') }}
                    </div>

                    <div class="sa-stat-description">
                        {{ $card['description'] }}
                    </div>

                </div>

            </article>

        @endforeach

    </section>

    {{-- PANEL MONITORING --}}

    <section class="sa-panel ml-panel">

        <div>

            <h2>Monitoring Kegiatan Mahasiswa</h2>

            <p class="ml-description">
                Pilih tanggal untuk melihat detail aktivitas
                dan capaian kegiatan mahasiswa.
            </p>

        </div>

        {{-- TAB MONITORING --}}

        <div class="ml-tabs">

            <span class="ml-tab active">
                <i class="bi bi-journal-text"></i>
                Logbook
            </span>

            <button
                type="button"
                class="ml-tab"
                title="Integrasi Presensi belum tersedia"
                disabled>

                <i class="bi bi-fingerprint"></i>
                Presensi
                <i class="bi bi-lock"></i>

            </button>

        </div>

        {{-- FILTER --}}

        <form
            action="{{ route('admin.logbook.index') }}"
            method="GET"
            class="ml-filter">

            <div class="ml-filter-item ml-filter-search">

                <label for="mlSearch">
                    Cari Mahasiswa
                </label>

                <input
                    id="mlSearch"
                    class="sa-input"
                    type="search"
                    name="q"
                    placeholder="Nama, NIM, kampus..."
                    value="{{ request('q') }}">

            </div>

            <div class="ml-filter-item">

                <label for="mlBulan">Bulan</label>

                <select
                    id="mlBulan"
                    name="bulan"
                    class="sa-select">

                    @foreach($daftarBulan as $nomor => $namaBulan)

                        <option
                            value="{{ $nomor }}"
                            @selected((int) $bulan === (int) $nomor)>

                            {{ $namaBulan }}

                        </option>

                    @endforeach

                </select>

            </div>

            <div class="ml-filter-item">

                <label for="mlTahun">Tahun</label>

                <input
                    id="mlTahun"
                    name="tahun"
                    type="number"
                    class="sa-input"
                    min="2000"
                    max="2100"
                    value="{{ $tahun }}"
                    required>

            </div>

            <div class="ml-filter-item">

                <label for="mlTimKerja">Tim Kerja</label>

                <select
                    id="mlTimKerja"
                    name="tim_kerja_id"
                    class="sa-select">

                    <option value="">
                        Semua Tim Kerja
                    </option>

                    @foreach($timKerjas as $tim)

                        <option
                            value="{{ $tim->id }}"
                            @selected(
                                (string) request('tim_kerja_id')
                                === (string) $tim->id
                            )>

                            {{ $tim->nama }}

                        </option>

                    @endforeach

                </select>

            </div>

            <div class="ml-filter-item">

                <label for="mlPelaksanaan">
                    Status Magang
                </label>

                <select
                    id="mlPelaksanaan"
                    name="pelaksanaan"
                    class="sa-select">

                    <option value="">Semua Status</option>

                    @foreach($statusPelaksanaan as $key => $label)

                        <option
                            value="{{ $key }}"
                            @selected(request('pelaksanaan') === $key)>

                            {{ $label }}

                        </option>

                    @endforeach

                </select>

            </div>

            <div class="ml-filter-item">

                <label for="mlPengisian">
                    Pengisian Logbook
                </label>

                <select
                    id="mlPengisian"
                    name="pengisian"
                    class="sa-select">

                    <option value="">Semua Pengisian</option>

                    <option
                        value="sudah"
                        @selected(request('pengisian') === 'sudah')>

                        Sudah Mengisi

                    </option>

                    <option
                        value="belum"
                        @selected(request('pengisian') === 'belum')>

                        Belum Mengisi

                    </option>

                </select>

            </div>

            <div class="ml-filter-actions">

                <button
                    type="submit"
                    class="sa-btn sa-btn-primary">

                    <i class="bi bi-search"></i>
                    Filter

                </button>

                <a
                    href="{{ route('admin.logbook.index') }}"
                    class="sa-btn sa-btn-light">

                    <i class="bi bi-arrow-clockwise"></i>
                    Reset

                </a>

            </div>

        </form>

        {{-- NAVIGASI KALENDER --}}

        @php
            $prevMonth = $awalBulan->copy()->subMonthNoOverflow();
            $nextMonth = $awalBulan->copy()->addMonthNoOverflow();

            $queryPrev = array_merge(
                request()->except('page'),
                [
                    'bulan' => $prevMonth->month,
                    'tahun' => $prevMonth->year,
                ]
            );

            $queryNext = array_merge(
                request()->except('page'),
                [
                    'bulan' => $nextMonth->month,
                    'tahun' => $nextMonth->year,
                ]
            );
        @endphp

        <div class="ml-calendar-toolbar">

            <div class="ml-period">

                @if($prevMonth->year >= 2000)
                    <a
                        href="{{ route('admin.logbook.index', $queryPrev) }}"
                        class="ml-nav"
                        aria-label="Bulan sebelumnya">

                        <i class="bi bi-chevron-left"></i>

                    </a>
                @endif

                <span class="ml-period-name">
                    {{ $periodeTampil }}
                </span>

                @if($nextMonth->year <= 2100)
                    <a
                        href="{{ route('admin.logbook.index', $queryNext) }}"
                        class="ml-nav"
                        aria-label="Bulan berikutnya">

                        <i class="bi bi-chevron-right"></i>

                    </a>
                @endif

            </div>

            <div class="ml-calendar-note">

                <i class="bi bi-arrows-angle-expand"></i>
                Geser tabel untuk melihat seluruh tanggal.

            </div>

        </div>

        {{-- LEGENDA --}}

        <div class="ml-legend">

            <span class="ml-legend-item">
                <span class="ml-legend-color ml-done"></span>
                Sudah Ditinjau
            </span>

            <span class="ml-legend-item">
                <span class="ml-legend-color ml-wait"></span>
                Menunggu Tinjauan
            </span>

            <span class="ml-legend-item">
                <span class="ml-legend-color ml-empty"></span>
                Belum Mengisi
            </span>

            <span class="ml-legend-item">
                <span class="ml-legend-color ml-holiday"></span>
                Sabtu / Minggu
            </span>

            <span class="ml-legend-item">
                <span class="ml-legend-color ml-future"></span>
                Tanggal Mendatang
            </span>

            <span class="ml-legend-item">
                <span class="ml-legend-color ml-outside"></span>
                Di Luar Pelaksanaan
            </span>

        </div>

        {{-- MATRIKS KALENDER --}}

        @if($daftar->count() > 0)

            <div class="ml-calendar-scroll">

                <table class="ml-calendar">

                    <thead>

                        <tr>

                            <th class="ml-sticky">
                                Mahasiswa
                            </th>

                            @foreach($tanggalKalender as $tgl)

                                <th class="ml-date-head
                                    {{ $tgl['libur'] ? 'weekend' : '' }}
                                    {{ $tgl['hari_ini'] ? 'today' : '' }}">

                                    <span class="ml-date-number">
                                        {{ str_pad($tgl['angka'], 2, '0', STR_PAD_LEFT) }}
                                    </span>

                                    <span class="ml-day-name">
                                        {{ $tgl['hari'] }}
                                    </span>

                                </th>

                            @endforeach

                            <th class="ml-total-head">
                                Total
                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        @foreach($daftar as $pengajuan)

                            @php
                                $mhs = $pengajuan->user?->mahasiswa;

                                $nama = $mhs?->nama
                                    ?: ($pengajuan->user?->name ?? 'Mahasiswa');

                                $timNama = $pengajuan->timKerja?->nama
                                    ?: 'Tim Kerja belum ditentukan';

                                $pembimbingNama = $pengajuan->pembimbingRef?->nama
                                    ?: 'Belum ditentukan';

                                $inisial = mb_strtoupper(
                                    mb_substr(trim($nama), 0, 1)
                                );

                                $foto = null;

                                $fotoPath = trim((string) ($mhs?->foto ?? ''));

                                if ($fotoPath !== '') {

                                    $fotoPath = ltrim($fotoPath, '/');

                                    if (
                                        !str_contains($fotoPath, '..')
                                        && !str_contains($fotoPath, ':')
                                        && !str_contains($fotoPath, '\\')
                                    ) {
                                        $foto = str_starts_with($fotoPath, 'storage/')
                                            ? asset($fotoPath)
                                            : asset('storage/' . $fotoPath);
                                    }

                                }

                                $mulai = $pengajuan->tanggal_mulai_aktual;

                                $selesai = $pengajuan->tanggal_selesai_aktual
                                    ?: $pengajuan->periode_selesai;

                                $batasAwal = $mulai
                                    ? \Carbon\Carbon::parse($mulai)->toDateString()
                                    : null;

                                $batasAkhir = $selesai
                                    ? \Carbon\Carbon::parse($selesai)->toDateString()
                                    : null;

                                $jumlah = $jumlahLogbook->get($pengajuan->id);

                                $totalKegiatan = (int) ($jumlah?->total ?? 0);

                                $detailUrl = route(
                                    'admin.logbook.show',
                                    [
                                        'user' => $pengajuan->user_id,
                                        'pengajuan_id' => $pengajuan->id,
                                        'bulan' => $bulan,
                                        'tahun' => $tahun,
                                    ]
                                );
                            @endphp

                            <tr>

                                {{-- IDENTITAS MAHASISWA --}}

                                <td class="ml-sticky">

                                    <div class="ml-student">

                                        <div class="ml-avatar">

                                            <span>
                                                {{ $inisial ?: 'M' }}
                                            </span>

                                            @if($foto)

                                                <img
                                                    src="{{ $foto }}"
                                                    alt="Foto profil"
                                                    loading="lazy"
                                                    onerror="this.remove()">

                                            @endif

                                        </div>

                                        <div class="ml-student-info">

                                            <div class="ml-name">
                                                {{ $nama }}
                                            </div>

                                            <div class="ml-sub">
                                                NIM: {{ $mhs?->nim ?: '—' }}
                                            </div>

                                            <div class="ml-sub">
                                                {{ $timNama }}
                                            </div>

                                            <a
                                                href="{{ $detailUrl }}"
                                                class="ml-student-detail">

                                                Lihat Detail
                                                <i class="bi bi-chevron-right"></i>

                                            </a>

                                        </div>

                                    </div>

                                </td>

                                {{-- KOLOM TANGGAL --}}

                                @foreach($tanggalKalender as $tgl)

                                    @php
                                        $tanggal = $tgl['tanggal'];

                                        $entry = $kalenderLogbooks[
                                            $pengajuan->id
                                        ][$tanggal] ?? null;

                                        $diPeriode = $batasAwal
                                            && $tanggal >= $batasAwal
                                            && (!$batasAkhir || $tanggal <= $batasAkhir);

                                        $cellClass = 'ml-empty';
                                        $cellLabel = 'Belum Mengisi';
                                        $cellIcon = 'bi-dash-lg';

                                        if ($entry) {

                                            if ($entry['status'] === 'ditinjau') {

                                                $cellClass = 'ml-done';
                                                $cellLabel = 'Sudah Ditinjau';
                                                $cellIcon = 'bi-check-lg';

                                            } else {

                                                $cellClass = 'ml-wait';
                                                $cellLabel = 'Menunggu Tinjauan';
                                                $cellIcon = 'bi-clock';

                                            }

                                        } elseif ($tgl['libur']) {

                                            $cellClass = 'ml-holiday';
                                            $cellLabel = 'Sabtu / Minggu';
                                            $cellIcon = 'bi-dash';

                                        } elseif ($tgl['mendatang']) {

                                            $cellClass = 'ml-future';
                                            $cellLabel = 'Tanggal Mendatang';
                                            $cellIcon = 'bi-dash';

                                        } elseif (!$diPeriode) {

                                            $cellClass = 'ml-outside';
                                            $cellLabel = 'Di Luar Pelaksanaan';
                                            $cellIcon = 'bi-dash';

                                        }

                                        $modalData = [

                                            'nama' => $nama,

                                            'inisial' => $inisial ?: 'M',

                                            'foto' => $foto,

                                            'nim' => $mhs?->nim ?: '—',

                                            'tim' => $timNama,

                                            'pembimbing' => $pembimbingNama,

                                            'tanggal' => \Carbon\Carbon::parse($tanggal)
                                                ->locale('id')
                                                ->translatedFormat('l, d F Y'),

                                            'status' => $cellLabel,

                                            'class' => $cellClass,

                                            'entry' => $entry,

                                            'detail_url' => route(
                                                'admin.logbook.show',
                                                [
                                                    'user' => $pengajuan->user_id,
                                                    'pengajuan_id' => $pengajuan->id,
                                                    'tanggal' => $tanggal,
                                                    'bulan' => $bulan,
                                                    'tahun' => $tahun,
                                                ]
                                            ),

                                        ];
                                    @endphp

                                    <td class="ml-date-cell">

                                        <button
                                            type="button"
                                            class="ml-cell {{ $cellClass }}"
                                            data-logbook="{{ json_encode($modalData, JSON_INVALID_UTF8_SUBSTITUTE) }}"
                                            title="{{ $nama }} - {{ $tanggal }} - {{ $cellLabel }}"
                                            aria-label="{{ $nama }} - {{ $tanggal }} - {{ $cellLabel }}">

                                            <i class="bi {{ $cellIcon }}"></i>

                                        </button>

                                    </td>

                                @endforeach

                                {{-- TOTAL LOGBOOK --}}

                                <td class="ml-total-cell">
                                    {{ $totalKegiatan }}
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @else

            <div class="ml-no-data">

                <i class="bi bi-inbox"></i>

                Tidak ada mahasiswa yang sesuai
                dengan filter yang dipilih.

            </div>

        @endif

        {{-- FOOTER --}}

        <div class="ml-footer">

            <span>
                Menampilkan {{ $daftar->count() }}
                dari {{ $daftar->total() }} mahasiswa.
            </span>

            @if($daftar->hasPages())

                <div>
                    {{ $daftar->links() }}
                </div>

            @endif

        </div>

    </section>

</div>

{{-- MODAL DETAIL LOGBOOK --}}

<dialog id="mlDetailDialog" class="ml-dialog">

    <div class="ml-dialog-header">

        <div>

            <h2>Detail Logbook</h2>

            <p id="mlModalTanggal">—</p>

        </div>

        <button
            type="button"
            class="ml-close"
            data-close-logbook
            aria-label="Tutup">

            <i class="bi bi-x-lg"></i>

        </button>

    </div>

    <div class="ml-dialog-body">

        {{-- PROFIL MAHASISWA --}}

        <div class="ml-detail-profile">

            <div class="ml-avatar">

                <span id="mlModalInisial">M</span>

                <img
                    id="mlModalFoto"
                    alt="Foto mahasiswa"
                    hidden>

            </div>

            <div>

                <div
                    class="ml-detail-name"
                    id="mlModalNama">

                    Mahasiswa

                </div>

                <div
                    class="ml-detail-sub"
                    id="mlModalNim">

                    —

                </div>

                <div
                    class="ml-detail-sub"
                    id="mlModalTim">

                    —

                </div>

            </div>

        </div>

        {{-- INFORMASI STATUS --}}

        <div class="ml-detail-grid">

            <div class="ml-detail-box">

                <span class="ml-detail-label">
                    Status Logbook
                </span>

                <span
                    id="mlModalStatus"
                    class="ml-detail-status ml-empty">

                    —

                </span>

            </div>

            <div class="ml-detail-box">

                <span class="ml-detail-label">
                    Status Presensi
                </span>

                <span class="ml-detail-value"
                    style="color:#94a3b8">

                    Belum Terintegrasi

                </span>

            </div>

        </div>

        {{-- PEMBIMBING --}}

        <div class="ml-detail-field">

            <h3>Pembimbing Lapangan</h3>

            <div
                class="ml-detail-text"
                id="mlModalPembimbing">

                —

            </div>

        </div>

        {{-- KEGIATAN --}}

        <div class="ml-detail-field">

            <h3>Deskripsi Aktivitas</h3>

            <div
                class="ml-detail-text"
                id="mlModalKegiatan">

                —

            </div>

        </div>

        {{-- CAPAIAN --}}

        <div class="ml-detail-field">

            <h3>Capaian Kegiatan</h3>

            <div
                class="ml-detail-text"
                id="mlModalCapaian">

                —

            </div>

        </div>

        {{-- LINK BUKTI --}}

        <div class="ml-detail-field">

            <h3>Bukti Kegiatan</h3>

            <a
                id="mlModalBukti"
                class="ml-detail-link"
                target="_blank"
                rel="noopener noreferrer"
                hidden>

                <i class="bi bi-box-arrow-up-right"></i>
                Buka Bukti Kegiatan

            </a>

            <div
                id="mlModalBuktiKosong"
                class="ml-detail-text">

                Tidak ada link bukti kegiatan.

            </div>

        </div>

        {{-- CATATAN ADMIN --}}

        <div class="ml-detail-field">

            <h3>Catatan Admin</h3>

            <div
                class="ml-detail-text"
                id="mlModalCatatan">

                —

            </div>

        </div>

    </div>

    <div class="ml-dialog-footer">

        <button
            type="button"
            class="sa-btn sa-btn-light"
            data-close-logbook>

            Tutup

        </button>

        <a
            id="mlModalDetailUrl"
            class="sa-btn sa-btn-primary"
            hidden>

            <i class="bi bi-eye"></i>
            Lihat Detail

        </a>

    </div>

</dialog>

{{-- JAVASCRIPT --}}

<script>
    document.addEventListener('DOMContentLoaded', function () {

        const dialog = document.getElementById('mlDetailDialog');

        if (!dialog) {
            return;
        }

        let lastTrigger = null;

        const setText = function (id, value) {

            const element = document.getElementById(id);

            if (element) {
                element.textContent = value || '—';
            }

        };

        const validUrl = function (value) {

            if (!value) {
                return false;
            }

            try {

                const url = new URL(value);

                return (
                    url.protocol === 'https:'
                    || url.protocol === 'http:'
                ) && Boolean(url.hostname);

            } catch (error) {

                return false;

            }

        };

        document.querySelectorAll('[data-logbook]')
            .forEach(function (button) {

                button.addEventListener('click', function () {

                    let data;

                    try {

                        data = JSON.parse(
                            button.dataset.logbook
                        );

                    } catch (error) {

                        return;

                    }

                    lastTrigger = button;

                    const entry = data.entry || null;

                    setText('mlModalNama', data.nama);

                    setText('mlModalInisial', data.inisial);

                    setText(
                        'mlModalNim',
                        'NIM: ' + (data.nim || '—')
                    );

                    setText('mlModalTim', data.tim);

                    setText('mlModalTanggal', data.tanggal);

                    setText(
                        'mlModalPembimbing',
                        data.pembimbing
                    );

                    // FOTO PROFIL

                    const foto = document.getElementById(
                        'mlModalFoto'
                    );

                    foto.hidden = true;

                    foto.removeAttribute('src');

                    foto.onerror = function () {
                        foto.hidden = true;
                    };

                    if (validUrl(data.foto)) {

                        foto.src = data.foto;

                        foto.hidden = false;

                    }

                    // STATUS LOGBOOK

                    const status = document.getElementById(
                        'mlModalStatus'
                    );

                    const validClasses = [

                        'ml-done',
                        'ml-wait',
                        'ml-empty',
                        'ml-holiday',
                        'ml-future',
                        'ml-outside',

                    ];

                    status.className = 'ml-detail-status';

                    status.classList.add(
                        validClasses.includes(data.class)
                            ? data.class
                            : 'ml-empty'
                    );

                    status.textContent = data.status;

                    // DESKRIPSI DAN CAPAIAN

                    let kegiatanKosong =
                        'Belum ada logbook pada tanggal ini.';

                    if (data.class === 'ml-holiday') {

                        kegiatanKosong =
                            'Tanggal ini merupakan Sabtu atau Minggu.';

                    } else if (data.class === 'ml-future') {

                        kegiatanKosong =
                            'Tanggal kegiatan belum berlangsung.';

                    } else if (data.class === 'ml-outside') {

                        kegiatanKosong =
                            'Tanggal berada di luar pelaksanaan magang.';

                    }

                    setText(

                        'mlModalKegiatan',

                        entry
                            ? entry.kegiatan
                            : kegiatanKosong

                    );

                    setText(

                        'mlModalCapaian',

                        entry
                            ? entry.capaian
                            : 'Belum ada capaian kegiatan.'

                    );

                    setText(

                        'mlModalCatatan',

                        entry
                            ? (
                                entry.catatan_admin
                                || 'Tidak ada catatan Admin.'
                            )
                            : 'Tidak ada catatan Admin.'

                    );

                    // LINK BUKTI

                    const bukti = document.getElementById(
                        'mlModalBukti'
                    );

                    const buktiKosong = document.getElementById(
                        'mlModalBuktiKosong'
                    );

                    bukti.hidden = true;

                    bukti.removeAttribute('href');

                    buktiKosong.hidden = false;

                    if (entry && validUrl(entry.link_bukti)) {

                        bukti.href = entry.link_bukti;

                        bukti.hidden = false;

                        buktiKosong.hidden = true;

                    }

                    // LINK DETAIL

                    const detailUrl = document.getElementById(
                        'mlModalDetailUrl'
                    );

                    detailUrl.hidden = !entry;

                    if (entry) {

                        detailUrl.href = data.detail_url;

                    } else {

                        detailUrl.removeAttribute('href');

                    }

                    dialog.showModal();

                    document.body.style.overflow = 'hidden';

                });

            });

        document.querySelectorAll('[data-close-logbook]')
            .forEach(function (button) {

                button.addEventListener('click', function () {

                    dialog.close();

                });

            });

        dialog.addEventListener('click', function (event) {

            if (event.target !== dialog) {
                return;
            }

            const rect = dialog.getBoundingClientRect();

            const outside =

                event.clientX < rect.left

                || event.clientX > rect.right

                || event.clientY < rect.top

                || event.clientY > rect.bottom;

            if (outside) {

                dialog.close();

            }

        });

        dialog.addEventListener('close', function () {

            document.body.style.overflow = '';

            if (lastTrigger) {

                lastTrigger.focus();

            }

        });

    });
</script>

@endsection