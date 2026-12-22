
@extends('layouts.admin')

@section('title', 'Verifikasi Pengajuan Magang - SIMASTA')
@section('page-title', 'Verifikasi Pengajuan Magang')

@section('content')

@php
    $tanggal = fn ($nilai) => $nilai
        ? \Illuminate\Support\Carbon::parse($nilai)
            ->locale('id')->translatedFormat('d M Y')
        : '—';

    // Total = seluruh pengajuan (menunggu + diterima + ditolak), di kolom terakhir.
    $statistik = [
        [
            'label' => 'Menunggu Verifikasi',
            'jumlah' => $hitung['diproses'],
            'warna' => 'orange',
            'icon' => 'bi-hourglass-split',
            'status' => 'diproses',
        ],
        [
            'label' => 'Diterima',
            'jumlah' => $hitung['diterima'],
            'warna' => 'green',
            'icon' => 'bi-check-circle',
            'status' => 'diterima',
        ],
        [
            'label' => 'Ditolak',
            'jumlah' => $hitung['ditolak'],
            'warna' => 'red',
            'icon' => 'bi-x-circle',
            'status' => 'ditolak',
        ],
        [
            'label' => 'Total Pengajuan',
            'jumlah' => $hitung['semua'],
            'warna' => 'blue',
            'icon' => 'bi-files',
            'status' => '',
        ],
    ];
@endphp

<style>
    .pg-filter {
        margin-bottom: 20px;
    }

    .pg-search {
        flex: 1;
        min-width: 200px;
    }

    .pg-filter .sa-select {
        width: auto;
        min-width: 180px;
    }

    .pg-table {
        min-width: 900px;
    }

    .pg-table .sa-student {
        min-width: 210px;
    }

    .pg-table .sa-actions {
        flex-wrap: nowrap;
        justify-content: center;
    }

    /* Ukuran tabel: sedikit di atas ukuran ringkas bawaan. */
    .sa-table.pg-table th { padding: 10px 10px; font-size: 10.5px; }
    .sa-table.pg-table td { padding: 9px 10px; font-size: 12px; line-height: 1.4; }
    .sa-table.pg-table .sa-table-title { font-size: 12.5px; }
    .sa-table.pg-table .sa-muted { font-size: 11px; }
    .sa-table.pg-table .sa-student { gap: 10px; }
    .sa-table.pg-table .sa-avatar { width: 34px; height: 34px; border-radius: 10px; font-size: 11.5px; }
    .sa-table.pg-table .sa-badge { padding: 3px 9px; font-size: 11px; }
    .sa-table.pg-table .sa-btn-small { min-height: 30px; padding: 5px 11px; font-size: 11.5px; gap: 5px; }
    .sa-table.pg-table .sa-actions { gap: 6px; }

    /* Kolom No, Periode, Dokumen, Status, dan Aksi rata tengah; kolom Mahasiswa rata kiri (foto + nama). */
    .pg-table th,
    .pg-table td {
        text-align: center;
        vertical-align: middle;
    }

    .pg-table th:nth-child(2),
    .pg-table td:nth-child(2) {
        text-align: left;
    }

    .pg-table .pg-no {
        width: 48px;
        font-weight: 700;
        color: var(--sa-muted);
    }

    .pg-count {
        padding: 7px 12px;
        border-radius: 20px;
        background: var(--sa-primary-soft);
        color: var(--sa-primary);
        font-size: 11px;
        font-weight: 700;
    }

    .pg-status-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 16px;
    }

    .pg-tab-active {
        color: #fff;
        background: var(--sa-primary);
        border-color: var(--sa-primary);
    }

    .pg-tab-active:hover {
        color: #fff;
        background: var(--sa-primary-hover);
    }

    .pg-doc {
        padding: 16px;
        border: 1px solid var(--sa-border);
        border-radius: 11px;
        margin-bottom: 12px;
        background: #fff;
    }

    .pg-doc-name {
        color: var(--sa-heading);
        font-weight: 700;
        font-size: 13px;
    }

    .pg-doc-url {
        margin-top: 13px;
        height: 36px;
        min-height: 36px;
        padding: 8px 12px;
        font-size: 11px;
        background: #f8fafc;
        text-overflow: ellipsis;
    }

    .pg-doc-actions {
        display: flex;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 12px;
    }

    .pg-doc-actions .sa-btn {
        min-width: 110px;
    }

    .pg-note {
        padding: 14px;
        margin-top: 13px;
        background: #f8fafc;
        border: 1px solid var(--sa-border);
        border-radius: 9px;
        overflow-wrap: anywhere;
    }

    .pg-note strong {
        display: block;
        color: var(--sa-heading);
        font-size: 12px;
        margin-bottom: 7px;
    }

    .pg-note-content {
        white-space: pre-wrap;
        font-size: 13px;
        line-height: 1.7;
    }

    .pg-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        padding-top: 18px;
        border-top: 1px solid var(--sa-border);
        margin-top: 12px;
        color: var(--sa-muted);
        font-size: 12px;
    }

    .pg-pagination {
        display: flex;
        gap: 6px;
        align-items: center;
        flex-wrap: wrap;
    }

    .pg-page-number {
        min-width: 34px;
        min-height: 34px;
        display: grid;
        place-items: center;
        padding: 6px 10px;
        border: 1px solid var(--sa-border);
        border-radius: 8px;
        background: #fff;
        color: var(--sa-text);
        font-size: 12px;
    }

    .pg-page-number.active {
        color: #fff;
        background: var(--sa-primary);
        border-color: var(--sa-primary);
    }

    .pg-toast {
        position: fixed;
        top: 24px;
        right: 24px;
        z-index: 10001;
        max-width: calc(100vw - 30px);
        padding: 14px 18px;
        border-radius: 10px;
        box-shadow: 0 10px 30px rgba(15,23,42,.12);
        font-size: 13px;
        font-weight: 600;
    }

    .pg-toast[hidden] {
        display: none !important;
    }

    body.pg-modal-open {
        overflow: hidden;
    }

    .pg-field-hint {
        margin-top: 7px;
        font-size: 11px;
        color: var(--sa-muted);
        line-height: 1.6;
    }

    @media(max-width:650px) {
        .pg-search,
        .pg-filter .sa-select {
            width: 100%;
            min-width: 0;
            flex: none;
        }

        .pg-footer {
            justify-content: center;
        }

        .pg-toast {
            top: 15px;
            right: 15px;
        }
    }
