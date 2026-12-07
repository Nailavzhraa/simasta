
@extends('layouts.admin')

@section('title', 'Penempatan Magang - SIMASTA')
@section('page-title', 'Penempatan Magang')

@section('content')

@php

    $cards = [
        ['Pengajuan Diterima', 'total', 'people', 'blue'],
        ['Belum Mulai', 'belum_mulai', 'calendar-event', 'orange'],
        ['Aktif Magang', 'berlangsung', 'briefcase', 'purple'],
        ['Selesai Magang', 'selesai', 'check-circle', 'green'],
    ];

    $statusLabels = [
        'belum_mulai' => 'Belum Mulai',
        'berlangsung' => 'Aktif Magang',
        'selesai' => 'Selesai Magang',
    ];

    $tanggal = fn ($date) => $date
        ? \Illuminate\Support\Carbon::parse($date)
            ->locale('id')
            ->translatedFormat('d M Y')
        : '—';

    $inisial = fn ($nama) => collect(
        preg_split('/\s+/', trim($nama ?: 'M'))
    )
        ->filter()
        ->take(2)
        ->map(fn ($kata) =>
            mb_strtoupper(mb_substr($kata, 0, 1))
        )
        ->implode('');

    $hariIni = now()->toDateString();

@endphp

<style>

    /* =========================================
       PENEMPATAN MAGANG
    ========================================= */

    .pn-stat-link {
        color: inherit;
        text-decoration: none;
        cursor: pointer;
    }

    .pn-stat-link.is-selected {
        border-color: #93c5fd;
    }

    .pn-stat-link:hover {
        border-color: #93c5fd;
    }

    .pn-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 18px;
    }

    .pn-tab-active,
    .pn-tab-active:hover {
        color: #fff;
        background: #2563eb;
        border-color: #2563eb;
    }

    .pn-summary {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        color: #64748b;
        font-size: 12px;
        margin-bottom: 18px;
    }

    .pn-summary strong {
        color: #163f71;
    }

    .pn-filters {
        margin-bottom: 20px;
    }

    .pn-search {
        flex: 1;
        min-width: 210px;
    }

    .pn-filters .sa-select {
        min-width: 145px;
        max-width: 250px;
        width: auto;
    }

    .pn-count {
        background: #eff6ff;
        color: #2563eb;
        border-radius: 20px;
        padding: 7px 12px;
        font-size: 11px;
        font-weight: 700;
    }

    .pn-table {
        min-width: 1000px;
    }

    .pn-table .sa-student {
        min-width: 190px;
    }

    .pn-team-name {
        color: #163f71;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.7;
    }

    .pn-sub {
        color: #64748b;
        font-size: 11px;
        line-height: 1.6;
        margin-top: 5px;
    }

    .pn-period {
        white-space: nowrap;
        font-size: 12px;
        line-height: 1.7;
    }

    /* =========================================
       STATUS
    ========================================= */

    .pn-status {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 6px 9px;
        border-radius: 7px;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    .pn-status-green {
        color: #047857;
        background: #ecfdf5;
    }

    .pn-status-orange {
        color: #b45309;
        background: #fff7ed;
    }

    .pn-status-blue {
        color: #2563eb;
        background: #eff6ff;
    }

    .pn-status-gray {
        color: #64748b;
        background: #f1f5f9;
    }

    /* =========================================
       AKSI TABEL
    ========================================= */

    .pn-actions {
        display: flex;
        align-items: center;
        gap: 7px;
        flex-wrap: wrap;
        min-width: 125px;
    }

    .pn-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;

        width: 36px;
        height: 36px;

        border: 1px solid transparent;
        border-radius: 8px;

        font-size: 14px;
        cursor: pointer;
        text-decoration: none;
        padding: 0;
    }

    .pn-action-view {
        color: #2563eb;
        background: #eff6ff;
        border-color: #dbeafe;
    }

    .pn-action-edit {
        color: #475569;
        background: #f8fafc;
        border-color: #e2e8f0;
    }

    .pn-action-start {
        color: #059669;
        background: #ecfdf5;
        border-color: #a7f3d0;
    }

    .pn-action-finish {
        color: #047857;
        background: #ecfdf5;
        border-color: #a7f3d0;
    }

    .pn-action:hover:not(:disabled) {
        filter: brightness(.95);
    }

    .pn-action:disabled {
        opacity: .45;
        cursor: not-allowed;
    }

    /* =========================================
       PAGINATION
    ========================================= */

    .pn-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 16px;
        padding-top: 18px;
        border-top: 1px solid #e2e8f0;
        color: #64748b;
        font-size: 12px;
    }

    .pn-pagination {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
    }

    .pn-page-number {
        display: grid;
        place-items: center;
        min-width: 34px;
        min-height: 34px;
        padding: 6px 10px;
        background: #fff;
        color: #475569;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        font-size: 12px;
        text-decoration: none;
    }

    .pn-page-number.active {
        color: #fff;
        background: #2563eb;
        border-color: #2563eb;
    }

    /* =========================================
       MODAL
    ========================================= */

    .pn-dialog {
        width: calc(100% - 32px);
        max-width: 620px;
        max-height: calc(100vh - 32px);

        margin: auto;
        padding: 0;

        border: 0;
        border-radius: 16px;

        background: #fff;
        color: #334155;

        overflow-y: auto;

        box-shadow: 0 22px 65px rgba(15,23,42,.25);
    }

    .pn-dialog-wide {
        max-width: 820px;
    }

    .pn-dialog::backdrop {
        background: rgba(15,23,42,.55);
    }

    body.pn-dialog-open {
        overflow: hidden;
    }

    .pn-dialog-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 15px;
        padding: 22px 24px;
        border-bottom: 1px solid #e2e8f0;
    }

    .pn-dialog-head h2 {
        color: #163f71;
        font-size: 19px;
        margin: 0 0 6px;
    }

    .pn-dialog-head p {
        color: #64748b;
        font-size: 12px;
        line-height: 1.6;
        margin: 0;
    }

    .pn-close {
        width: 34px;
        height: 34px;
        flex-shrink: 0;
        border: 0;
        border-radius: 8px;
        background: #f1f5f9;
        color: #64748b;
        font-size: 19px;
        cursor: pointer;
    }

    .pn-dialog-body {
        display: grid;
        gap: 20px;
        padding: 24px;
    }

    .pn-dialog-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 9px;
        padding: 18px 24px;
        border-top: 1px solid #e2e8f0;
    }

    /* =========================================
       DETAIL
    ========================================= */

    .pn-profile {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
    }

    .pn-profile .sa-avatar {
        width: 52px;
        height: 52px;
        font-size: 17px;
    }

    .pn-profile-info {
        flex: 1;
        min-width: 0;
    }

    .pn-profile-name {
        color: #163f71;
        font-size: 16px;
        font-weight: 700;
        margin-bottom: 5px;
    }

    .pn-detail-title {
        color: #163f71;
        font-size: 14px;
        font-weight: 700;
        margin-bottom: 12px;
    }

    .pn-info-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .pn-info-box {
        min-width: 0;
        padding: 14px;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        background: #f8fafc;
    }

    .pn-info-box small {
        display: block;
        color: #64748b;
        font-size: 11px;
        margin-bottom: 7px;
    }

    .pn-info-box strong {
        display: block;
        color: #334155;
        font-size: 13px;
        line-height: 1.7;
        overflow-wrap: anywhere;
    }

    .pn-jobdesk-box {
        padding: 15px;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        background: #f8fafc;
        color: #334155;
        font-size: 13px;
        line-height: 1.8;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    /* =========================================
       FORM MODAL
    ========================================= */

    .pn-field .sa-input,
    .pn-field .sa-select,
    .pn-field .sa-textarea {
        width: 100%;
    }

    .pn-field .sa-textarea {
        min-height: 130px;
        resize: vertical;
        line-height: 1.7;
    }

    .pn-field-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 8px;
    }

    .pn-field-head .sa-label {
        margin: 0;
    }

    .pn-hint {
        color: #64748b;
        font-size: 11px;
        line-height: 1.7;
        margin-top: 7px;
    }

    .pn-error {
        color: #dc2626;
        font-size: 11px;
        margin-top: 7px;
    }

    .pn-warning {
        padding: 13px 15px;
        color: #92400e;
        background: #fffbeb;
        border: 1px solid #fde68a;
        border-radius: 9px;
        font-size: 12px;
        line-height: 1.7;
    }

    .pn-warning a {
        color: inherit;
        font-weight: 700;
    }

    /* =========================================
       RESPONSIVE
    ========================================= */

    @media(max-width:650px) {

        .pn-search,
        .pn-filters .sa-select {
            width: 100%;
            min-width: 0;
            max-width: none;
            flex: none;
        }

        .pn-info-grid {
            grid-template-columns: 1fr;
        }

        .pn-dialog-head,
        .pn-dialog-body {
            padding: 18px;
        }

        .pn-dialog-footer {
            padding: 15px 18px;
        }

        .pn-footer {
            justify-content: center;
        }
    }

