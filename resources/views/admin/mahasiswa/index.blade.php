
@extends('layouts.admin')

@section('title', 'Data Mahasiswa - SIMASTA')
@section('page-title', 'Data Mahasiswa')

@section('content')

@php
    $cards = [
        [
            'Total Mahasiswa',
            'total',
            'semua',
            'people',
            'blue'
        ],
        [
            'Dalam Pengajuan',
            'pengajuan',
            'pengajuan',
            'hourglass-split',
            'orange'
        ],
        [
            'Diterima',
            'diterima',
            'diterima',
            'check-circle',
            'green'
        ],
        [
            'Belum Mulai',
            'belum_mulai',
            'belum_mulai',
            'calendar',
            'orange'
        ],
        [
            'Aktif Magang',
            'berlangsung',
            'berlangsung',
            'briefcase',
            'blue'
        ],
        [
            'Selesai Magang',
            'selesai',
            'selesai',
            'mortarboard',
            'purple'
        ],
        [
            'Ditolak',
            'ditolak',
            'ditolak',
            'x-circle',
            'red'
        ],
        [
            'Belum Mengajukan',
            'belum',
            'belum',
            'person',
            'purple'
        ],
    ];

    $tabs = [
        'semua' => 'Semua',
        'belum' => 'Belum Mengajukan',
        'pengajuan' => 'Pengajuan',
        'diterima' => 'Diterima',
        'belum_mulai' => 'Belum Mulai',
        'berlangsung' => 'Aktif Magang',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
    ];

    $statusAktif = request('status', 'semua') ?: 'semua';

    $tanggalAktif = request('tanggal', 'semua') ?: 'semua';
@endphp

<style>

    /* =====================================================
       DATA MAHASISWA - SIMASTA ADMIN
    ===================================================== */

    .dm-filter {
        margin-bottom: 20px;
    }

    .dm-search {
        flex: 1;
        min-width: 220px;
    }

    .dm-filter .sa-select {
        width: auto;
        min-width: 155px;
    }

    /* =====================================================
       TAB STATUS
    ===================================================== */

    .dm-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 18px;
    }

    .dm-tab-active,
    .dm-tab-active:hover {
        background: var(--sa-primary);
        border-color: var(--sa-primary);
        color: #ffffff;
    }

    /* =====================================================
       TABEL MAHASISWA
    ===================================================== */

    .dm-table {
        min-width: 980px;
    }

    .dm-table .sa-student {
        min-width: 200px;
    }

    .dm-table .sa-actions {
        flex-wrap: nowrap;
        gap: 7px;
    }

    .dm-count {
        padding: 7px 12px;
        border-radius: 20px;
        background: var(--sa-primary-soft);
        color: var(--sa-primary);
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }

    /* =====================================================
       TOMBOL AKSI
    ===================================================== */

    .dm-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;

        width: 36px;
        height: 36px;
        min-width: 36px;
        min-height: 36px;

        padding: 0;

        border: 1px solid transparent;
        border-radius: 8px;

        font-size: 14px;
        text-decoration: none;

        cursor: pointer;

        transition:
            background .2s ease,
            border-color .2s ease,
            transform .2s ease;
    }

    .dm-action i {
        font-size: 14px;
        line-height: 1;
    }

    .dm-action:hover:not(:disabled) {
        transform: translateY(-1px);
    }

    /* Detail */

    .dm-action-view {
        background: #eff6ff;
        border-color: #dbeafe;
        color: #2563eb;
    }

    .dm-action-view:hover {
        background: #dbeafe;
        color: #1d4ed8;
    }

    /* Edit */

    .dm-action-edit {
        background: #f8fafc;
        border-color: #e2e8f0;
        color: #475569;
    }

    .dm-action-edit:hover {
        background: #e2e8f0;
        color: #334155;
    }

    /* Hapus */

    .dm-action-delete {
        background: #fef2f2;
        border-color: #fecaca;
        color: #dc2626;
    }

    .dm-action-delete:hover:not(:disabled) {
        background: #fee2e2;
        border-color: #fca5a5;
        color: #b91c1c;
    }

    /* Hapus yang tidak diizinkan */

    .dm-action-delete:disabled {
        background: #fef2f2;
        border-color: #fecaca;
        color: #dc2626;

        opacity: .45;

        cursor: not-allowed;
        transform: none;
    }

    .dm-action-wrapper {
        display: inline-flex;
        align-items: center;
    }

    .dm-delete-form {
        display: inline-flex;
        margin: 0;
    }

    /* =====================================================
       FOOTER DAN PAGINATION
    ===================================================== */

    .dm-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;

        flex-wrap: wrap;
        gap: 12px;

        margin-top: 15px;
        padding-top: 18px;

        border-top: 1px solid var(--sa-border);

        font-size: 12px;
        color: var(--sa-muted);
    }

    .dm-pagination {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }

    .dm-page-number {
        display: grid;
        place-items: center;

        min-width: 34px;
        min-height: 34px;

        padding: 6px 10px;

        border: 1px solid var(--sa-border);
        border-radius: 8px;

        color: var(--sa-text);
        background: #ffffff;

        font-size: 12px;

        transition: .2s ease;
    }

    .dm-page-number:hover {
        background: #eff6ff;
        border-color: #bfdbfe;
        color: var(--sa-primary);
    }

    .dm-page-number.active {
        background: var(--sa-primary);
        border-color: var(--sa-primary);
        color: #ffffff;
    }

    /* =====================================================
       RESPONSIVE
    ===================================================== */

    @media(max-width:650px) {

        .dm-search,
        .dm-filter .sa-select {
            width: 100%;
            min-width: 0;
            flex: none;
        }

        .dm-footer {
            justify-content: center;
        }
    }

    @media(prefers-reduced-motion:reduce) {

        .dm-action,
        .dm-page-number {
            transition: none;
        }

        .dm-action:hover {
            transform: none;
        }
    }