</style>

<div class="sa-page">

    {{-- HEADER --}}

    <header class="sa-hero">
        <div>
            <h1>Verifikasi Pengajuan Magang</h1>

            <p>
                Periksa dokumen persyaratan mahasiswa,
                tentukan keputusan, dan kelola penempatan
                peserta magang BPS Kota Batu.
            </p>
        </div>

        <div class="sa-stat-icon sa-icon-blue">
            <i class="bi bi-clipboard-check"></i>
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
            <i class="bi bi-exclamation-circle"></i>
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="sa-alert sa-alert-error" role="alert">
            <strong>Periksa kembali data:</strong>

            <ul style="padding-left:20px;margin-top:7px">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- STATISTIK --}}

    <div class="sa-stats">

        @foreach($statistik as $stat)
            <a href="{{ route('admin.pengajuan.index', array_filter([
                'status' => $stat['status']
            ])) }}"
               class="sa-stat">

                <div class="sa-stat-icon sa-icon-{{ $stat['warna'] }}">
                    <i class="bi {{ $stat['icon'] }}"></i>
                </div>

                <div class="sa-stat-content">
                    <div class="sa-stat-label">
                        {{ $stat['label'] }}
                    </div>

                    <div class="sa-stat-value">
                        {{ $stat['jumlah'] }}
                    </div>
                </div>

            </a>
        @endforeach

    </div>

    {{-- DAFTAR PENGAJUAN --}}

    <section class="sa-panel">

        <div class="sa-panel-head">

            <div>
                <h2>
                    <i class="bi bi-inbox"></i>
                    Daftar Pengajuan Mahasiswa
                </h2>

                <p class="sa-panel-description">
                    Pengajuan yang telah dikirim melalui SIMASTA.
                </p>
            </div>

            <span class="pg-count">
                {{ $daftar->total() }} pengajuan
            </span>

        </div>

        {{-- TAB STATUS --}}

        <div class="pg-status-tabs">

            {{-- Tab "Diverifikasi" tidak ditampilkan; tetap bisa dipilih lewat dropdown status. --}}
            @foreach(\Illuminate\Support\Arr::except($statusLabels, ['diverifikasi']) as $status => $label)
                <a href="{{ route('admin.pengajuan.index', array_filter([
                    'q' => request('q'),
                    'status' => $status
                ])) }}"
                   class="sa-btn sa-btn-light sa-btn-small
                   {{ request('status') === $status ? 'pg-tab-active' : '' }}">

                    {{ $label }} ({{ $hitung[$status] ?? 0 }})

                </a>
            @endforeach

            <a href="{{ route('admin.pengajuan.index', array_filter([
                'q' => request('q')
            ])) }}"
               class="sa-btn sa-btn-light sa-btn-small
               {{ !request()->filled('status') ? 'pg-tab-active' : '' }}">
                Semua ({{ $hitung['semua'] }})
            </a>

        </div>

        {{-- FILTER --}}

        <form class="sa-filter pg-filter"
              method="GET"
              action="{{ route('admin.pengajuan.index') }}">

            <div class="pg-search">
                <input type="search"
                       name="q"
                       value="{{ request('q') }}"
                       maxlength="150"
                       class="sa-input"
                       placeholder="Cari nama, NIM, atau perguruan tinggi..."
                       aria-label="Cari mahasiswa">
            </div>

            <select name="status"
                    class="sa-select"
                    aria-label="Filter status pengajuan">

                <option value="">Semua Status</option>

                @foreach($statusLabels as $status => $label)

                    <option value="{{ $status }}"
                        @selected(request('status') === $status)>

                        {{ $label }}

                    </option>

                @endforeach

            </select>

            <button type="submit"
                    class="sa-btn sa-btn-primary">
                <i class="bi bi-search"></i>
                Cari
            </button>

            <a href="{{ route('admin.pengajuan.index') }}"
               class="sa-btn sa-btn-light">
                <i class="bi bi-arrow-clockwise"></i>
                Reset
            </a>

        </form>

        {{-- TABEL --}}

        <div class="sa-table-wrap">

            <table class="sa-table sa-table-ringkas pg-table">

                <thead>
                    <tr>
                        <th class="pg-no">No</th>
                        <th>Mahasiswa</th>
                        <th>Periode Magang</th>
                        <th>Dokumen</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($daftar as $p)

                        @php
                            $mhs = $p->user?->mahasiswa;

                            $nama = $mhs?->nama
                                ?: ($p->user?->name ?? 'Mahasiswa');

                            $inisial = collect(
                                preg_split('/\s+/', trim($nama))
                            )
                                ->filter()
                                ->take(2)
                                ->map(fn ($kata) =>
                                    mb_strtoupper(mb_substr($kata, 0, 1))
                                )
                                ->implode('');

                            $berkas = $dokumenMap->get($p->id);

                            $jumlah = $berkas
                                ->where('tersedia', true)->count();

                            $drive = $berkas
                                ->where('drive', true)->count();

                            $pdf = $berkas
                                ->where('pdf', true)->count();

                            $sumber = match (true) {
                                $drive > 0 && $pdf > 0 =>
                                    'Google Drive & PDF',
                                $drive > 0 => 'Google Drive',
                                $pdf > 0 => 'Arsip PDF',
                                default => 'Belum tersedia',
                            };

                            $statusClass = isset($statusLabels[$p->status])
                                ? $p->status
                                : 'default';
                        @endphp

                        <tr>

                            <td class="pg-no">{{ $daftar->firstItem() + $loop->index }}</td>

                            <td>
                                <div class="sa-student">

                                    <x-avatar class="sa-avatar" :mahasiswa="$mhs" :nama="$nama" />

                                    <div>
                                        <div class="sa-table-title">
                                            {{ $nama }}
                                        </div>

                                        <div class="sa-muted">
                                            NIM: {{ $mhs?->nim ?: '—' }}
                                        </div>

                                        <div class="sa-muted">
                                            {{ $mhs?->perguruan_tinggi ?: '—' }}
                                        </div>

                                        <div class="sa-muted">
                                            {{ $mhs?->program_studi ?: '—' }}
                                        </div>
                                    </div>

                                </div>
                            </td>

                            <td>
                                <div class="sa-table-title">
                                    {{ $tanggal($p->periode_mulai) }}
                                </div>

                                <div class="sa-muted">
                                    s/d {{ $tanggal($p->periode_selesai) }}
                                </div>

                                @if($p->durasi_bulan)
                                    <div class="sa-muted">
                                        {{ $p->durasi_bulan }} bulan
                                    </div>
                                @endif
                            </td>

                            <td>
                                <span class="sa-badge
                                    {{ $jumlah === 3
                                        ? 'sa-status-diterima'
                                        : 'sa-status-diproses' }}">

                                    {{ $jumlah }}/3 Dokumen

                                </span>

                                <div class="sa-muted"
                                     style="margin-top:6px">
                                    {{ $sumber }}
                                </div>
                            </td>

                            <td>
                                <span class="sa-badge sa-status-{{ $statusClass }}">
                                    {{ $statusLabels[$p->status] ?? 'Tidak diketahui' }}
                                </span>
                            </td>

                            <td>
                                <div class="sa-actions">

                                    {{-- Satu tombol per baris: Periksa Berkas selama menunggu keputusan;
                                         setelah diterima/ditolak, tombol di posisi yang sama berganti menjadi Detail. --}}
                                    @if(in_array($p->status, ['diproses', 'diverifikasi'], true))
                                        <button type="button"
                                                class="sa-btn sa-btn-primary sa-btn-small"
                                                data-pg-open="pg-dok-{{ $p->id }}">

                                            <i class="bi bi-folder2-open"></i>
                                            Periksa Berkas

                                        </button>
                                    @else
                                        <a href="{{ route('admin.pengajuan.show', $p) }}"
                                           class="sa-btn sa-btn-light sa-btn-small">

                                            <i class="bi bi-eye"></i>
                                            Detail

                                        </a>
                                    @endif

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6">
                                <div class="sa-empty">
                                    <i class="bi bi-inbox"></i>
                                    Tidak ada pengajuan yang ditemukan.
                                </div>
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- PAGINATION --}}

        <div class="pg-footer">

            <span>
                Menampilkan
                {{ $daftar->firstItem() ?? 0 }}
                -
                {{ $daftar->lastItem() ?? 0 }}
                dari {{ $daftar->total() }} pengajuan.
            </span>

            @if($daftar->hasPages())

                <nav class="pg-pagination"
                     aria-label="Halaman pengajuan">

                    @unless($daftar->onFirstPage())

                        <a class="pg-page-number"
                           href="{{ $daftar->previousPageUrl() }}"
                           aria-label="Halaman sebelumnya">
                            <i class="bi bi-chevron-left"></i>
                        </a>

                    @endunless

                    @for(
                        $page = max(1, $daftar->currentPage() - 2);
                        $page <= min($daftar->lastPage(), $daftar->currentPage() + 2);
                        $page++
                    )

                        <a href="{{ $daftar->url($page) }}"
                           class="pg-page-number
                           {{ $page === $daftar->currentPage() ? 'active' : '' }}"
                           @if($page === $daftar->currentPage())
                               aria-current="page"
                           @endif>

                            {{ $page }}

                        </a>

                    @endfor

                    @if($daftar->hasMorePages())

                        <a class="pg-page-number"
                           href="{{ $daftar->nextPageUrl() }}"
                           aria-label="Halaman berikutnya">
                            <i class="bi bi-chevron-right"></i>
                        </a>

                    @endif

                </nav>

            @endif

        </div>

    </section>

    {{-- MODAL PER MAHASISWA --}}

    @foreach($daftar as $p)

        @php
            $dokumen = $dokumenMap->get($p->id);

            $lengkap = $dokumen
                ->where('tersedia', true)->count() === 3;

            $bisaDiproses = in_array(
                $p->status,
                ['diproses', 'diverifikasi'],
                true
            );

            $nama = $p->user?->mahasiswa?->nama
                ?: ($p->user?->name ?? 'Mahasiswa');

            $formTerimaAktif =
                old('_pg_modal') === 'pg-terima-'.$p->id;

            $formTolakAktif =
                old('_pg_modal') === 'pg-tolak-'.$p->id;
        @endphp

        {{-- MODAL PERIKSA BERKAS --}}

        <div class="sa-modal pg-modal"
             id="pg-dok-{{ $p->id }}"
             role="dialog"
             aria-modal="true"
             aria-hidden="true"
             aria-labelledby="pg-judul-{{ $p->id }}">

            <div class="sa-dialog sa-dialog-wide">

                <div class="sa-dialog-head">

                    <div>
                        <h3 id="pg-judul-{{ $p->id }}">
                            Periksa Berkas Pengajuan
                        </h3>

                        <p>
                            {{ $nama }}
                            · {{ $tanggal($p->created_at) }}
                            · <a href="{{ route('admin.pengajuan.show', $p) }}" style="color:var(--sa-primary);font-weight:700;text-decoration:none">
                                <i class="bi bi-eye"></i> Detail lengkap
                            </a>
                        </p>
                    </div>

                    <button type="button"
                            class="sa-close"
                            data-pg-close
                            aria-label="Tutup">
                        &times;
                    </button>

                </div>

                <div class="sa-dialog-body">

                    <div class="sa-alert
                        {{ $lengkap
                            ? 'sa-alert-info'
                            : 'sa-alert-error' }}">

                        <i class="bi bi-info-circle"></i>

                        @if($lengkap)
                            Seluruh dokumen tersedia.
                            Pastikan isi dan izin akses setiap dokumen
                            telah diperiksa sebelum memberikan keputusan.
                        @else
                            Dokumen belum lengkap.
                            Verifikasi dan penerimaan belum dapat dilakukan.
                        @endif

                    </div>

                    @foreach($dokumen as $d)

                        <div class="pg-doc">

                            <div class="sa-student">

                                <div class="sa-avatar">
                                    <i class="bi {{ $d['icon'] }}"
                                       style="font-size:19px"></i>
                                </div>

                                <div>
                                    <div class="pg-doc-name">
                                        {{ $d['judul'] }}
                                    </div>

                                    <div class="sa-muted"
                                         style="color:{{ $d['tersedia'] ? '#059669' : '#b45309' }}">

                                        {{ $d['status'] }}

                                    </div>
                                </div>

                            </div>

                            <input type="text"
                                   class="sa-input pg-doc-url"
                                   value="{{ $d['informasi'] }}"
                                   aria-label="Informasi {{ $d['judul'] }}"
                                   readonly>

                            <div class="pg-doc-actions">

                                <button type="button"
                                        class="sa-btn sa-btn-light sa-btn-small"

                                        @if($d['drive'])
                                            data-pg-copy="{{ $d['link'] }}"
                                        @else
                                            disabled
                                            title="Tidak memiliki link Google Drive"
                                        @endif>

                                    <i class="bi bi-copy"></i>
                                    Salin Link

                                </button>

                                @if($d['tersedia'])

                                    <a href="{{ route('admin.pengajuan.dokumen', [$p, $d['jenis']]) }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="sa-btn sa-btn-primary sa-btn-small">

                                        <i class="bi bi-box-arrow-up-right"></i>
                                        Buka Dokumen

                                    </a>

                                @else

                                    <button type="button"
                                            class="sa-btn sa-btn-primary sa-btn-small"
                                            disabled>

                                        <i class="bi bi-box-arrow-up-right"></i>
                                        Buka Dokumen

                                    </button>

                                @endif

                            </div>

                        </div>

                    @endforeach

                    @foreach([
                        'Tujuan Magang' =>
                            $p->tujuan_magang ?: $p->motivasi,
                        ($p->status === 'ditolak' ? 'Alasan Penolakan' : 'Catatan Admin') =>
                            $p->catatan_admin_tampil,
                    ] as $label => $isi)

                        @if(filled($isi))

                            <div class="pg-note">
                                <strong>{{ $label }}</strong>
                                <div class="pg-note-content">{{ $isi }}</div>
                            </div>

                        @endif

                    @endforeach

                </div>

                <div class="sa-dialog-footer">

                    @if($bisaDiproses)

                        {{-- Keputusan langsung: Terima atau Tolak. --}}
                        <button type="button"
                                class="sa-btn sa-btn-primary"
                                data-pg-open="pg-terima-{{ $p->id }}"
                                @disabled(!$lengkap)>

                            <i class="bi bi-check-lg"></i>
                            Terima

                        </button>

                        <button type="button"
                                class="sa-btn sa-btn-danger"
                                data-pg-open="pg-tolak-{{ $p->id }}">

                            <i class="bi bi-x-circle"></i>
                            Tolak

                        </button>

                    @endif

                    <button type="button"
                            class="sa-btn sa-btn-light"
                            data-pg-close>
                        Tutup
                    </button>

                </div>

            </div>

        </div>

        @if($bisaDiproses)

            {{-- MODAL TERIMA --}}

            <div class="sa-modal pg-modal"
                 id="pg-terima-{{ $p->id }}"
                 role="dialog"
                 aria-modal="true"
                 aria-hidden="true"
                 aria-label="Terima pengajuan">

                <div class="sa-dialog">

                    <form method="POST"
                          action="{{ route('admin.pengajuan.terima', $p) }}">

                        @csrf

                        <input type="hidden"
                               name="_pg_modal"
                               value="pg-terima-{{ $p->id }}">

                        <div class="sa-dialog-head">

                            <div>
                                <h3>Terima Pengajuan</h3>
                                <p>{{ $nama }} · Tentukan penempatan</p>
                            </div>

                            <button type="button"
                                    class="sa-close"
                                    data-pg-close
                                    aria-label="Tutup">
                                &times;
                            </button>

                        </div>

                        <div class="sa-dialog-body">

                            @if($formTerimaAktif && $errors->any())

                                <div class="sa-alert sa-alert-error">
                                    @foreach($errors->all() as $error)
                                        <div>{{ $error }}</div>
                                    @endforeach
                                </div>

                            @endif

                            @if(!$lengkap)
                                <div class="sa-alert sa-alert-error">
                                    Dokumen mahasiswa belum lengkap.
                                </div>
                            @endif

                            @if($timKerjas->isEmpty() || $pembimbings->isEmpty())
                                <div class="sa-alert sa-alert-error">
                                    Lengkapi master tim kerja dan
                                    pembimbing terlebih dahulu.
                                </div>
                            @endif

                            <div class="sa-field">

                                <label class="sa-label"
                                       for="pg-tim-{{ $p->id }}">
                                    Tim Kerja
                                    <span class="sa-required">*</span>
                                </label>

                                <select name="tim_kerja_id"
                                        id="pg-tim-{{ $p->id }}"
                                        class="sa-select"
                                        data-pg-team
                                        required>

                                    <option value="">Pilih Tim Kerja</option>

                                    @foreach($timKerjas as $tim)

                                        <option value="{{ $tim->id }}"
                                                data-jobdesk="{{ $tim->jobdesk ?? '' }}"
                                                @selected(
                                                    (string) ($formTerimaAktif
                                                        ? old('tim_kerja_id')
                                                        : $p->tim_kerja_id)
                                                    === (string) $tim->id
                                                )>

                                            {{ $tim->nama }}

                                        </option>

                                    @endforeach

                                </select>

                            </div>

                            <div class="sa-field">

                                <label class="sa-label"
                                       for="pg-pb-{{ $p->id }}">
                                    Pembimbing Lapangan
                                    <span class="sa-required">*</span>
                                </label>

                                <select name="pembimbing_id"
                                        id="pg-pb-{{ $p->id }}"
                                        class="sa-select"
                                        required>

                                    <option value="">Pilih Pembimbing</option>

                                    @foreach($pembimbings as $pb)

                                        <option value="{{ $pb->id }}"
                                                @selected(
                                                    (string) ($formTerimaAktif
                                                        ? old('pembimbing_id')
                                                        : $p->pembimbing_id)
                                                    === (string) $pb->id
                                                )>
                                            {{ $pb->nama }}
                                        </option>

                                    @endforeach

                                </select>

                                <p class="pg-field-hint">
                                    Pembimbing dapat dipilih lintas tim kerja.
                                </p>

                            </div>

                            <div class="sa-field">

                                <label class="sa-label"
                                       for="pg-jobdesk-{{ $p->id }}">
                                    Jobdesk Magang
                                    <span class="sa-required">*</span>
                                </label>

                                <textarea name="jobdesk"
                                          id="pg-jobdesk-{{ $p->id }}"
                                          class="sa-textarea"
                                          data-pg-jobdesk
                                          maxlength="2000"
                                          required>{{ $formTerimaAktif
                                    ? old('jobdesk')
                                    : ($p->jobdesk ?: $p->timKerja?->jobdesk) }}</textarea>

                                <p class="pg-field-hint">
                                    Terisi otomatis berdasarkan tim kerja
                                    dan dapat disesuaikan.
                                </p>

                            </div>

                        </div>

                        <div class="sa-dialog-footer">

                            <button type="button"
                                    class="sa-btn sa-btn-light"
                                    data-pg-open="pg-dok-{{ $p->id }}">
                                Kembali
                            </button>

                            <button type="submit"
                                    class="sa-btn sa-btn-primary"
                                    @disabled(
                                        !$lengkap
                                        || $timKerjas->isEmpty()
                                        || $pembimbings->isEmpty()
                                    )>

                                <i class="bi bi-check-circle"></i>
                                Terima Pengajuan

                            </button>

                        </div>

                    </form>

                </div>

            </div>

            {{-- MODAL TOLAK --}}

            <div class="sa-modal pg-modal"
                 id="pg-tolak-{{ $p->id }}"
                 role="dialog"
                 aria-modal="true"
                 aria-hidden="true"
                 aria-label="Tolak pengajuan">

                <div class="sa-dialog">

                    <form method="POST"
                          action="{{ route('admin.pengajuan.tolak', $p) }}">

                        @csrf

                        <input type="hidden"
                               name="_pg_modal"
                               value="pg-tolak-{{ $p->id }}">

                        <div class="sa-dialog-head">

                            <div>
                                <h3>Tolak Pengajuan</h3>
                                <p>{{ $nama }}</p>
                            </div>

                            <button type="button"
                                    class="sa-close"
                                    data-pg-close
                                    aria-label="Tutup">
                                &times;
                            </button>

                        </div>

                        <div class="sa-dialog-body">

                            @if($formTolakAktif && $errors->any())

                                <div class="sa-alert sa-alert-error">
                                    @foreach($errors->all() as $error)
                                        <div>{{ $error }}</div>
                                    @endforeach
                                </div>

                            @endif

                            <label class="sa-label"
                                   for="pg-alasan-{{ $p->id }}">

                                Alasan Penolakan
                                <span class="sa-required">*</span>

                            </label>

                            <textarea name="catatan_admin"
                                      id="pg-alasan-{{ $p->id }}"
                                      class="sa-textarea"
                                      minlength="5"
                                      maxlength="1000"
                                      required
                                      placeholder="Tuliskan alasan penolakan...">{{ $formTolakAktif ? old('catatan_admin') : '' }}</textarea>

                            <p class="pg-field-hint">
                                Minimal 5 karakter.
                                Alasan akan ditampilkan kepada mahasiswa.
                            </p>

                        </div>

                        <div class="sa-dialog-footer">

                            <button type="button"
                                    class="sa-btn sa-btn-light"
                                    data-pg-open="pg-dok-{{ $p->id }}">
                                Kembali
                            </button>

                            <button type="submit"
                                    class="sa-btn sa-btn-danger">

                                <i class="bi bi-x-circle"></i>
                                Tolak Pengajuan

                            </button>

                        </div>

                    </form>

                </div>

            </div>

        @endif

    @endforeach

    {{-- NOTIFIKASI COPY --}}

    <div id="pgToast"
         class="pg-toast sa-alert sa-alert-success"
         role="status"
         aria-live="polite"
         hidden>
    </div>