</style>

<div class="sa-page">

    {{-- HEADER --}}

    <header class="sa-hero">

        <div>

            <h1>Penempatan Magang</h1>

            <p>
                Kelola penempatan, pembimbing, dan pelaksanaan
                magang mahasiswa BPS Kota Batu.
            </p>

        </div>

    </header>

    {{-- NOTIFIKASI --}}

    @if(session('success'))

        <div class="sa-alert sa-alert-success" role="status">

            <i class="bi bi-check-circle"></i>

            {{ session('success') }}

        </div>

    @endif

    @if(session('error'))

        <div class="sa-alert sa-alert-error" role="alert">

            {{ session('error') }}

        </div>

    @endif

    @if($errors->any())

        <div class="sa-alert sa-alert-error" role="alert">

            <strong>Periksa kembali data:</strong>

            <ul style="margin:8px 0 0;padding-left:20px">

                @foreach($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif

    {{-- STATISTIK --}}

    <div class="sa-stats">

        @foreach($cards as [$label, $key, $icon, $color])

            <a href="{{ route('admin.penempatan.index', [
                'q' => request('q'),
                'status' => request('status'),
                'tim_kerja_id' => request('tim_kerja_id'),
                'pelaksanaan' => $key === 'total' ? null : $key,
            ]) }}"

               class="sa-stat pn-stat-link
               {{ (request('pelaksanaan') ?: 'total') === $key
                   ? 'is-selected' : '' }}">

                <div class="sa-stat-icon sa-icon-{{ $color }}">

                    <i class="bi bi-{{ $icon }}"></i>

                </div>

                <div class="sa-stat-content">

                    <div class="sa-stat-label">

                        {{ $label }}

                    </div>

                    <div class="sa-stat-value">

                        {{ $statistik[$key] ?? 0 }}

                    </div>

                </div>

            </a>

        @endforeach

    </div>

    {{-- DAFTAR PENEMPATAN --}}

    <section class="sa-panel">

        <div class="sa-panel-head">

            <div>

                <h2>Daftar Penempatan Magang</h2>

                <p class="sa-panel-description">

                    Informasi penempatan mahasiswa yang telah diterima.

                </p>

            </div>

            <span class="pn-count">

                {{ $penempatans->total() }} pengajuan

            </span>

        </div>

        {{-- TAB STATUS PELAKSANAAN --}}

        <div class="pn-tabs">

            @foreach([
                '' => ['Semua', 'total'],
                'belum_mulai' => ['Belum Mulai', 'belum_mulai'],
                'berlangsung' => ['Aktif Magang', 'berlangsung'],
                'selesai' => ['Selesai Magang', 'selesai'],
            ] as $key => [$label, $statKey])

                <a href="{{ route('admin.penempatan.index', [
                    'q' => request('q'),
                    'status' => request('status'),
                    'tim_kerja_id' => request('tim_kerja_id'),
                    'pelaksanaan' => $key,
                ]) }}"

                   class="sa-btn sa-btn-light sa-btn-small
                   {{ (request('pelaksanaan') ?: '') === $key
                       ? 'pn-tab-active' : '' }}"

                   @if((request('pelaksanaan') ?: '') === $key)
                       aria-current="page"
                   @endif>

                    {{ $label }}

                    ({{ $statistik[$statKey] ?? 0 }})

                </a>

            @endforeach

        </div>

        {{-- PENCARIAN DAN FILTER --}}

        <form method="GET"
              action="{{ route('admin.penempatan.index') }}"
              class="sa-filter pn-filters">

            <div class="pn-search">

                <input type="search"
                       name="q"
                       class="sa-input"
                       maxlength="150"
                       value="{{ request('q') }}"
                       placeholder="Cari mahasiswa, NIM, atau pembimbing..."
                       aria-label="Cari penempatan">

            </div>

            <select name="tim_kerja_id"
                    class="sa-select"
                    aria-label="Filter Tim Kerja">

                <option value="">Semua Tim Kerja</option>

                @foreach($timKerjas as $tim)

                    <option value="{{ $tim->id }}"
                        @selected(
                            (string) request('tim_kerja_id')
                            === (string) $tim->id
                        )>

                        {{ $tim->nama }}

                    </option>

                @endforeach

            </select>

            <select name="status"
                    class="sa-select"
                    aria-label="Filter penempatan">

                <option value="">Semua Penempatan</option>

                <option value="sudah"
                    @selected(request('status') === 'sudah')>

                    Penempatan Lengkap

                </option>

                <option value="belum"
                    @selected(request('status') === 'belum')>

                    Belum Lengkap

                </option>

            </select>

            <select name="pelaksanaan"
                    class="sa-select"
                    aria-label="Filter pelaksanaan">

                <option value="">Semua Pelaksanaan</option>

                @foreach($statusLabels as $key => $label)

                    <option value="{{ $key }}"
                        @selected(request('pelaksanaan') === $key)>

                        {{ $label }}

                    </option>

                @endforeach

            </select>

            <button type="submit"
                    class="sa-btn sa-btn-primary">

                <i class="bi bi-search"></i>

                Cari

            </button>

            <a href="{{ route('admin.penempatan.index') }}"
               class="sa-btn sa-btn-light">

                <i class="bi bi-arrow-clockwise"></i>

                Reset

            </a>

        </form>

        {{-- TABEL --}}

        <div class="sa-table-wrap">

            <table class="sa-table pn-table">

                <thead>

                    <tr>

                        <th>No.</th>
                        <th>Mahasiswa</th>
                        <th>Tim Kerja & Pembimbing</th>
                        <th>Periode Rencana</th>
                        <th>Penempatan</th>
                        <th>Pelaksanaan</th>
                        <th>Aksi</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($penempatans as $p)

                        @php

                            $profil = $p->user?->mahasiswa;

                            $nama = $profil?->nama
                                ?: ($p->user?->name ?: 'Mahasiswa');

                            $status = $p->status_pelaksanaan;

                            $warna = match($status) {
                                'belum_mulai' => 'orange',
                                'berlangsung' => 'blue',
                                'selesai' => 'green',
                                default => 'gray',
                            };

                        @endphp

                        <tr>

                            <td>

                                {{ $penempatans->firstItem() + $loop->index }}

                            </td>

                            {{-- MAHASISWA --}}

                            <td>

                                <div class="sa-student">

                                    <div class="sa-avatar">

                                        {{ $inisial($nama) }}

                                    </div>

                                    <div>

                                        <div class="sa-table-title">

                                            {{ $nama }}

                                        </div>

                                        <div class="pn-sub">

                                            {{ $profil?->nim ?: '—' }}

                                        </div>

                                        <div class="pn-sub">

                                            {{ $profil?->perguruan_tinggi
                                                ?: ($p->instansi ?: '—') }}

                                        </div>

                                    </div>

                                </div>

                            </td>

                            {{-- TIM DAN PEMBIMBING --}}

                            <td>

                                <div class="pn-team-name">

                                    {{ $p->timKerja?->nama
                                        ?? 'Belum ditentukan' }}

                                </div>

                                <div class="pn-sub">

                                    <i class="bi bi-person"></i>

                                    {{ $p->pembimbingRef?->nama
                                        ?? 'Belum ditentukan' }}

                                </div>

                            </td>

                            {{-- PERIODE --}}

                            <td class="pn-period">

                                {{ $tanggal($p->periode_mulai) }}

                                <div class="pn-sub">

                                    s/d {{ $tanggal($p->periode_selesai) }}

                                </div>

                            </td>

                            {{-- PENEMPATAN --}}

                            <td>

                                @if($p->penempatan_lengkap)

                                    <span class="pn-status pn-status-green">

                                        <i class="bi bi-check-circle"></i>

                                        Lengkap

                                    </span>

                                @else

                                    <span class="pn-status pn-status-orange">

                                        <i class="bi bi-exclamation-circle"></i>

                                        Belum Lengkap

                                    </span>

                                @endif

                            </td>

                            {{-- PELAKSANAAN --}}

                            <td>

                                <span class="pn-status pn-status-{{ $warna }}">

                                    {{ $statusLabels[$status]
                                        ?? 'Belum diketahui' }}

                                </span>

                                @if($p->tanggal_mulai_aktual)

                                    <div class="pn-sub">

                                        Mulai:
                                        {{ $tanggal($p->tanggal_mulai_aktual) }}

                                    </div>

                                @endif

                                @if($p->tanggal_selesai_aktual)

                                    <div class="pn-sub">

                                        Selesai:
                                        {{ $tanggal($p->tanggal_selesai_aktual) }}

                                    </div>

                                @endif

                            </td>

                            {{-- AKSI --}}

                            <td>

                                <div class="pn-actions">

                                    <button type="button"
                                            class="pn-action pn-action-view"
                                            data-pn-open="pn-detail-{{ $p->id }}"
                                            title="Detail Penempatan"
                                            aria-label="Detail {{ $nama }}">

                                        <i class="bi bi-eye"></i>

                                    </button>

                                    @if($p->boleh_diedit)

                                        <button type="button"
                                                class="pn-action pn-action-edit"
                                                data-pn-open="pn-modal-{{ $p->id }}"
                                                title="Edit Penempatan"
                                                aria-label="Edit {{ $nama }}">

                                            <i class="bi bi-pencil-square"></i>

                                        </button>

                                        <button type="button"
                                                class="pn-action pn-action-start"
                                                data-pn-open="pn-mulai-{{ $p->id }}"
                                                title="{{ $p->boleh_dimulai
                                                    ? 'Mulai Magang'
                                                    : 'Lengkapi penempatan terlebih dahulu' }}"
                                                aria-label="Mulai magang {{ $nama }}"
                                                @disabled(!$p->boleh_dimulai)>

                                            <i class="bi bi-play-circle"></i>

                                        </button>

                                    @elseif($status === 'berlangsung')

                                        <button type="button"
                                                class="pn-action pn-action-finish"
                                                data-pn-open="pn-selesai-{{ $p->id }}"
                                                title="Selesaikan Magang"
                                                aria-label="Selesaikan magang {{ $nama }}"
                                                @disabled(!$p->boleh_diselesaikan)>

                                            <i class="bi bi-check-circle"></i>

                                        </button>

                                        @if($p->user && Route::has('admin.logbook.show'))

                                            <a href="{{ route('admin.logbook.show', $p->user) }}"
                                               class="pn-action pn-action-view"
                                               title="Monitoring Logbook"
                                               aria-label="Logbook {{ $nama }}">

                                                <i class="bi bi-journal-text"></i>

                                            </a>

                                        @endif

                                    @elseif($status === 'selesai')

                                        @if($p->user && Route::has('admin.logbook.show'))

                                            <a href="{{ route('admin.logbook.show', $p->user) }}"
                                               class="pn-action pn-action-view"
                                               title="Riwayat Logbook"
                                               aria-label="Logbook {{ $nama }}">

                                                <i class="bi bi-journal-text"></i>

                                            </a>

                                        @endif

                                        @if(Route::has('admin.penilaian.index'))

                                            <a href="{{ route('admin.penilaian.index', ['q' => $nama]) }}"
                                               class="pn-action pn-action-start"
                                               title="Penilaian dan Sertifikat"
                                               aria-label="Penilaian {{ $nama }}">

                                                <i class="bi bi-award"></i>

                                            </a>

                                        @endif

                                    @endif

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="7">

                                <div class="sa-empty">

                                    <i class="bi bi-inbox"></i>

                                    <strong>

                                        Tidak ada penempatan ditemukan.

                                    </strong>

                                    <p>

                                        Ubah filter pencarian atau periksa
                                        pengajuan yang telah diterima.

                                    </p>

                                </div>

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- PAGINATION --}}

        <div class="pn-footer">

            <span>

                Menampilkan

                {{ $penempatans->firstItem() ?? 0 }}

                -

                {{ $penempatans->lastItem() ?? 0 }}

                dari {{ $penempatans->total() }} pengajuan.

            </span>

            @if($penempatans->hasPages())

                <nav class="pn-pagination"
                     aria-label="Halaman penempatan">

                    @unless($penempatans->onFirstPage())

                        <a href="{{ $penempatans->previousPageUrl() }}"
                           class="pn-page-number"
                           aria-label="Halaman sebelumnya">

                            <i class="bi bi-chevron-left"></i>

                        </a>

                    @endunless

                    @for(
                        $page = max(1, $penempatans->currentPage() - 2);
                        $page <= min(
                            $penempatans->lastPage(),
                            $penempatans->currentPage() + 2
                        );
                        $page++
                    )

                        <a href="{{ $penempatans->url($page) }}"
                           class="pn-page-number
                           {{ $page === $penempatans->currentPage()
                               ? 'active' : '' }}"

                           @if($page === $penempatans->currentPage())
                               aria-current="page"
                           @endif>

                            {{ $page }}

                        </a>

                    @endfor

                    @if($penempatans->hasMorePages())

                        <a href="{{ $penempatans->nextPageUrl() }}"
                           class="pn-page-number"
                           aria-label="Halaman berikutnya">

                            <i class="bi bi-chevron-right"></i>

                        </a>

                    @endif

                </nav>

            @endif

        </div>

    </section>