</style>

<div class="sa-page">

    {{-- =================================================
         HEADER HALAMAN
    ================================================= --}}

    <header class="sa-hero">

        <div>

            <h1>Data Mahasiswa</h1>

            <p>
                Kelola identitas, riwayat pengajuan,
                dan perkembangan pelaksanaan magang
                mahasiswa BPS Kota Batu.
            </p>

        </div>

        <a href="{{ route('admin.mahasiswa.create') }}"
           class="sa-btn sa-btn-primary">

            <i class="bi bi-plus-lg"></i>

            Tambah Mahasiswa

        </a>

    </header>

    {{-- =================================================
         NOTIFIKASI BERHASIL
    ================================================= --}}

    @if(session('success'))

        <div class="sa-alert sa-alert-success"
             role="status">

            <i class="bi bi-check-circle"></i>

            {{ session('success') }}

        </div>

    @endif

    {{-- =================================================
         NOTIFIKASI ERROR
    ================================================= --}}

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

            <strong>
                Periksa kembali data:
            </strong>

            <ul style="margin-top:7px;padding-left:20px">

                @foreach($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif

    {{-- =================================================
         CARD STATISTIK
    ================================================= --}}

    <div class="sa-stats">

        @foreach($cards as [
            $label,
            $key,
            $filter,
            $icon,
            $color
        ])

            <a href="{{ route('admin.mahasiswa.index', [
                'status' => $filter
            ]) }}"
               class="sa-stat">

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

    {{-- =================================================
         DAFTAR MAHASISWA
    ================================================= --}}

    <section class="sa-panel">

        {{-- HEADER PANEL --}}

        <div class="sa-panel-head">

            <div>

                <h2>

                    <i class="bi bi-people"></i>

                    Daftar Mahasiswa

                </h2>

                <p class="sa-panel-description">

                    Informasi mahasiswa berdasarkan data
                    dan pengajuan terakhir di SIMASTA.

                </p>

            </div>

            <span class="dm-count">

                {{ $mahasiswa->total() }} mahasiswa

            </span>

        </div>

        {{-- =================================================
             TAB FILTER STATUS
        ================================================= --}}

        <div class="dm-tabs">

            @foreach($tabs as $key => $label)

                <a href="{{ route('admin.mahasiswa.index', [
                    'status' => $key,
                    'q' => request('q'),
                    'tanggal' => $tanggalAktif,
                ]) }}"

                   class="sa-btn sa-btn-light sa-btn-small
                   {{ $statusAktif === $key
                        ? 'dm-tab-active'
                        : '' }}"

                   @if($statusAktif === $key)
                       aria-current="page"
                   @endif>

                    {{ $label }}

                    ({{ $statistik[
                        $key === 'semua'
                            ? 'total'
                            : $key
                    ] ?? 0 }})

                </a>

            @endforeach

        </div>

        {{-- =================================================
             PENCARIAN DAN FILTER
        ================================================= --}}

        <form method="GET"

              action="{{ route('admin.mahasiswa.index') }}"

              class="sa-filter dm-filter">

            {{-- PENCARIAN --}}

            <div class="dm-search">

                <input type="search"

                       name="q"

                       class="sa-input"

                       maxlength="150"

                       value="{{ request('q') }}"

                       placeholder="Cari nama, NIM, email, atau kampus..."

                       aria-label="Cari mahasiswa">

            </div>

            {{-- FILTER STATUS --}}

            <select name="status"

                    class="sa-select"

                    aria-label="Filter status mahasiswa">

                @foreach($tabs as $key => $label)

                    <option value="{{ $key }}"

                        @selected($statusAktif === $key)>

                        {{ $label }}

                    </option>

                @endforeach

            </select>

            {{-- FILTER TANGGAL --}}

            <select name="tanggal"

                    class="sa-select"

                    aria-label="Filter tanggal pendaftaran">

                <option value="semua"

                    @selected($tanggalAktif === 'semua')>

                    Semua Tanggal

                </option>

                <option value="bulan"

                    @selected($tanggalAktif === 'bulan')>

                    Bulan Ini

                </option>

                <option value="tahun"

                    @selected($tanggalAktif === 'tahun')>

                    Tahun Ini

                </option>

            </select>

            {{-- TOMBOL CARI --}}

            <button type="submit"
                    class="sa-btn sa-btn-primary">

                <i class="bi bi-search"></i>

                Cari

            </button>

            {{-- TOMBOL RESET --}}

            <a href="{{ route('admin.mahasiswa.index') }}"
               class="sa-btn sa-btn-light">

                <i class="bi bi-arrow-clockwise"></i>

                Reset

            </a>

        </form>

        {{-- =================================================
             TABEL DATA MAHASISWA
        ================================================= --}}

        <div class="sa-table-wrap">

            <table class="sa-table dm-table">

                <thead>

                    <tr>

                        <th>No.</th>

                        <th>Mahasiswa</th>

                        <th>NIM</th>

                        <th>Perguruan Tinggi</th>

                        <th>Program Studi</th>

                        <th>Status</th>

                        <th>Tanggal Daftar</th>

                        <th>Aksi</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($mahasiswa as $m)

                        @php

                            $status = $m->status_tampilan;

                            $inisial = collect(
                                preg_split(
                                    '/\s+/',
                                    trim($m->nama ?: 'M')
                                )
                            )
                                ->filter()
                                ->take(2)
                                ->map(fn ($kata) =>
                                    mb_strtoupper(
                                        mb_substr($kata, 0, 1)
                                    )
                                )
                                ->implode('');

                            $statusClass = in_array(
                                $status,
                                [
                                    'diproses',
                                    'diverifikasi',
                                    'perlu_revisi',
                                    'belum_mulai',
                                    'berlangsung',
                                    'selesai',
                                    'diterima',
                                    'ditolak',
                                ],
                                true
                            ) ? $status : 'default';

                        @endphp

                        <tr>

                            {{-- NOMOR --}}

                            <td>

                                {{ $mahasiswa->firstItem()
                                    + $loop->index }}

                            </td>

                            {{-- IDENTITAS MAHASISWA --}}

                            <td>

                                <div class="sa-student">

                                    <div class="sa-avatar">

                                        {{ $inisial }}

                                    </div>

                                    <div>

                                        <div class="sa-table-title">

                                            {{ $m->nama ?: '—' }}

                                        </div>

                                        <div class="sa-muted">

                                            {{ $m->email ?: '—' }}

                                        </div>

                                        <div class="sa-muted">

                                            {{ $m->user_id !== null
                                                ? 'Terhubung ke akun'
                                                : 'Data manual' }}

                                        </div>

                                    </div>

                                </div>

                            </td>

                            {{-- NIM --}}

                            <td>

                                {{ $m->nim ?: '—' }}

                            </td>

                            {{-- PERGURUAN TINGGI --}}

                            <td>

                                {{ $m->perguruan_tinggi ?: '—' }}

                            </td>

                            {{-- PROGRAM STUDI --}}

                            <td>

                                {{ $m->program_studi ?: '—' }}

                            </td>

                            {{-- STATUS MAHASISWA --}}

                            <td>

                                <span class="sa-badge sa-status-{{ $statusClass }}">

                                    {{ $statusLabels[$status]
                                        ?? 'Tidak diketahui' }}

                                </span>

                            </td>

                            {{-- TANGGAL DAFTAR --}}

                            <td style="white-space:nowrap">

                                {{ $m->created_at?->format('d/m/Y')
                                    ?? '—' }}

                            </td>

                            {{-- =================================================
                                 AKSI MAHASISWA
                            ================================================= --}}

                            <td>

                                <div class="sa-actions">

                                    {{-- DETAIL MAHASISWA --}}

                                    <a href="{{ route('admin.mahasiswa.show', $m) }}"

                                       class="dm-action dm-action-view"

                                       title="Detail Mahasiswa"

                                       aria-label="Detail {{ $m->nama }}">

                                        <i class="bi bi-eye"></i>

                                    </a>

                                    {{-- EDIT MAHASISWA --}}

                                    <a href="{{ route('admin.mahasiswa.edit', $m) }}"

                                       class="dm-action dm-action-edit"

                                       title="Edit Mahasiswa"

                                       aria-label="Edit {{ $m->nama }}">

                                        <i class="bi bi-pencil-square"></i>

                                    </a>

                                    {{-- HAPUS MAHASISWA --}}

                                    @if($m->boleh_dihapus)

                                        <form method="POST"

                                              action="{{ route('admin.mahasiswa.destroy', $m) }}"

                                              class="dm-delete-form"

                                              onsubmit="return confirm('Yakin ingin menghapus data mahasiswa ini? Data yang dihapus tidak dapat dikembalikan.')">

                                            @csrf

                                            @method('DELETE')

                                            <button type="submit"

                                                    class="dm-action dm-action-delete"

                                                    title="Hapus Mahasiswa"

                                                    aria-label="Hapus {{ $m->nama }}">

                                                <i class="bi bi-trash"></i>

                                            </button>

                                        </form>

                                    @else

                                        {{-- 
                                            Ikon tetap berupa tempat sampah.

                                            Tombol dinonaktifkan karena
                                            mahasiswa memiliki akun atau
                                            riwayat yang perlu dilindungi.
                                        --}}

                                        <span class="dm-action-wrapper"

                                              title="Mahasiswa terhubung ke akun atau riwayat magang. Data tidak dapat dihapus.">

                                            <button type="button"

                                                    class="dm-action dm-action-delete"

                                                    aria-label="Hapus tidak tersedia untuk {{ $m->nama }}"

                                                    disabled>

                                                <i class="bi bi-trash"></i>

                                            </button>

                                        </span>

                                    @endif

                                </div>

                            </td>

                        </tr>

                    @empty

                        {{-- DATA KOSONG --}}

                        <tr>

                            <td colspan="8">

                                <div class="sa-empty">

                                    <i class="bi bi-people"></i>

                                    <strong>

                                        Tidak ada mahasiswa ditemukan.

                                    </strong>

                                    <p>

                                        Coba ubah pencarian atau filter.

                                    </p>

                                </div>

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- =================================================
             FOOTER TABEL DAN PAGINATION
        ================================================= --}}

        <div class="dm-footer">

            <span>

                Menampilkan

                {{ $mahasiswa->firstItem() ?? 0 }}

                -

                {{ $mahasiswa->lastItem() ?? 0 }}

                dari {{ $mahasiswa->total() }} mahasiswa.

            </span>

            @if($mahasiswa->hasPages())

                <nav class="dm-pagination"

                     aria-label="Halaman mahasiswa">

                    {{-- HALAMAN SEBELUMNYA --}}

                    @unless($mahasiswa->onFirstPage())

                        <a href="{{ $mahasiswa->previousPageUrl() }}"

                           class="dm-page-number"

                           aria-label="Halaman sebelumnya">

                            <i class="bi bi-chevron-left"></i>

                        </a>

                    @endunless

                    {{-- NOMOR HALAMAN --}}

                    @for(
                        $page = max(
                            1,
                            $mahasiswa->currentPage() - 2
                        );

                        $page <= min(
                            $mahasiswa->lastPage(),
                            $mahasiswa->currentPage() + 2
                        );

                        $page++
                    )

                        <a href="{{ $mahasiswa->url($page) }}"

                           class="dm-page-number
                           {{ $page === $mahasiswa->currentPage()
                                ? 'active'
                                : '' }}"

                           @if($page === $mahasiswa->currentPage())
                               aria-current="page"
                           @endif>

                            {{ $page }}

                        </a>

                    @endfor

                    {{-- HALAMAN BERIKUTNYA --}}

                    @if($mahasiswa->hasMorePages())

                        <a href="{{ $mahasiswa->nextPageUrl() }}"

                           class="dm-page-number"

                           aria-label="Halaman berikutnya">

                            <i class="bi bi-chevron-right"></i>

                        </a>

                    @endif

                </nav>

            @endif

        </div>

    </section>

</div>

@endsection
