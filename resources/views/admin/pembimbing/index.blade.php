
@extends('layouts.admin')

@section('title', 'Kelola Data Pembimbing - SIMASTA')
@section('page-title', 'Kelola Data Pembimbing')

@section('content')

@php

    $cards = [
        ['Total Pembimbing', 'total', 'people', 'blue'],
        ['Sedang Membimbing', 'aktif', 'person-check', 'green'],
        ['Tim Kerja Terhubung', 'tim_kerja', 'diagram-3', 'orange'],
        ['Mahasiswa Bimbingan', 'mahasiswa', 'mortarboard', 'purple'],
    ];

    $statusLabels = [
        'belum_mulai' => 'Belum Mulai',
        'berlangsung' => 'Aktif Magang',
        'selesai' => 'Selesai Magang',
    ];

    $statusAktif = request('status', 'semua') ?: 'semua';

    $tanggal = fn ($value) => $value
        ? \Illuminate\Support\Carbon::parse($value)
            ->locale('id')
            ->translatedFormat('d M Y')
        : '—';

    $inisial = fn ($nama) => collect(
        preg_split('/\s+/', trim($nama ?: 'P'))
    )
        ->filter()
        ->take(2)
        ->map(fn ($kata) =>
            mb_strtoupper(mb_substr($kata, 0, 1))
        )
        ->implode('');

@endphp