</div>

{{-- =========================================
     MODAL SETIAP MAHASISWA
========================================= --}}

@foreach($penempatans as $p)

    @php

        $profil = $p->user?->mahasiswa;

        $nama = $profil?->nama
            ?: ($p->user?->name ?: 'Mahasiswa');

        $formPenempatanAktif =
            old('_pn_modal') === 'pn-modal-'.$p->id;

        $formMulaiAktif =
            old('_pn_modal') === 'pn-mulai-'.$p->id;

        $formSelesaiAktif =
            old('_pn_modal') === 'pn-selesai-'.$p->id;

        $timTerpilih = $formPenempatanAktif
            ? old('tim_kerja_id')
            : $p->tim_kerja_id;

        $pembimbingTerpilih = $formPenempatanAktif
            ? old('pembimbing_id')
            : $p->pembimbing_id;

        $jobdeskAwal = $formPenempatanAktif
            ? old('jobdesk', '')
            : (
                filled($p->jobdesk)
                    ? $p->jobdesk
                    : ($p->timKerja?->deskripsi ?? '')
            );

        $status = $p->status_pelaksanaan;

        $warna = match($status) {
            'belum_mulai' => 'orange',
            'berlangsung' => 'blue',
            'selesai' => 'green',
            default => 'gray',
        };

    @endphp

    {{-- =====================================
         MODAL DETAIL
    ===================================== --}}

    <dialog class="pn-dialog pn-dialog-wide"
            id="pn-detail-{{ $p->id }}"
            aria-labelledby="pn-detail-title-{{ $p->id }}">

        <div class="pn-dialog-head">

            <div>

                <h2 id="pn-detail-title-{{ $p->id }}">

                    Detail Penempatan

                </h2>

                <p>Informasi penugasan dan pelaksanaan magang.</p>

            </div>

            <button type="button"
                    class="pn-close"
                    data-pn-close
                    aria-label="Tutup">

                &times;

            </button>

        </div>

        <div class="pn-dialog-body">

            {{-- PROFIL MAHASISWA --}}

            <div class="pn-profile">

                <div class="sa-avatar">

                    {{ $inisial($nama) }}

                </div>

                <div class="pn-profile-info">

                    <div class="pn-profile-name">

                        {{ $nama }}

                    </div>

                    <div class="pn-sub">

                        {{ $profil?->perguruan_tinggi
                            ?: ($p->instansi ?: '—') }}

                    </div>

                    <div class="pn-sub">

                        NIM: {{ $profil?->nim ?: '—' }}

                    </div>

                </div>

                <span class="pn-status pn-status-{{ $warna }}">

                    {{ $statusLabels[$status] ?? 'Belum diketahui' }}

                </span>

            </div>

            {{-- INFORMASI PENEMPATAN --}}

            <section>

                <div class="pn-detail-title">

                    <i class="bi bi-diagram-3"></i>

                    Informasi Penempatan

                </div>

                <div class="pn-info-grid">

                    @foreach([

                        [
                            'Tim Kerja Penempatan',
                            $p->timKerja?->nama
                                ?? 'Belum ditentukan'
                        ],

                        [
                            'Pembimbing Lapangan',
                            $p->pembimbingRef?->nama
                                ?? 'Belum ditentukan'
                        ],

                        [
                            'Tim Asal Pembimbing',
                            $p->pembimbingRef?->timKerja?->nama
                                ?? 'Tanpa Tim Kerja Tetap / belum tersedia'
                        ],

                        [
                            'Kelengkapan Penempatan',
                            $p->penempatan_lengkap
                                ? 'Lengkap'
                                : 'Belum lengkap'
                        ],

                    ] as [$label, $value])

                        <div class="pn-info-box">

                            <small>{{ $label }}</small>

                            <strong>{{ $value }}</strong>

                        </div>

                    @endforeach

                </div>

            </section>

            {{-- JOBDESK --}}

            <section>

                <div class="pn-detail-title">

                    <i class="bi bi-briefcase"></i>

                    Jobdesk Mahasiswa

                </div>

                <div class="pn-jobdesk-box">{{ $p->jobdesk ?: 'Jobdesk belum ditentukan.' }}</div>

            </section>

            {{-- PERIODE --}}

            <section>

                <div class="pn-detail-title">

                    <i class="bi bi-calendar-event"></i>

                    Periode Magang

                </div>

                <div class="pn-info-grid">

                    @foreach([

                        ['Rencana Mulai', $tanggal($p->periode_mulai)],

                        ['Rencana Selesai', $tanggal($p->periode_selesai)],

                        ['Tanggal Mulai Aktual', $tanggal($p->tanggal_mulai_aktual)],

                        ['Tanggal Selesai Aktual', $tanggal($p->tanggal_selesai_aktual)],

                    ] as [$label, $value])

                        <div class="pn-info-box">

                            <small>{{ $label }}</small>

                            <strong>{{ $value }}</strong>

                        </div>

                    @endforeach

                </div>

            </section>

            @if($profil)

                <div>

                    <a href="{{ route('admin.mahasiswa.show', $profil) }}"
                       class="sa-btn sa-btn-soft">

                        <i class="bi bi-person"></i>

                        Lihat Detail Mahasiswa

                    </a>

                </div>

            @endif

        </div>

        <div class="pn-dialog-footer">

            <button type="button"
                    class="sa-btn sa-btn-light"
                    data-pn-close>

                Tutup

            </button>

        </div>

    </dialog>

    {{-- =====================================
         MODAL EDIT PENEMPATAN
    ===================================== --}}

    @if($p->boleh_diedit)

        <dialog class="pn-dialog"
                id="pn-modal-{{ $p->id }}"
                aria-labelledby="pn-edit-title-{{ $p->id }}">

            <form method="POST"
                  action="{{ route('admin.penempatan.simpan', $p) }}">

                @csrf

                <input type="hidden"
                       name="_pn_modal"
                       value="pn-modal-{{ $p->id }}">

                <div class="pn-dialog-head">

                    <div>

                        <h2 id="pn-edit-title-{{ $p->id }}">

                            {{ $p->penempatan_lengkap
                                ? 'Edit Penempatan'
                                : 'Atur Penempatan' }}

                        </h2>

                        <p>{{ $nama }}</p>

                    </div>

                    <button type="button"
                            class="pn-close"
                            data-pn-close
                            aria-label="Tutup">

                        &times;

                    </button>

                </div>

                <div class="pn-dialog-body">

                    @if($formPenempatanAktif && $errors->any())

                        <div class="sa-alert sa-alert-error">

                            @foreach($errors->all() as $error)

                                <div>{{ $error }}</div>

                            @endforeach

                        </div>

                    @endif

                    @if($timKerjas->isEmpty())

                        <div class="pn-warning">

                            Belum ada Tim Kerja.

                            <a href="{{ route('admin.tim-kerja.index') }}">

                                Tambahkan Tim Kerja terlebih dahulu.

                            </a>

                        </div>

                    @endif

                    @if($pembimbings->isEmpty())

                        <div class="pn-warning">

                            Belum ada pembimbing.

                            <a href="{{ route('admin.pembimbing.index') }}">

                                Tambahkan pembimbing terlebih dahulu.

                            </a>

                        </div>

                    @endif

                    {{-- PILIH TIM --}}

                    <div class="pn-field">

                        <label class="sa-label"
                               for="pn-tim-{{ $p->id }}">

                            Tim Kerja

                            <span class="sa-required">*</span>

                        </label>

                        <select name="tim_kerja_id"
                                id="pn-tim-{{ $p->id }}"
                                class="sa-select"
                                data-pn-tim
                                data-pn-jobdesk="pn-jobdesk-{{ $p->id }}"
                                required>

                            <option value="">Pilih Tim Kerja</option>

                            @foreach($timKerjas as $tim)

                                <option value="{{ $tim->id }}"
                                        data-template="{{ $tim->deskripsi ?? '' }}"

                                    @selected(
                                        (string) $timTerpilih
                                        === (string) $tim->id
                                    )>

                                    {{ $tim->nama }}

                                </option>

                            @endforeach

                        </select>

                    </div>

                    {{-- PILIH PEMBIMBING --}}

                    <div class="pn-field">

                        <label class="sa-label"
                               for="pn-pembimbing-{{ $p->id }}">

                            Pembimbing Lapangan

                            <span class="sa-required">*</span>

                        </label>

                        <select name="pembimbing_id"
                                id="pn-pembimbing-{{ $p->id }}"
                                class="sa-select"
                                required>

                            <option value="">Pilih Pembimbing</option>

                            @foreach($pembimbings as $pb)

                                <option value="{{ $pb->id }}"

                                    @selected(
                                        (string) $pembimbingTerpilih
                                        === (string) $pb->id
                                    )>

                                    {{ $pb->nama }}

                                    — {{ $pb->timKerja?->nama
                                        ?? 'Tanpa Tim Kerja Tetap' }}

                                </option>

                            @endforeach

                        </select>

                        <div class="pn-hint">

                            Pembimbing dapat berasal dari
                            Tim Kerja yang berbeda.

                        </div>

                    </div>

                    {{-- JOBDESK --}}

                    <div class="pn-field">

                        <div class="pn-field-head">

                            <label class="sa-label"
                                   for="pn-jobdesk-{{ $p->id }}">

                                Jobdesk Mahasiswa

                                <span class="sa-required">*</span>

                            </label>

                            <button type="button"
                                    class="sa-btn sa-btn-light sa-btn-small"
                                    data-pn-template="pn-tim-{{ $p->id }}">

                                <i class="bi bi-arrow-clockwise"></i>

                                Gunakan Template

                            </button>

                        </div>

                        <textarea name="jobdesk"
                                  id="pn-jobdesk-{{ $p->id }}"
                                  class="sa-textarea"
                                  rows="6"
                                  maxlength="2000"
                                  placeholder="Tuliskan jobdesk mahasiswa..."
                                  required>{{ $jobdeskAwal }}</textarea>

                        <div class="pn-hint">

                            Template diambil dari Tim Kerja
                            dan dapat disesuaikan dengan
                            kebutuhan mahasiswa.

                        </div>

                    </div>

                </div>

                <div class="pn-dialog-footer">

                    <button type="button"
                            class="sa-btn sa-btn-light"
                            data-pn-close>

                        Batal

                    </button>

                    <button type="submit"
                            class="sa-btn sa-btn-primary"
                            @disabled(
                                $timKerjas->isEmpty()
                                || $pembimbings->isEmpty()
                            )>

                        <i class="bi bi-save"></i>

                        Simpan Penempatan

                    </button>

                </div>

            </form>

        </dialog>

    @endif

    {{-- =====================================
         MODAL MULAI MAGANG
    ===================================== --}}

    @if($p->boleh_dimulai)

        <dialog class="pn-dialog"
                id="pn-mulai-{{ $p->id }}"
                aria-labelledby="pn-mulai-title-{{ $p->id }}">

            <form method="POST"
                  action="{{ route('admin.penempatan.mulai', $p) }}">

                @csrf
                @method('PATCH')

                <input type="hidden"
                       name="_pn_modal"
                       value="pn-mulai-{{ $p->id }}">

                <div class="pn-dialog-head">

                    <div>

                        <h2 id="pn-mulai-title-{{ $p->id }}">

                            Mulai Magang

                        </h2>

                        <p>{{ $nama }}</p>

                    </div>

                    <button type="button"
                            class="pn-close"
                            data-pn-close
                            aria-label="Tutup">

                        &times;

                    </button>

                </div>

                <div class="pn-dialog-body">

                    @if($formMulaiAktif && $errors->any())

                        <div class="sa-alert sa-alert-error">

                            @foreach($errors->all() as $error)

                                <div>{{ $error }}</div>

                            @endforeach

                        </div>

                    @endif

                    <div class="pn-info-grid">

                        <div class="pn-info-box">

                            <small>Tim Kerja</small>

                            <strong>{{ $p->timKerja?->nama }}</strong>

                        </div>

                        <div class="pn-info-box">

                            <small>Pembimbing</small>

                            <strong>{{ $p->pembimbingRef?->nama }}</strong>

                        </div>

                    </div>

                    <div class="pn-field">

                        <label class="sa-label"
                               for="pn-mulai-date-{{ $p->id }}">

                            Tanggal Mulai Aktual

                            <span class="sa-required">*</span>

                        </label>

                        <input type="date"
                               id="pn-mulai-date-{{ $p->id }}"
                               name="tanggal_mulai_aktual"
                               class="sa-input"
                               max="{{ $hariIni }}"
                               value="{{ $formMulaiAktif
                                   ? old('tanggal_mulai_aktual')
                                   : $hariIni }}"
                               required>

                        <div class="pn-hint">

                            Rencana mulai:

                            {{ $tanggal($p->periode_mulai) }}

                        </div>

                    </div>

                    <div class="pn-warning">

                        Pastikan mahasiswa benar-benar telah
                        mulai melaksanakan magang. Penempatan
                        tidak dapat diedit setelah dikonfirmasi.

                    </div>

                </div>

                <div class="pn-dialog-footer">

                    <button type="button"
                            class="sa-btn sa-btn-light"
                            data-pn-close>

                        Batal

                    </button>

                    <button type="submit"
                            class="sa-btn sa-btn-success">

                        <i class="bi bi-play-circle"></i>

                        Konfirmasi Mulai

                    </button>

                </div>

            </form>

        </dialog>

    @endif

    {{-- =====================================
         MODAL SELESAI MAGANG
    ===================================== --}}

    @if($p->boleh_diselesaikan)

        <dialog class="pn-dialog"
                id="pn-selesai-{{ $p->id }}"
                aria-labelledby="pn-selesai-title-{{ $p->id }}">

            <form method="POST"
                  action="{{ route('admin.penempatan.selesai', $p) }}">

                @csrf
                @method('PATCH')

                <input type="hidden"
                       name="_pn_modal"
                       value="pn-selesai-{{ $p->id }}">

                <div class="pn-dialog-head">

                    <div>

                        <h2 id="pn-selesai-title-{{ $p->id }}">

                            Selesaikan Magang

                        </h2>

                        <p>{{ $nama }}</p>

                    </div>

                    <button type="button"
                            class="pn-close"
                            data-pn-close
                            aria-label="Tutup">

                        &times;

                    </button>

                </div>

                <div class="pn-dialog-body">

                    @if($formSelesaiAktif && $errors->any())

                        <div class="sa-alert sa-alert-error">

                            @foreach($errors->all() as $error)

                                <div>{{ $error }}</div>

                            @endforeach

                        </div>

                    @endif

                    <div class="pn-info-grid">

                        <div class="pn-info-box">

                            <small>Mulai Aktual</small>

                            <strong>

                                {{ $tanggal($p->tanggal_mulai_aktual) }}

                            </strong>

                        </div>

                        <div class="pn-info-box">

                            <small>Rencana Selesai</small>

                            <strong>

                                {{ $tanggal($p->periode_selesai) }}

                            </strong>

                        </div>

                    </div>

                    <div class="pn-field">

                        <label class="sa-label"
                               for="pn-selesai-date-{{ $p->id }}">

                            Tanggal Selesai Aktual

                            <span class="sa-required">*</span>

                        </label>

                        <input type="date"
                               id="pn-selesai-date-{{ $p->id }}"
                               name="tanggal_selesai_aktual"
                               class="sa-input"

                               min="{{ $p->tanggal_mulai_aktual->format('Y-m-d') }}"

                               max="{{ $hariIni }}"

                               value="{{ $formSelesaiAktif
                                   ? old('tanggal_selesai_aktual')
                                   : $hariIni }}"

                               required>

                    </div>

                    <div class="pn-warning">

                        Pastikan mahasiswa telah menyelesaikan
                        kegiatan magang sebelum mengonfirmasi.

                        Setelah selesai, administrasi penilaian
                        dan sertifikat dapat dilanjutkan.

                    </div>

                </div>

                <div class="pn-dialog-footer">

                    <button type="button"
                            class="sa-btn sa-btn-light"
                            data-pn-close>

                        Batal

                    </button>

                    <button type="submit"
                            class="sa-btn sa-btn-success">

                        <i class="bi bi-check-circle"></i>

                        Konfirmasi Selesai

                    </button>

                </div>

            </form>

        </dialog>

    @endif

