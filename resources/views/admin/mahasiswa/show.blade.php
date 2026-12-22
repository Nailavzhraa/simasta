
@extends('layouts.admin')

@section('title', 'Detail Mahasiswa - SIMASTA')
@section('page-title', 'Detail Mahasiswa')

@section('content')

@php
    /*
    |--------------------------------------------------------------------------
    | FORMAT TANGGAL
    |--------------------------------------------------------------------------
    */

    $tanggal = fn ($nilai) => $nilai
        ? \Illuminate\Support\Carbon::parse($nilai)
            ->locale('id')
            ->translatedFormat('d M Y')
        : '—';

    /*
    |--------------------------------------------------------------------------
    | INISIAL MAHASISWA
    |--------------------------------------------------------------------------
    */

    $inisial = collect(
        preg_split('/\s+/', trim($mahasiswa->nama ?: 'M'))
    )
        ->filter()
        ->take(2)
        ->map(fn ($kata) =>
            mb_strtoupper(mb_substr($kata, 0, 1))
        )
        ->implode('');

    /*
    |--------------------------------------------------------------------------
    | DATA PENGAJUAN TERAKHIR
    |--------------------------------------------------------------------------
    */

    $p = $pengajuanTerakhir;

    $sudahMengajukan = $p !== null;

    $diterima = $p?->status === 'diterima';

    $aktifMagang = $diterima
        && $p?->status_pelaksanaan === 'berlangsung';

    $selesaiMagang = $diterima
        && $p?->status_pelaksanaan === 'selesai';

    $ditolak = $p?->status === 'ditolak';

    $perluRevisi = $p?->status === 'perlu_revisi';

    /*
    |--------------------------------------------------------------------------
    | LABEL STATUS PENGAJUAN
    |--------------------------------------------------------------------------
    */

    $labelPengajuan = [
        'diproses' => 'Menunggu Verifikasi',
        'diverifikasi' => 'Diverifikasi',
        'perlu_revisi' => 'Perlu Revisi',
        'diterima' => 'Diterima',
        'ditolak' => 'Ditolak',
    ];

    $labelPelaksanaan = [
        'belum_mulai' => 'Belum Mulai',
        'berlangsung' => 'Aktif Magang',
        'selesai' => 'Selesai Magang',
    ];

    /*
    |--------------------------------------------------------------------------
    | WARNA STATUS
    |--------------------------------------------------------------------------
    */

    $statusClass = in_array($status, [
        'diproses',
        'diverifikasi',
        'perlu_revisi',
        'belum_mulai',
        'berlangsung',
        'selesai',
        'diterima',
        'ditolak',
    ], true) ? $status : 'default';

    /*
    |--------------------------------------------------------------------------
    | INFORMASI DINAMIS BERDASARKAN STATUS
    |--------------------------------------------------------------------------
    */

    $statusInfo = match ($status) {

        'belum' => [
            'icon' => 'bi-inbox',
            'class' => 'neutral',
            'title' => 'Belum Mengajukan Magang',
            'description' =>
                'Mahasiswa sudah terdaftar di SIMASTA, '
                . 'tetapi belum mengirim pengajuan magang.',
        ],

        'diproses' => [
            'icon' => 'bi-hourglass-split',
            'class' => 'warning',
            'title' => 'Menunggu Verifikasi',
            'description' =>
                'Pengajuan telah dikirim dan menunggu '
                . 'pemeriksaan dokumen oleh Admin.',
        ],

        'diverifikasi' => [
            'icon' => 'bi-clipboard-check',
            'class' => 'info',
            'title' => 'Pengajuan Diverifikasi',
            'description' =>
                'Dokumen telah diverifikasi dan pengajuan '
                . 'menunggu keputusan penerimaan.',
        ],

        'perlu_revisi' => [
            'icon' => 'bi-pencil-square',
            'class' => 'warning',
            'title' => 'Pengajuan Perlu Revisi',
            'description' =>
                'Pengajuan membutuhkan perbaikan '
                . 'sesuai catatan Admin.',
        ],

        'belum_mulai' => [
            'icon' => 'bi-calendar-event',
            'class' => 'warning',
            'title' => 'Diterima - Belum Mulai',
            'description' =>
                'Mahasiswa telah diterima dan menunggu '
                . 'dimulainya pelaksanaan magang.',
        ],

        'berlangsung' => [
            'icon' => 'bi-briefcase',
            'class' => 'info',
            'title' => 'Aktif Magang',
            'description' =>
                'Mahasiswa sedang melaksanakan '
                . 'kegiatan magang di BPS Kota Batu.',
        ],

        'selesai' => [
            'icon' => 'bi-check-circle',
            'class' => 'success',
            'title' => 'Selesai Magang',
            'description' =>
                'Mahasiswa telah menyelesaikan '
                . 'pelaksanaan magang.',
        ],

        'diterima' => [
            'icon' => 'bi-check-circle',
            'class' => 'success',
            'title' => 'Pengajuan Diterima',
            'description' =>
                'Mahasiswa telah diterima. '
                . 'Periksa kembali informasi pelaksanaan magang.',
        ],

        'ditolak' => [
            'icon' => 'bi-x-circle',
            'class' => 'danger',
            'title' => 'Pengajuan Ditolak',
            'description' =>
                'Pengajuan magang tidak disetujui oleh Admin.',
        ],

        default => [
            'icon' => 'bi-info-circle',
            'class' => 'neutral',
            'title' => 'Informasi Status Magang',
            'description' =>
                'Status pelaksanaan belum dapat diidentifikasi.',
        ],
    };

    /*
    |--------------------------------------------------------------------------
    | INFORMASI IDENTITAS
    |--------------------------------------------------------------------------
    */

    $identitas = [
        'Nama Lengkap' => $mahasiswa->nama,
        'NIM' => $mahasiswa->nim,
        'Jenis Kelamin' => $mahasiswa->jenis_kelamin,
        'Email' => $mahasiswa->email,
        'Nomor Telepon' => $mahasiswa->no_telepon ?: $mahasiswa->no_wa,
        'Tanggal Terdaftar' =>
            $tanggal($mahasiswa->created_at),
        'Terakhir Diperbarui' =>
            $tanggal($mahasiswa->updated_at),
    ];

    /*
    |--------------------------------------------------------------------------
    | INFORMASI AKADEMIK
    |--------------------------------------------------------------------------
    */

    $akademik = [
        'Perguruan Tinggi' =>
            $mahasiswa->perguruan_tinggi,

        'Program Studi' =>
            $mahasiswa->program_studi,

        'Semester' =>
            $mahasiswa->semester,

        'Tahun Angkatan' =>
            $mahasiswa->tahun_angkatan,

        'Dosen Pembimbing' =>
            $mahasiswa->dosen_pembimbing,

        'Kontak Dosen' =>
            $mahasiswa->no_telp_dosen
            ?: $mahasiswa->no_wa_dosen,

        'Alamat Universitas' =>
            collect([
                $mahasiswa->alamat_kampus,
                $mahasiswa->kelurahan_kampus
                    ? 'Kel. ' . $mahasiswa->kelurahan_kampus : null,
                $mahasiswa->kecamatan_kampus
                    ? 'Kec. ' . $mahasiswa->kecamatan_kampus : null,
            ])->filter()->implode(', '),
    ];