<style>

    /* =========================================
       DAFTAR PEMBIMBING
    ========================================= */

    .pb-filter {
        margin-bottom: 20px;
    }

    .pb-search {
        flex: 1;
        min-width: 210px;
    }

    .pb-filter .sa-select {
        width: auto;
        min-width: 150px;
        max-width: 280px;
    }

    .pb-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 18px;
    }

    .pb-tab-active,
    .pb-tab-active:hover {
        background: #2563eb;
        border-color: #2563eb;
        color: #fff;
    }

    .pb-count {
        padding: 7px 12px;
        border-radius: 20px;
        background: #eff6ff;
        color: #2563eb;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }

    .pb-table {
        min-width: 900px;
    }

    .pb-table .sa-student {
        min-width: 190px;
    }

    .pb-table .sa-table-title {
        overflow-wrap: anywhere;
    }

    .pb-nip {
        white-space: nowrap;
    }

    .pb-team {
        display: inline-block;
        color: #334155;
        font-size: 12px;
        line-height: 1.6;
    }

    .pb-active {
        color: #047857;
        font-size: 11px;
        margin-top: 5px;
    }

    .pb-inactive {
        color: #64748b;
        font-size: 11px;
        margin-top: 5px;
    }

    .pb-student-count {
        color: #163f71;
        font-weight: 700;
        font-size: 15px;
    }

    /* =========================================
       TOMBOL AKSI
    ========================================= */

    .pb-actions {
        display: flex;
        align-items: center;
        gap: 7px;
        flex-wrap: nowrap;
    }

    .pb-actions form {
        display: inline-flex;
        margin: 0;
    }

    .pb-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;

        width: 36px;
        height: 36px;

        min-width: 36px;

        border-radius: 8px;
        border: 1px solid transparent;

        padding: 0;

        font-size: 14px;

        cursor: pointer;
        text-decoration: none;

        transition: .2s ease;
    }

    .pb-action-view {
        color: #2563eb;
        background: #eff6ff;
        border-color: #dbeafe;
    }

    .pb-action-edit {
        color: #475569;
        background: #f8fafc;
        border-color: #e2e8f0;
    }

    .pb-action-delete {
        color: #dc2626;
        background: #fef2f2;
        border-color: #fecaca;
    }

    .pb-action:hover:not(:disabled) {
        filter: brightness(.95);
    }

    .pb-action:disabled {
        opacity: .45;
        cursor: not-allowed;
    }

    /* =========================================
       PAGINATION
    ========================================= */

    .pb-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;

        gap: 12px;

        margin-top: 16px;
        padding-top: 18px;

        border-top: 1px solid #e2e8f0;

        color: #64748b;
        font-size: 12px;
    }

    .pb-pagination {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }

    .pb-page-number {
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

    .pb-page-number.active {
        color: #fff;
        background: #2563eb;
        border-color: #2563eb;
    }

    /* =========================================
       MODAL DETAIL
    ========================================= */

    .pb-dialog {
        width: calc(100% - 32px);
        max-width: 960px;
        max-height: calc(100vh - 32px);

        margin: auto;
        padding: 0;

        border: 0;
        border-radius: 16px;

        background: #fff;
        color: #334155;

        overflow-y: auto;

        box-shadow:
            0 22px 65px rgba(15,23,42,.25);
    }

    .pb-dialog::backdrop {
        background: rgba(15,23,42,.55);
    }

    body.pb-dialog-open {
        overflow: hidden;
    }

    .pb-dialog-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;

        gap: 15px;

        padding: 22px 24px;

        border-bottom: 1px solid #e2e8f0;
    }

    .pb-dialog-head h2 {
        color: #163f71;
        font-size: 19px;
        margin: 0 0 6px;
    }

    .pb-dialog-head p {
        margin: 0;
        color: #64748b;
        font-size: 12px;
    }

    .pb-close {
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

    .pb-dialog-body {
        display: grid;
        gap: 22px;
        padding: 24px;
    }

    .pb-dialog-footer {
        display: flex;
        justify-content: flex-end;

        padding: 18px 24px;

        border-top: 1px solid #e2e8f0;
    }

    /* =========================================
       PROFIL PEMBIMBING
    ========================================= */

    .pb-profile {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
    }

    .pb-profile .sa-avatar {
        width: 58px;
        height: 58px;
        font-size: 20px;
    }

    .pb-profile-info {
        flex: 1;
        min-width: 0;
    }

    .pb-profile-name {
        font-size: 17px;
        font-weight: 700;
        color: #163f71;
        margin-bottom: 5px;
        overflow-wrap: anywhere;
    }

    .pb-profile-team {
        color: #64748b;
        font-size: 12px;
        line-height: 1.7;
    }

    .pb-mini-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
    }

    .pb-mini {
        padding: 16px 10px;

        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;

        text-align: center;
    }

    .pb-mini strong {
        display: block;
        color: #163f71;
        font-size: 23px;
        margin-bottom: 5px;
    }

    .pb-mini small {
        color: #64748b;
        font-size: 11px;
        line-height: 1.6;
    }

    .pb-section-title {
        color: #163f71;
        font-size: 15px;
        font-weight: 700;
        margin-bottom: 10px;
    }

    .pb-section-note {
        color: #64748b;
        font-size: 11px;
        line-height: 1.7;
        margin-bottom: 15px;
    }

    .pb-history-table {
        min-width: 720px;
    }

    .pb-period {
        white-space: nowrap;
        line-height: 1.7;
    }

    /* =========================================
       RESPONSIVE
    ========================================= */

    @media(max-width: 650px) {

        .pb-search,
        .pb-filter .sa-select {
            width: 100%;
            min-width: 0;
            max-width: none;
            flex: none;
        }

        .pb-mini-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .pb-dialog-head,
        .pb-dialog-body {
            padding: 18px;
        }

        .pb-dialog-footer {
            padding: 15px 18px;
        }

        .pb-footer {
            justify-content: center;
        }
    }

    @media(prefers-reduced-motion: reduce) {

        .pb-action {
            transition: none;
        }
    }

</style>