@endforeach

{{-- =========================================
     JAVASCRIPT
========================================= --}}

<script>

(function () {

    let activeDialog = null;

    let lastTrigger = null;

    // =====================================
    // BUKA MODAL
    // =====================================

    function openDialog(id, trigger = null) {

        const dialog = document.getElementById(id);

        if (!dialog || dialog.open) return;

        if (activeDialog && activeDialog.open) {
            activeDialog.close();
        }

        activeDialog = dialog;

        lastTrigger = trigger;

        dialog.showModal();

        document.body.classList.add(
            'pn-dialog-open'
        );
    }

    document.querySelectorAll('[data-pn-open]')
        .forEach(button => {

            button.addEventListener('click', () => {

                openDialog(
                    button.dataset.pnOpen,
                    button
                );

            });

        });

    // =====================================
    // TUTUP MODAL
    // =====================================

    document.querySelectorAll('[data-pn-close]')
        .forEach(button => {

            button.addEventListener('click', () => {

                button.closest('dialog')?.close();

            });

        });

    document.querySelectorAll('.pn-dialog')
        .forEach(dialog => {

            dialog.addEventListener('close', () => {

                if (activeDialog !== dialog) return;

                activeDialog = null;

                document.body.classList.remove(
                    'pn-dialog-open'
                );

                lastTrigger?.focus();

                lastTrigger = null;

            });

        });

    // =====================================
    // TEMPLATE JOBDESK MAHASISWA
    // =====================================

    function applyTemplate(select) {

        if (!select) return;

        const jobdesk = document.getElementById(
            select.dataset.pnJobdesk
        );

        if (!jobdesk) return;

        if (!select.value) {

            alert('Pilih Tim Kerja terlebih dahulu.');

            return;
        }

        const template =
            select.selectedOptions[0]?.dataset.template || '';

        if (!template.trim()) {

            alert(
                'Tim Kerja ini belum memiliki template jobdesk. '
                + 'Silakan isi jobdesk secara manual.'
            );

            return;
        }

        if (
            jobdesk.value.trim()
            && jobdesk.value.trim() !== template.trim()
        ) {

            const setuju = confirm(
                'Jobdesk mahasiswa sudah terisi. '
                + 'Apakah ingin menggantinya dengan template '
                + 'Tim Kerja yang dipilih?'
            );

            if (!setuju) return;
        }

        jobdesk.value = template;

        jobdesk.dispatchEvent(
            new Event('input', { bubbles: true })
        );
    }

    // Isi otomatis ketika Tim Kerja berubah,
    // dengan perlindungan jobdesk yang telah diisi.

    document.querySelectorAll('[data-pn-tim]')
        .forEach(select => {

            select.addEventListener('change', () => {

                if (!select.value) return;

                applyTemplate(select);

            });

        });

    // Tombol penggunaan template secara manual.

    document.querySelectorAll('[data-pn-template]')
        .forEach(button => {

            button.addEventListener('click', () => {

                const select = document.getElementById(
                    button.dataset.pnTemplate
                );

                applyTemplate(select);

            });

        });

    // =====================================
    // BUKA KEMBALI MODAL VALIDASI
    // =====================================

    @if($errors->any())

        const modalAktif =
            {{ \Illuminate\Support\Js::from(old('_pn_modal')) }};

        if (
            typeof modalAktif === 'string'
            && /^pn-(modal|mulai|selesai)-\d+$/.test(modalAktif)
        ) {

            openDialog(modalAktif);

        }

    @endif

})();

</script>

@endsection