@endphp

<style>

    /* =====================================================
       DETAIL MAHASISWA - SIMASTA ADMIN
    ===================================================== */

    .ds-profile {
        display: flex;
        align-items: center;
        flex-wrap: wrap;

        gap: 18px;
    }

    .ds-profile .sa-avatar {
        width: 70px;
        height: 70px;

        border-radius: 15px;

        font-size: 24px;
    }

    .ds-profile-info {
        flex: 1;
        min-width: 0;
    }

    .ds-name {
        color: var(--sa-heading);

        font-size: 21px;
        font-weight: 700;

        line-height: 1.4;

        margin-bottom: 5px;

        overflow-wrap: anywhere;
    }

    .ds-profile-campus {
        color: var(--sa-muted);

        font-size: 12px;
        line-height: 1.7;

        overflow-wrap: anywhere;
    }

    .ds-profile-status {
        display: flex;
        align-items: center;
        flex-wrap: wrap;

        gap: 8px;

        margin-top: 12px;
    }

    /* =====================================================
       GRID INFORMASI
    ===================================================== */

    .ds-grid {
        display: grid;

        grid-template-columns:
            repeat(2, minmax(0, 1fr));

        gap: 20px 18px;
    }

    .ds-field {
        min-width: 0;
    }

    .ds-field small {
        display: block;

        color: var(--sa-muted);

        font-size: 12px;

        margin-bottom: 6px;

        line-height: 1.5;
    }

    .ds-field strong {
        display: block;

        color: var(--sa-text);

        font-size: 13px;
        font-weight: 600;

        line-height: 1.7;

        overflow-wrap: anywhere;
    }

    /* =====================================================
       INFORMASI STATUS
    ===================================================== */

    .ds-status-info {
        display: flex;

        align-items: flex-start;

        gap: 12px;

        padding: 16px;

        margin-bottom: 22px;

        border: 1px solid transparent;
        border-radius: 10px;
    }

    .ds-status-info i {
        font-size: 21px;

        flex-shrink: 0;

        margin-top: 1px;
    }

    .ds-status-info strong {
        display: block;

        font-size: 13px;
        font-weight: 700;

        margin-bottom: 5px;
    }

    .ds-status-info p {
        font-size: 12px;

        line-height: 1.7;

        margin: 0;
    }

    .ds-status-neutral {
        background: #f8fafc;
        border-color: #e2e8f0;
        color: #64748b;
    }

    .ds-status-info-blue {
        background: #eff6ff;
        border-color: #bfdbfe;
        color: #2563eb;
    }

    .ds-status-warning {
        background: #fff7ed;
        border-color: #fed7aa;
        color: #b45309;
    }

    .ds-status-success {
        background: #ecfdf5;
        border-color: #a7f3d0;
        color: #047857;
    }

    .ds-status-danger {
        background: #fef2f2;
        border-color: #fecaca;
        color: #b91c1c;
    }

    /* =====================================================
       CATATAN DAN JOBDESK
    ===================================================== */

    .ds-note {
        padding: 15px;

        background: #f8fafc;

        border: 1px solid var(--sa-border);
        border-radius: 9px;

        color: var(--sa-text);

        font-size: 13px;

        line-height: 1.8;

        white-space: pre-wrap;

        overflow-wrap: anywhere;
    }

    .ds-note-danger {
        background: #fef2f2;
        border-color: #fecaca;
        color: #991b1b;
    }

    .ds-note-warning {
        background: #fff7ed;
        border-color: #fed7aa;
        color: #92400e;
    }

    .ds-note-title {
        display: flex;
        align-items: center;

        gap: 7px;

        color: var(--sa-heading);

        font-size: 13px;
        font-weight: 700;

        margin-bottom: 10px;
    }

    .ds-divider {
        border: 0;

        border-top: 1px solid var(--sa-border);

        margin: 22px 0;
    }

    .ds-section-action {
        display: flex;

        align-items: center;
        justify-content: flex-end;

        flex-wrap: wrap;

        gap: 10px;

        margin-top: 22px;
    }

    /* =====================================================
       AKSES MODUL MAGANG
    ===================================================== */

    .ds-module-grid {
        display: grid;

        /* Satu kartu mengisi penuh, dua kartu berdampingan. */
        grid-template-columns:
            repeat(auto-fit, minmax(min(280px, 100%), 1fr));

        gap: 12px;
    }

    .ds-monitor-stats {
        display: grid;

        grid-template-columns:
            repeat(auto-fit, minmax(min(150px, 100%), 1fr));

        gap: 12px;
        margin-bottom: 12px;
    }

    .ds-monitor-stat {
        padding: 13px 16px;

        border: 1px solid var(--sa-border);
        border-radius: 11px;

        background: #f8fafc;
    }

    .ds-monitor-stat small {
        display: block;

        margin-bottom: 5px;

        color: var(--sa-muted);
        font-size: 11px;
    }

    .ds-monitor-stat strong {
        color: var(--sa-heading);
        font-size: 17px;
    }

    .ds-module-card {
        display: flex;

        align-items: center;

        gap: 13px;

        padding: 16px;

        border: 1px solid var(--sa-border);
        border-radius: 11px;

        background: #ffffff;

        color: var(--sa-text);

        transition: .2s ease;
    }

    .ds-module-card:hover {
        background: #f8fbff;
        border-color: #bfdbfe;
    }

    .ds-module-icon {
        width: 42px;
        height: 42px;

        display: grid;
        place-items: center;

        border-radius: 10px;

        flex-shrink: 0;

        background: #e8f0ff;
        color: #2563eb;

        font-size: 20px;
    }

    .ds-module-content {
        flex: 1;
        min-width: 0;
    }

    .ds-module-content strong {
        display: block;

        font-size: 13px;
        color: var(--sa-heading);

        margin-bottom: 5px;
    }

    .ds-module-content small {
        display: block;

        color: var(--sa-muted);

        font-size: 11px;
        line-height: 1.6;
    }

    .ds-module-arrow {
        color: #94a3b8;

        font-size: 12px;
    }

    /* =====================================================
       TABEL RIWAYAT
    ===================================================== */

    .ds-history-table {
        min-width: 650px;
    }

    .ds-history-count {
        padding: 7px 12px;

        border-radius: 20px;

        background: var(--sa-primary-soft);

        color: var(--sa-primary);

        font-size: 11px;
        font-weight: 700;
    }

    /* =====================================================
       RESPONSIVE
    ===================================================== */

    @media(max-width:650px) {

        .ds-grid {
            grid-template-columns: 1fr;
        }

        .ds-profile .sa-avatar {
            width: 56px;
            height: 56px;

            font-size: 20px;
        }

        .ds-name {
            font-size: 18px;
        }

        .ds-profile {
            gap: 13px;
        }

        .ds-section-action .sa-btn {
            width: 100%;
        }

        .ds-status-info {
            padding: 13px;
        }
    }