<div class="sa-page">

    {{-- HEADER --}}

    <header class="sa-hero">

        <div>

            <h1>Kelola Data Pembimbing</h1>

            <p>
                Kelola pembimbing lapangan dan pantau
                riwayat bimbingan mahasiswa magang
                BPS Kota Batu.
            </p>

        </div>

        <a href="{{ route('admin.pembimbing.create') }}"
           class="sa-btn sa-btn-primary">

            <i class="bi bi-plus-lg"></i>

            Tambah Pembimbing

        </a>

    </header>

    {{-- NOTIFIKASI --}}

    @if(session('success'))

        <div class="sa-alert sa-alert-success"
             role="status">

            <i class="bi bi-check-circle"></i>

            {{ session('success') }}

        </div>

    @endif

    @if(session('error'))

        <div class="sa-alert sa-alert-error"
             role="alert">

            <i class="bi bi-exclamation-circle"></i>

            {{ session('error') }}

        </div>

    @endif

    @if($errors->any())

        <div class="sa-alert sa-alert-error"
             role="alert">

            <strong>Periksa kembali data:</strong>

            <ul style="margin:8px 0 0;padding-left:20px">

                @foreach($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif

    {{-- CARD STATISTIK --}}

    <div class="sa-stats">

        @foreach($cards as [$label, $key, $icon, $color])

            <div class="sa-stat">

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

            </div>

        @endforeach

    </div>

    {{-- PANEL DAFTAR --}}

    <section class="sa-panel">

        <div class="sa-panel-head">

            <div>

                <h2>

                    <i class="bi bi-person-lines-fill"></i>

                    Daftar Pembimbing Lapangan

                </h2>

                <p class="sa-panel-description">

                    Informasi pembimbing dan mahasiswa bimbingan.

                </p>

            </div>

            <span class="pb-count">

                {{ $pembimbings->total() }} pembimbing

            </span>

        </div>

        {{-- TAB STATUS --}}

        <div class="pb-tabs">

            @foreach([
                'semua' => ['Semua', 'total'],
                'aktif' => ['Sedang Membimbing', 'aktif'],
                'tidak_aktif' => ['Tidak Sedang Membimbing', 'tidak_aktif'],
            ] as $key => [$label, $statKey])

                <a href="{{ route('admin.pembimbing.index', [
                    'status' => $key,
                    'q' => request('q'),
                    'tim_kerja_id' => request('tim_kerja_id'),
                ]) }}"

                   class="sa-btn sa-btn-light sa-btn-small
                   {{ $statusAktif === $key
                       ? 'pb-tab-active'
                       : '' }}"

                   @if($statusAktif === $key)
                       aria-current="page"
                   @endif>

                    {{ $label }}

                    ({{ $statistik[$statKey] ?? 0 }})

                </a>

            @endforeach

        </div>

        {{-- PENCARIAN DAN FILTER --}}

        <form action="{{ route('admin.pembimbing.index') }}"
              method="GET"
              class="sa-filter pb-filter">

            <div class="pb-search">

                <input type="search"
                       name="q"
                       class="sa-input"
                       maxlength="150"
                       value="{{ request('q') }}"
                       placeholder="Cari nama, NIP, atau tim kerja..."
                       aria-label="Cari pembimbing">

            </div>

            <select name="tim_kerja_id"
                    class="sa-select"
                    aria-label="Filter Tim Kerja">

                <option value="">

                    Semua Tim Kerja

                </option>

                @foreach($timKerjas as $tim)

                    <option value="{{ $tim->id }}"
                        @selected(
                            (string) request('tim_kerja_id')
                            === (string) $tim->id
                        )>

                        {{ $tim->nama }}

                    </option>

                @endforeach

                <option value="tanpa_tim"
                    @selected(request('tim_kerja_id') === 'tanpa_tim')>

                    Tanpa Tim Kerja Tetap

                </option>

            </select>

            <select name="status"
                    class="sa-select"
                    aria-label="Filter status bimbingan">

                <option value="semua"
                    @selected($statusAktif === 'semua')>

                    Semua Status

                </option>

                <option value="aktif"
                    @selected($statusAktif === 'aktif')>

                    Sedang Membimbing

                </option>

                <option value="tidak_aktif"
                    @selected($statusAktif === 'tidak_aktif')>

                    Tidak Sedang Membimbing

                </option>

            </select>

            <button type="submit"
                    class="sa-btn sa-btn-primary">

                <i class="bi bi-search"></i>

                Cari

            </button>

            <a href="{{ route('admin.pembimbing.index') }}"
               class="sa-btn sa-btn-light">

                <i class="bi bi-arrow-clockwise"></i>

                Reset

            </a>

        </form>

        {{-- TABEL PEMBIMBING --}}

        <div class="sa-table-wrap">

            <table class="sa-table pb-table">

                <thead>

                    <tr>

                        <th>No.</th>

                        <th>Pembimbing</th>

                        <th>NIP / Nomor HP</th>

                        <th>Tim Kerja</th>

                        <th>Mahasiswa Bimbingan</th>

                        <th>Aksi</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($pembimbings as $pb)

                        <tr>

                            <td>

                                {{ $pembimbings->firstItem()
                                    + $loop->index }}

                            </td>

                            <td>

                                <div class="sa-student">

                                    <div class="sa-avatar">

                                        {{ $inisial($pb->nama) }}

                                    </div>

                                    <div>

                                        <div class="sa-table-title">

                                            {{ $pb->nama }}

                                        </div>

                                        @if($pb->jabatan)
                                            <div style="font-size:11.5px;color:#64748b;margin:2px 0">{{ $pb->jabatan }}</div>
                                        @endif

                                        <div class="{{ $pb->sedang_membimbing
                                            ? 'pb-active'
                                            : 'pb-inactive' }}">

                                            <i class="bi bi-circle-fill"
                                               style="font-size:6px"></i>

                                            {{ $pb->sedang_membimbing
                                                ? 'Sedang membimbing'
                                                : 'Tidak sedang membimbing' }}

                                        </div>

                                    </div>

                                </div>

                            </td>

                            <td class="pb-nip">

                                {{ $pb->nip ?: '—' }}

                                @if($pb->no_hp)
                                    <div style="margin-top:3px;font-size:11.5px;color:#64748b"><i class="bi bi-telephone"></i> {{ $pb->no_hp }}</div>
                                @endif

                            </td>

                            <td>

                                <span class="pb-team">

                                    {{ $pb->timKerja?->nama
                                        ?? 'Tanpa Tim Kerja Tetap' }}

                                </span>

                            </td>

                            <td>

                                <span class="pb-student-count">

                                    {{ $pb->jumlah_mahasiswa }}

                                </span>

                                <div class="sa-muted"
                                     style="margin-top:5px">

                                    {{ $pb->aktif_count }}
                                    penempatan aktif

                                </div>

                            </td>

                            <td>

                                <div class="pb-actions">

                                    {{-- DETAIL --}}

                                    <button type="button"
                                            class="pb-action pb-action-view"
                                            data-pb-open="pb-detail-{{ $pb->id }}"
                                            title="Detail Pembimbing"
                                            aria-label="Detail {{ $pb->nama }}">

                                        <i class="bi bi-eye"></i>

                                    </button>

                                    {{-- EDIT --}}

                                    <a href="{{ route('admin.pembimbing.edit', $pb) }}"
                                       class="pb-action pb-action-edit"
                                       title="Edit Pembimbing"
                                       aria-label="Edit {{ $pb->nama }}">

                                        <i class="bi bi-pencil-square"></i>

                                    </a>

                                    {{-- HAPUS --}}

                                    <form method="POST"
                                          action="{{ route('admin.pembimbing.hapus', $pb) }}"
                                          onsubmit="return confirm('Yakin ingin menghapus pembimbing ini?')">

                                        @csrf
                                        @method('DELETE')

                                        <span title="{{ $pb->boleh_dihapus
                                            ? 'Hapus Pembimbing'
                                            : 'Pembimbing memiliki riwayat penempatan mahasiswa' }}">

                                            <button type="submit"
                                                    class="pb-action pb-action-delete"
                                                    aria-label="Hapus {{ $pb->nama }}"
                                                    @disabled(!$pb->boleh_dihapus)>

                                                <i class="bi bi-trash"></i>

                                            </button>

                                        </span>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="6">

                                <div class="sa-empty">

                                    <i class="bi bi-people"></i>

                                    <strong>

                                        Tidak ada pembimbing ditemukan.

                                    </strong>

                                    <p>

                                        Tambahkan pembimbing baru
                                        atau ubah filter pencarian.

                                    </p>

                                </div>

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- PAGINATION --}}

        <div class="pb-footer">

            <span>

                Menampilkan

                {{ $pembimbings->firstItem() ?? 0 }}

                -

                {{ $pembimbings->lastItem() ?? 0 }}

                dari {{ $pembimbings->total() }} pembimbing.

            </span>

            @if($pembimbings->hasPages())

                <nav class="pb-pagination"
                     aria-label="Halaman pembimbing">

                    @unless($pembimbings->onFirstPage())

                        <a href="{{ $pembimbings->previousPageUrl() }}"
                           class="pb-page-number"
                           aria-label="Halaman sebelumnya">

                            <i class="bi bi-chevron-left"></i>

                        </a>

                    @endunless

                    @for(
                        $page = max(1, $pembimbings->currentPage() - 2);

                        $page <= min(
                            $pembimbings->lastPage(),
                            $pembimbings->currentPage() + 2
                        );

                        $page++
                    )

                        <a href="{{ $pembimbings->url($page) }}"
                           class="pb-page-number
                           {{ $page === $pembimbings->currentPage()
                               ? 'active'
                               : '' }}"

                           @if($page === $pembimbings->currentPage())
                               aria-current="page"
                           @endif>

                            {{ $page }}

                        </a>

                    @endfor

                    @if($pembimbings->hasMorePages())

                        <a href="{{ $pembimbings->nextPageUrl() }}"
                           class="pb-page-number"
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
     MODAL DETAIL PEMBIMBING