</div>

<script>
(function () {

    'use strict';

    const modals = document.querySelectorAll('.pg-modal');

    let triggerTerakhir = null;
    let toastTimer = null;

    function tutupModal(restoreFocus = true) {

        modals.forEach(modal => {

            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');

        });

        document.body.classList.remove('pg-modal-open');

        if (restoreFocus) {

            triggerTerakhir?.focus();
            triggerTerakhir = null;

        }
    }

    function bukaModal(id, trigger = null) {

        const modal = document.getElementById(id);

        if (!modal) return;

        tutupModal(false);

        if (trigger && !trigger.closest('.pg-modal')) {

            triggerTerakhir = trigger;

        }

        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');

        document.body.classList.add('pg-modal-open');

        const first = modal.querySelector(
            'select:not(:disabled), textarea:not(:disabled)'
        ) || modal.querySelector('[data-pg-close]');

        first?.focus();
    }

    document.querySelectorAll('[data-pg-open]')
        .forEach(button => {

            button.addEventListener('click', () => {

                if (!button.disabled) {

                    bukaModal(
                        button.dataset.pgOpen,
                        button
                    );

                }

            });

        });

    document.querySelectorAll('[data-pg-close]')
        .forEach(button => {

            button.addEventListener('click', () => {

                tutupModal();

            });

        });

    modals.forEach(modal => {

        modal.addEventListener('click', event => {

            if (event.target === modal) {

                tutupModal();

            }

        });

    });

    document.addEventListener('keydown', event => {

        const aktif = document.querySelector(
            '.pg-modal.is-open'
        );

        if (!aktif) return;

        if (event.key === 'Escape') {

            tutupModal();
            return;

        }

        if (event.key !== 'Tab') return;

        const focusable = Array.from(
            aktif.querySelectorAll(
                'a[href], button:not(:disabled), input:not(:disabled):not([type="hidden"]), select:not(:disabled), textarea:not(:disabled)'
            )
        ).filter(el => el.getClientRects().length > 0);

        if (!focusable.length) return;

        const first = focusable[0];
        const last = focusable[focusable.length - 1];

        if (!aktif.contains(document.activeElement)) {

            event.preventDefault();
            first.focus();

        } else if (
            event.shiftKey
            && document.activeElement === first
        ) {

            event.preventDefault();
            last.focus();

        } else if (
            !event.shiftKey
            && document.activeElement === last
        ) {

            event.preventDefault();
            first.focus();

        }
    });

    // Jobdesk otomatis.

    document.querySelectorAll('[data-pg-team]')
        .forEach(select => {

            select.addEventListener('change', () => {

                const jobdesk = select.closest('form')
                    ?.querySelector('[data-pg-jobdesk]');

                if (jobdesk) {

                    jobdesk.value =
                        select.selectedOptions[0]?.dataset.jobdesk
                        || '';

                }

            });

        });

    // Notifikasi.

    function tampilkanToast(message, success = true) {

        const toast = document.getElementById('pgToast');

        if (!toast) return;

        clearTimeout(toastTimer);

        toast.textContent = message;

        toast.classList.toggle(
            'sa-alert-success',
            success
        );

        toast.classList.toggle(
            'sa-alert-error',
            !success
        );

        toast.hidden = false;

        toastTimer = setTimeout(() => {

            toast.hidden = true;

        }, 3000);

    }

    // Salin link Google Drive.

    async function salinText(value) {

        if (navigator.clipboard && window.isSecureContext) {

            try {

                await navigator.clipboard.writeText(value);

                return true;

            } catch (_) {}

        }

        const previousFocus = document.activeElement;

        const input = document.createElement('textarea');

        input.value = value;
        input.setAttribute('readonly', '');
        input.style.position = 'fixed';
        input.style.left = '-9999px';

        document.body.appendChild(input);

        input.select();
        input.setSelectionRange(0, value.length);

        let berhasil = false;

        try {

            berhasil = document.execCommand('copy');

        } catch (_) {

            berhasil = false;

        } finally {

            input.remove();
            previousFocus?.focus();

        }

        return berhasil;
    }

    document.querySelectorAll('[data-pg-copy]')
        .forEach(button => {

            button.addEventListener('click', async () => {

                const value = button.dataset.pgCopy;

                if (!value) return;

                const berhasil = await salinText(value);

                tampilkanToast(
                    berhasil
                        ? 'Link Google Drive berhasil disalin.'
                        : 'Gagal menyalin. Silakan salin secara manual.',
                    berhasil
                );

            });

        });

    // Buka kembali modal ketika validasi gagal.

    const adaError = @json($errors->any());

    const modalLama = @json(old('_pg_modal'));

    if (adaError && modalLama) {

        bukaModal(modalLama);

    }

})();
</script>

@endsection