</style>

<div class="sa-page">

    {{-- =================================================
         HEADER HALAMAN
    ================================================= --}}

    <header class="sa-hero">

        <div>

            <h1>Detail Mahasiswa</h1>

            <p>
                Informasi identitas, akademik, penempatan,
                dan riwayat magang mahasiswa.
            </p>

        </div>

        <div class="sa-actions">

            <a href="{{ route('admin.mahasiswa.index') }}"
               class="sa-btn sa-btn-light">

                <i class="bi bi-arrow-left"></i>

                Kembali

            </a>

            <a href="{{ route('admin.mahasiswa.edit', $mahasiswa) }}"
               class="sa-btn sa-btn-primary">

                <i class="bi bi-pencil-square"></i>

                Edit Data

            </a>

        </div>

    </header>

    {{-- =================================================
         NOTIFIKASI
    ================================================= --}}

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

    {{-- =================================================
         PROFIL UTAMA MAHASISWA
    ================================================= --}}

    <section class="sa-panel">

        <div class="ds-profile">

            <x-avatar class="sa-avatar" :mahasiswa="$mahasiswa" :nama="$mahasiswa->nama" />

            <div class="ds-profile-info">

                <div class="ds-name">

                    {{ $mahasiswa->nama ?: 'Mahasiswa' }}

                </div>

                <div class="ds-profile-campus">

                    {{ $mahasiswa->perguruan_tinggi ?: '—' }}

                    ·

                    {{ $mahasiswa->program_studi ?: '—' }}

                </div>

                <div class="ds-profile-status">

                    {{-- STATUS MAGANG --}}

                    <span class="sa-badge sa-status-{{ $statusClass }}">

                        {{ $statusLabels[$status]
                            ?? 'Tidak diketahui' }}

                    </span>

                    {{-- STATUS AKUN --}}

                    <span class="sa-badge sa-status-default">

                        {{ $mahasiswa->user_id !== null
                            ? 'Akun Terhubung'
                            : 'Data Manual' }}

                    </span>

                </div>

            </div>

        </div>

    </section>

    {{-- =================================================
         IDENTITAS DAN INFORMASI AKADEMIK
    ================================================= --}}

    <div class="sa-grid-2 sa-grid-equal">

        {{-- IDENTITAS MAHASISWA --}}

        <section class="sa-panel">

            <div class="sa-panel-head">

                <div>

                    <h2>

                        <i class="bi bi-person-vcard"></i>

                        Identitas Mahasiswa

                    </h2>

                    <p class="sa-panel-description">

                        Informasi pribadi dan kontak mahasiswa.

                    </p>

                </div>

            </div>

            <div class="ds-grid">

                @foreach($identitas as $label => $value)

                    <div class="ds-field">

                        <small>

                            {{ $label }}

                        </small>

                        <strong>

                            {{ filled($value) ? $value : '—' }}

                        </strong>

                    </div>

                @endforeach

            </div>

        </section>

        {{-- INFORMASI AKADEMIK --}}

        <section class="sa-panel">

            <div class="sa-panel-head">

                <div>

                    <h2>

                        <i class="bi bi-mortarboard"></i>

                        Informasi Akademik

                    </h2>

                    <p class="sa-panel-description">

                        Informasi perguruan tinggi mahasiswa.

                    </p>

                </div>

            </div>

            <div class="ds-grid">

                @foreach($akademik as $label => $value)

                    <div class="ds-field">

                        <small>

                            {{ $label }}

                        </small>

                        <strong>

                            {{ filled($value) ? $value : '—' }}

                        </strong>

                    </div>

                @endforeach

            </div>

        </section>

    </div>

    {{-- =================================================
         INFORMASI PENGAJUAN MAGANG

         PANEL DINAMIS UNTUK SELURUH STATUS
    ================================================= --}}

    <section class="sa-panel">

        <div class="sa-panel-head">

            <div>

                <h2>

                    <i class="bi bi-clipboard-check"></i>

                    Informasi Pengajuan Magang

                </h2>

                <p class="sa-panel-description">

                    Informasi pengajuan magang terakhir mahasiswa.

                </p>

            </div>

        </div>

        @unless($sudahMengajukan)

        {{-- INFORMASI STATUS DINAMIS --}}

        <div class="ds-status-info
            {{ $statusInfo['class'] === 'info'
                ? 'ds-status-info-blue'
                : 'ds-status-'.$statusInfo['class'] }}">

            <i class="bi {{ $statusInfo['icon'] }}"></i>

            <div>

                <strong>

                    {{ $statusInfo['title'] }}

                </strong>

                <p>

                    {{ $statusInfo['description'] }}

                </p>

            </div>

        </div>

        @endunless

        {{-- =================================================
             KONDISI 1: BELUM MENGAJUKAN
        ================================================= --}}

        @if(!$sudahMengajukan)

            <div class="sa-empty">

                <i class="bi bi-inbox"></i>

                <strong>

                    Belum Ada Pengajuan Magang

                </strong>

                <p style="margin-top:6px">

                    Informasi periode dan penempatan akan
                    tersedia setelah mahasiswa mengajukan magang.

                </p>

            </div>

        @else

            {{-- =================================================
                 KONDISI 2: SUDAH MEMILIKI PENGAJUAN
            ================================================= --}}

            <div class="ds-grid">

                @foreach([

                    'Instansi Tujuan' =>
                        'BPS Kota Batu',

                    'Tanggal Pengajuan' =>
                        $tanggal($p->created_at),

                    'Tanggal Mulai Magang' =>
                        $tanggal($p->periode_mulai),

                    'Tanggal Selesai Magang' =>
                        $tanggal($p->periode_selesai),

                    'Durasi Magang' =>
                        $p->durasi_bulan
                            ? $p->durasi_bulan.' bulan'
                            : '—',

                ] as $label => $value)

                    <div class="ds-field">

                        <small>

                            {{ $label }}

                        </small>

                        <strong>

                            {{ filled($value) ? $value : '—' }}

                        </strong>

                    </div>

                @endforeach

            </div>

            {{-- =================================================
                 TUJUAN MAGANG
            ================================================= --}}

            @if(filled($p->tujuan_magang ?: $p->motivasi))

                <hr class="ds-divider">

                <div class="ds-note-title">

                    Tujuan Magang

                </div>

                <div class="ds-note">{{ $p->tujuan_magang ?: $p->motivasi }}</div>

            @endif

        @endif

    </section>

    {{-- =================================================
         STATUS & KEPUTUSAN

         DIPISAH DARI DATA YANG DIAJUKAN MAHASISWA
    ================================================= --}}

    @if($sudahMengajukan)

        <section class="sa-panel">

            <div class="sa-panel-head">

                <div>

                    <h2>

                        <i class="bi bi-check2-square"></i>

                        Status & Keputusan

                    </h2>

                    <p class="sa-panel-description">

                        Hasil keputusan Admin atas pengajuan magang mahasiswa.

                    </p>

                </div>

                <span class="sa-badge sa-status-{{ $p->status }}">

                    {{ $labelPengajuan[$p->status] ?? 'Tidak diketahui' }}

                </span>

            </div>

        {{-- INFORMASI STATUS DINAMIS --}}

        <div class="ds-status-info
            {{ $statusInfo['class'] === 'info'
                ? 'ds-status-info-blue'
                : 'ds-status-'.$statusInfo['class'] }}">

            <i class="bi {{ $statusInfo['icon'] }}"></i>

            <div>

                <strong>

                    {{ $statusInfo['title'] }}

                </strong>

                <p>

                    {{ $statusInfo['description'] }}

                </p>

            </div>

        </div>

            {{-- =================================================
                 KONDISI DITOLAK
            ================================================= --}}

            @if($ditolak)

                <hr class="ds-divider">

                <div class="ds-note-title"
                     style="color:#b91c1c">

                    <i class="bi bi-exclamation-circle"></i>

                    Alasan Penolakan

                </div>

                <div class="ds-note ds-note-danger">{{ $p->catatan_admin ?: 'Tidak ada catatan penolakan yang tercatat.' }}</div>

            {{-- =================================================
                 KONDISI PERLU REVISI
            ================================================= --}}

            @elseif($perluRevisi)

                <hr class="ds-divider">

                <div class="ds-note-title"
                     style="color:#b45309">

                    <i class="bi bi-pencil-square"></i>

                    Catatan Revisi

                </div>

                <div class="ds-note ds-note-warning">{{ $p->catatan_admin ?: 'Belum ada catatan revisi yang tercatat.' }}</div>

            {{-- =================================================
                 CATATAN ADMIN STATUS LAIN
            ================================================= --}}

            @elseif(filled($p->catatan_admin_tampil))

                <hr class="ds-divider">

                <div class="ds-note-title">

                    Catatan Admin

                </div>

                <div class="ds-note">{{ $p->catatan_admin_tampil }}</div>

            @endif

            {{-- =================================================
                 AKSES DETAIL PENGAJUAN
            ================================================= --}}

            <div class="ds-section-action">

                <a href="{{ route('admin.pengajuan.show', $p) }}"

                   class="sa-btn
                   {{ in_array(
                        $p->status,
                        ['diproses', 'diverifikasi'],
                        true
                   )
                        ? 'sa-btn-primary'
                        : 'sa-btn-soft' }}">

                    <i class="bi bi-clipboard-check"></i>

                    {{ in_array(
                        $p->status,
                        ['diproses', 'diverifikasi'],
                        true
                    )
                        ? 'Periksa Pengajuan'
                        : 'Detail Pengajuan' }}

                </a>

            </div>

        </section>

    @endif

    {{-- =================================================
         INFORMASI PENEMPATAN

         HANYA TAMPIL APABILA PENGAJUAN DITERIMA
    ================================================= --}}

    @if($diterima)

        <section class="sa-panel">

            <div class="sa-panel-head">

                <div>

                    <h2>

                        <i class="bi bi-diagram-3"></i>

                        Informasi Penempatan Magang

                    </h2>

                    <p class="sa-panel-description">

                        Informasi tim kerja, pembimbing,
                        dan pelaksanaan magang mahasiswa.

                    </p>

                </div>

                <a href="{{ route('admin.penempatan.index', [
                    'q' => $mahasiswa->nama
                ]) }}"

                   class="sa-btn sa-btn-primary sa-btn-small">

                    <i class="bi bi-briefcase"></i>

                    Lihat Penempatan

                </a>

            </div>

            <div class="ds-grid">

                @foreach([

                    'Tim Kerja' =>
                        $p->timKerja?->nama
                        ?: ($p->bidang ?: 'Belum ditentukan'),

                    'Pembimbing Lapangan' =>
                        $p->pembimbingRef?->nama
                        ?: (
                            $p->pembimbing
                            ?: 'Belum ditentukan'
                        ),

                    'Status Pelaksanaan' =>
                        $labelPelaksanaan[
                            $p->status_pelaksanaan
                        ] ?? 'Belum diketahui',

                ] as $label => $value)

                    <div class="ds-field">

                        <small>

                            {{ $label }}

                        </small>

                        <strong>

                            {{ $value }}

                        </strong>

                    </div>

                @endforeach

            </div>

            {{-- JOBDESK --}}

            <hr class="ds-divider">

            <div class="ds-note-title">

                Jobdesk Magang

            </div>

            <div class="ds-note">{{ $p->jobdesk ?: 'Jobdesk belum ditentukan.' }}</div>

        </section>

    @endif

    {{-- =================================================
         MONITORING MAGANG

         TAMPIL KETIKA MAGANG AKTIF ATAU SELESAI
    ================================================= --}}

    @if($aktifMagang || $selesaiMagang)

        <section class="sa-panel">

            <div class="sa-panel-head">

                <div>

                    <h2>

                        <i class="bi {{ $selesaiMagang
                            ? 'bi-award'
                            : 'bi-journal-text' }}"></i>

                        {{ $selesaiMagang
                            ? 'Administrasi Akhir Magang'
                            : 'Monitoring Magang' }}

                    </h2>

                    <p class="sa-panel-description">

                        {{ $selesaiMagang
                            ? 'Akses monitoring dan administrasi akhir magang.'
                            : 'Ringkasan logbook kegiatan mahasiswa ini.' }}

                    </p>

                </div>

            </div>

            @php
                $logbookDisetujui = $p->logbooks()->where('status', \App\Models\Logbook::DISETUJUI)->count();
                $logbookDitolak = $p->logbooks()->where('status', \App\Models\Logbook::DITOLAK)->count();
                $logbookTerakhir = $p->logbooks()->max('tanggal');
            @endphp

            <div class="ds-monitor-stats">

                <div class="ds-monitor-stat">
                    <small>Logbook Disetujui</small>
                    <strong>{{ $logbookDisetujui }}</strong>
                </div>

                <div class="ds-monitor-stat">
                    <small>Logbook Ditolak</small>
                    <strong>{{ $logbookDitolak }}</strong>
                </div>

                <div class="ds-monitor-stat">
                    <small>Kegiatan Terakhir</small>
                    <strong>{{ $logbookTerakhir ? $tanggal($logbookTerakhir) : 'Belum ada' }}</strong>
                </div>

            </div>

            <div class="ds-module-grid">

                {{-- MONITORING LOGBOOK --}}

                @if(\Illuminate\Support\Facades\Route::has('admin.logbook.show'))

                    <a href="{{ route('admin.logbook.show', ['user' => $p->user_id, 'pengajuan_id' => $p->id]) }}"
                       class="ds-module-card">

                        <div class="ds-module-icon">

                            <i class="bi bi-journal-text"></i>

                        </div>

                        <div class="ds-module-content">

                            <strong>

                                Lihat Logbook Mahasiswa

                            </strong>

                            <small>

                                Buka seluruh logbook dan
                                kehadiran {{ $mahasiswa->nama }}.

                            </small>

                        </div>

                        <i class="bi bi-chevron-right ds-module-arrow"></i>

                    </a>

                @endif

                {{-- PENILAIAN DAN SERTIFIKAT --}}

                @if(
                    $selesaiMagang
                    && \Illuminate\Support\Facades\Route::has(
                        'admin.penilaian.index'
                    )
                )

                    <a href="{{ route('admin.penilaian.index', ['q' => $mahasiswa->nama]) }}"
                       class="ds-module-card">

                        <div class="ds-module-icon"
                             style="
                                background:#ecfdf5;
                                color:#059669;
                             ">

                            <i class="bi bi-award"></i>

                        </div>

                        <div class="ds-module-content">

                            <strong>

                                Penilaian & Sertifikat

                            </strong>

                            <small>

                                Buka modul penilaian
                                dan dokumen akhir magang.

                            </small>

                        </div>

                        <i class="bi bi-chevron-right ds-module-arrow"></i>

                    </a>

                @endif

            </div>

        </section>

    @endif

    {{-- =================================================
         RIWAYAT PENGAJUAN MAGANG
    ================================================= --}}

    <section class="sa-panel">

        <div class="sa-panel-head">

            <div>

                <h2>

                    <i class="bi bi-clock-history"></i>

                    Riwayat Pengajuan Magang

                </h2>

                <p class="sa-panel-description">

                    Seluruh pengajuan yang pernah
                    dikirim mahasiswa.

                </p>

            </div>

            <span class="ds-history-count">

                {{ $riwayat->count() }} pengajuan

            </span>

        </div>

        <div class="sa-table-wrap">

            <table class="sa-table ds-history-table">

                <thead>

                    <tr>

                        <th>No.</th>

                        <th>Tanggal Pengajuan</th>

                        <th>Periode Magang</th>

                        <th>Tim Kerja</th>

                        <th>Status Pengajuan</th>

                        <th>Pelaksanaan</th>

                        <th>Aksi</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($riwayat as $item)

                        <tr>

                            {{-- NOMOR --}}

                            <td>

                                {{ $loop->iteration }}

                            </td>

                            {{-- TANGGAL PENGAJUAN --}}

                            <td>

                                {{ $tanggal($item->created_at) }}

                            </td>

                            {{-- PERIODE MAGANG --}}

                            <td>

                                <div class="sa-table-title">

                                    {{ $tanggal($item->periode_mulai) }}

                                </div>

                                <div class="sa-muted">

                                    s/d

                                    {{ $tanggal($item->periode_selesai) }}

                                </div>

                            </td>

                            {{-- TIM KERJA --}}

                            <td>

                                @if($item->status === 'diterima')

                                    {{ $item->timKerja?->nama
                                        ?: ($item->bidang ?: '—') }}

                                @else

                                    —

                                @endif

                            </td>

                            {{-- STATUS PENGAJUAN --}}

                            <td>

                                <span class="sa-badge sa-status-{{ isset($labelPengajuan[$item->status])
                                    ? $item->status
                                    : 'default' }}">

                                    {{ $labelPengajuan[$item->status]
                                        ?? 'Tidak diketahui' }}

                                </span>

                            </td>

                            {{-- STATUS PELAKSANAAN --}}

                            <td>

                                @if($item->status === 'diterima')

                                    <span class="sa-badge sa-status-{{ isset(
                                        $labelPelaksanaan[
                                            $item->status_pelaksanaan
                                        ]
                                    )
                                        ? $item->status_pelaksanaan
                                        : 'default' }}">

                                        {{ $labelPelaksanaan[
                                            $item->status_pelaksanaan
                                        ] ?? '—' }}

                                    </span>

                                @else

                                    <span class="sa-muted">

                                        —

                                    </span>

                                @endif

                            </td>

                            {{-- AKSI DETAIL --}}

                            <td>

                                <a href="{{ route('admin.pengajuan.show', $item) }}"

                                   class="sa-btn sa-btn-soft sa-btn-small">

                                    <i class="bi bi-eye"></i>

                                    Detail

                                </a>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="7">

                                <div class="sa-empty">

                                    <i class="bi bi-clock-history"></i>

                                    <strong>

                                        Belum Ada Riwayat Pengajuan

                                    </strong>

                                    <p style="margin-top:6px">

                                        Mahasiswa belum pernah
                                        mengirim pengajuan magang.

                                    </p>

                                </div>

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </section>

</div>

@endsection