========================================= --}}

@foreach($pembimbings as $pb)

    <dialog id="pb-detail-{{ $pb->id }}"
            class="pb-dialog"
            aria-labelledby="pb-title-{{ $pb->id }}">

        <div class="pb-dialog-head">

            <div>

                <h2 id="pb-title-{{ $pb->id }}">

                    Detail Pembimbing

                </h2>

                <p>

                    Informasi pembimbing dan riwayat magang.

                </p>

            </div>

            <button type="button"
                    class="pb-close"
                    data-pb-close
                    aria-label="Tutup detail">

                &times;

            </button>

        </div>

        <div class="pb-dialog-body">

            {{-- PROFIL --}}

            <div class="pb-profile">

                <div class="sa-avatar">

                    {{ $inisial($pb->nama) }}

                </div>

                <div class="pb-profile-info">

                    <div class="pb-profile-name">

                        {{ $pb->nama }}

                    </div>

                    <div class="pb-profile-team">

                        NIP: {{ $pb->nip ?: '—' }}

                    </div>

                    <div class="pb-profile-team">

                        Jabatan: {{ $pb->jabatan ?: '—' }} · HP: {{ $pb->no_hp ?: '—' }}

                    </div>

                    <div class="pb-profile-team">

                        {{ $pb->timKerja?->nama
                            ?? 'Tanpa Tim Kerja Tetap' }}

                    </div>

                </div>

                <span class="sa-badge sa-status-{{ $pb->sedang_membimbing
                    ? 'berlangsung'
                    : 'default' }}">

                    {{ $pb->sedang_membimbing
                        ? 'Sedang Membimbing'
                        : 'Tidak Sedang Membimbing' }}

                </span>

            </div>

            {{-- STATISTIK --}}

            <section>

                <div class="pb-section-title">

                    Statistik Bimbingan

                </div>

                <div class="pb-mini-grid">

                    @foreach([
                        ['Mahasiswa', $pb->jumlah_mahasiswa],
                        ['Belum Mulai', $pb->belum_mulai_count],
                        ['Aktif Magang', $pb->aktif_count],
                        ['Selesai Magang', $pb->selesai_count],
                    ] as [$label, $jumlah])

                        <div class="pb-mini">

                            <strong>

                                {{ $jumlah }}

                            </strong>

                            <small>

                                {{ $label }}

                            </small>

                        </div>

                    @endforeach

                </div>

                <p class="pb-section-note"
                   style="margin-top:10px;margin-bottom:0">

                    Total mahasiswa dihitung berdasarkan akun unik.
                    Status pelaksanaan dihitung berdasarkan
                    riwayat penempatan.

                </p>

            </section>

            {{-- RIWAYAT MAHASISWA --}}

            <section>

                <div class="pb-section-title">

                    <i class="bi bi-mortarboard"></i>

                    Riwayat Bimbingan Mahasiswa

                </div>

                @if($pb->pengajuans->isNotEmpty())

                    <div class="sa-table-wrap">

                        <table class="sa-table pb-history-table">

                            <thead>

                                <tr>

                                    <th>No.</th>

                                    <th>Mahasiswa</th>

                                    <th>Tim Penempatan</th>

                                    <th>Periode Magang</th>

                                    <th>Status</th>

                                    <th>Aksi</th>

                                </tr>

                            </thead>

                            <tbody>

                                @foreach($pb->pengajuans as $p)

                                    @php

                                        $profil = $p->user?->mahasiswa;

                                        $nama = $profil?->nama
                                            ?: ($p->user?->name
                                            ?: 'Mahasiswa');

                                        $status = $p->status_pelaksanaan;

                                        $statusClass = isset(
                                            $statusLabels[$status]
                                        ) ? $status : 'default';

                                    @endphp

                                    <tr>

                                        <td>

                                            {{ $loop->iteration }}

                                        </td>

                                        <td>

                                            <div class="sa-table-title">

                                                {{ $nama }}

                                            </div>

                                            <div class="sa-muted">

                                                {{ $profil?->perguruan_tinggi
                                                    ?: '—' }}

                                            </div>

                                        </td>

                                        <td>

                                            {{ $p->timKerja?->nama
                                                ?: ($p->bidang ?: '—') }}

                                        </td>

                                        <td class="pb-period">

                                            {{ $tanggal(
                                                $p->tanggal_mulai_aktual
                                                ?: $p->periode_mulai
                                            ) }}

                                            <div class="sa-muted">

                                                s/d

                                                {{ $tanggal(
                                                    $p->tanggal_selesai_aktual
                                                    ?: $p->periode_selesai
                                                ) }}

                                            </div>

                                        </td>

                                        <td>

                                            <span class="sa-badge sa-status-{{ $statusClass }}">

                                                {{ $statusLabels[$status]
                                                    ?? 'Belum diketahui' }}

                                            </span>

                                        </td>

                                        <td>

                                            @if($profil)

                                                <a href="{{ route('admin.mahasiswa.show', $profil) }}"
                                                   class="sa-btn sa-btn-soft sa-btn-small">

                                                    <i class="bi bi-eye"></i>

                                                    Detail

                                                </a>

                                            @else

                                                <a href="{{ route('admin.pengajuan.show', $p) }}"
                                                   class="sa-btn sa-btn-soft sa-btn-small">

                                                    Pengajuan

                                                </a>

                                            @endif

                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                @else

                    <div class="sa-empty">

                        <i class="bi bi-mortarboard"></i>

                        <strong>

                            Belum Ada Mahasiswa Bimbingan

                        </strong>

                        <p>

                            Mahasiswa akan muncul setelah pembimbing
                            ditentukan pada penempatan magang
                            yang diterima.

                        </p>

                    </div>

                @endif

            </section>

        </div>

        <div class="pb-dialog-footer">

            <button type="button"
                    class="sa-btn sa-btn-light"
                    data-pb-close>

                Tutup

            </button>

        </div>

    </dialog>

@endforeach

<script>

(function () {

    let activeDialog = null;

    let lastTrigger = null;

    document.querySelectorAll('[data-pb-open]')
        .forEach(button => {

            button.addEventListener('click', () => {

                const dialog = document.getElementById(
                    button.dataset.pbOpen
                );

                if (!dialog || dialog.open) return;

                if (activeDialog && activeDialog.open) {
                    activeDialog.close();
                }

                activeDialog = dialog;

                lastTrigger = button;

                dialog.showModal();

                document.body.classList.add(
                    'pb-dialog-open'
                );

            });

        });

    document.querySelectorAll('[data-pb-close]')
        .forEach(button => {

            button.addEventListener('click', () => {

                button.closest('dialog')?.close();

            });

        });

    document.querySelectorAll('.pb-dialog')
        .forEach(dialog => {

            dialog.addEventListener('close', () => {

                if (activeDialog !== dialog) return;

                document.body.classList.remove(
                    'pb-dialog-open'
                );

                activeDialog = null;

                lastTrigger?.focus();

                lastTrigger = null;

            });

        });

})();

</script>

@endsection
