
@extends('layouts.admin')

@section('title', 'Tim Kerja - SIMASTA')
@section('page-title', 'Tim Kerja')

@section('content')

@php

    $cards = [
        ['Total Tim Kerja', 'tim_kerja', 'diagram-3', 'blue'],
        ['Ketua Tim', 'ketua', 'person-badge', 'green'],
        ['Aktif Magang', 'aktif', 'person-workspace', 'orange'],
        ['Mahasiswa Ditempatkan', 'mahasiswa', 'mortarboard', 'purple'],
    ];

    $icons = [
        'UMUM' => 'building',
        'PRODUKSI' => 'boxes',
        'DISTRIBUSI' => 'truck',
        'SOSIAL' => 'people',
        'NERWILIS' => 'bar-chart-line',
        'PLS' => 'database',
        'PSS_EPSS' => 'clipboard-check',
    ];

    $statusLabels = [
        'belum_mulai' => 'Belum Mulai',
        'berlangsung' => 'Aktif Magang',
        'selesai' => 'Selesai Magang',
    ];

    $tanggal = fn ($value) => $value
        ? \Illuminate\Support\Carbon::parse($value)
            ->locale('id')
            ->translatedFormat('d M Y')
        : '—';

@endphp

<style>

    /* =====================================================
       TIM KERJA - SIMASTA ADMIN
    ===================================================== */

    .tk-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px;
    }

    .tk-card {
        display: flex;
        flex-direction: column;
        gap: 17px;

        min-width: 0;
        padding: 22px;

        background: #ffffff;

        border: 1px solid #e2e8f0;
        border-radius: 14px;

        transition:
            border-color .2s,
            box-shadow .2s;
    }

    .tk-card:hover {
        border-color: #bfdbfe;
        box-shadow: 0 4px 14px rgba(30,64,175,.05);
    }

    .tk-card[hidden],
    #tk-empty[hidden] {
        display: none !important;
    }

    .tk-card-head {
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }

    .tk-icon {
        display: grid;
        place-items: center;
        flex-shrink: 0;

        width: 46px;
        height: 46px;

        border-radius: 11px;

        background: #e8f0ff;
        color: #2563eb;

        font-size: 22px;
    }

    .tk-heading {
        flex: 1;
        min-width: 0;
    }

    .tk-name {
        color: #163f71;

        font-size: 15px;
        font-weight: 700;
        line-height: 1.6;

        margin-bottom: 5px;

        overflow-wrap: anywhere;
    }

    .tk-subtitle {
        color: #64748b;

        font-size: 11px;
        line-height: 1.6;
    }

    .tk-divider {
        border: 0;
        border-top: 1px solid #e2e8f0;
        margin: 0;
    }

    /* =====================================================
       KETUA TIM KERJA
    ===================================================== */

    .tk-leader-label {
        color: #64748b;

        font-size: 11px;

        margin-bottom: 8px;
    }

    .tk-leader {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .tk-avatar {
        display: grid;
        place-items: center;
        flex-shrink: 0;

        width: 39px;
        height: 39px;

        border-radius: 10px;

        background: #eff6ff;
        color: #2563eb;

        font-size: 17px;
    }

    .tk-leader-name {
        color: #163f71;

        font-size: 13px;
        font-weight: 700;
        line-height: 1.6;

        overflow-wrap: anywhere;
    }

    /* =====================================================
       STATISTIK PER TIM
    ===================================================== */

    .tk-mini-grid {
        display: grid;

        grid-template-columns:
            repeat(2, minmax(0, 1fr));

        gap: 10px;
    }

    .tk-mini-grid-three {
        grid-template-columns:
            repeat(3, minmax(0, 1fr));
    }

    .tk-mini {
        padding: 15px 8px;

        background: #f8fafc;

        border: 1px solid #e2e8f0;
        border-radius: 9px;

        text-align: center;
    }

    .tk-mini strong {
        display: block;

        color: #163f71;

        font-size: 21px;
        font-weight: 700;

        margin-bottom: 5px;
    }

    .tk-mini small {
        color: #64748b;

        font-size: 11px;
        line-height: 1.5;

        overflow-wrap: anywhere;
    }

    /* =====================================================
       TEMPLATE JOBDESK MAHASISWA
    ===================================================== */

    .tk-description-title {
        color: #334155;

        font-size: 12px;
        font-weight: 700;

        margin-bottom: 8px;
    }

    .tk-description {
        color: #64748b;

        font-size: 12px;
        line-height: 1.8;

        overflow-wrap: anywhere;

        display: -webkit-box;

        -webkit-box-orient: vertical;
        -webkit-line-clamp: 3;

        overflow: hidden;
    }

    /* =====================================================
       TOMBOL AKSI
    ===================================================== */

    .tk-actions {
        display: flex;

        justify-content: flex-end;
        align-items: center;
        flex-wrap: wrap;

        gap: 8px;

        margin-top: auto;
    }

    .tk-actions form {
        display: inline-flex;
        margin: 0;
    }

    .tk-action {
        display: inline-flex;

        align-items: center;
        justify-content: center;

        gap: 6px;

        min-width: 36px;
        min-height: 36px;

        padding: 8px 12px;

        border: 1px solid transparent;
        border-radius: 8px;

        font: 700 11px Arial, sans-serif;

        cursor: pointer;
    }

    .tk-view {
        background: #eff6ff;
        border-color: #dbeafe;
        color: #2563eb;
    }

    .tk-edit {
        background: #f8fafc;
        border-color: #e2e8f0;
        color: #475569;
    }

    .tk-delete {
        background: #fef2f2;
        border-color: #fecaca;
        color: #dc2626;
    }

    .tk-action:not(:disabled):hover {
        filter: brightness(.96);
    }

    .tk-action:disabled {
        opacity: .45;
        cursor: not-allowed;
    }

    /* =====================================================
       PENCARIAN
    ===================================================== */

    .tk-search {
        width: 100%;
        max-width: 340px;

        position: relative;
    }

    .tk-search i {
        position: absolute;

        top: 15px;
        left: 13px;

        color: #94a3b8;
    }

    .tk-search .sa-input {
        width: 100%;
        padding-left: 36px;
    }

    .tk-result {
        color: #64748b;

        font-size: 12px;

        margin-bottom: 18px;
    }

    /* =====================================================
       MODAL
    ===================================================== */

    .tk-dialog {
        width: calc(100% - 32px);

        max-width: 620px;
        max-height: calc(100vh - 32px);

        padding: 0;
        margin: auto;

        border: 0;
        border-radius: 16px;

        color: #334155;
        background: #ffffff;

        overflow-y: auto;

        box-shadow:
            0 22px 65px rgba(15,23,42,.25);
    }

    .tk-dialog.tk-dialog-wide {
        max-width: 920px;
    }

    .tk-dialog::backdrop {
        background: rgba(15,23,42,.55);
    }

    body.tk-dialog-open {
        overflow: hidden;
    }

    .tk-dialog-head {
        display: flex;

        align-items: flex-start;
        justify-content: space-between;

        gap: 15px;

        padding: 22px 24px;

        border-bottom: 1px solid #e2e8f0;
    }

    .tk-dialog-head h2 {
        margin: 0 0 6px;

        color: #163f71;

        font-size: 19px;
    }

    .tk-dialog-head p {
        color: #64748b;

        font-size: 12px;
        line-height: 1.6;

        margin: 0;
    }

    .tk-close {
        width: 34px;
        height: 34px;

        border: 0;
        border-radius: 8px;

        background: #f1f5f9;
        color: #64748b;

        cursor: pointer;
        flex-shrink: 0;

        font-size: 18px;
    }

    .tk-dialog-body {
        display: grid;

        gap: 22px;

        padding: 24px;
    }

    .tk-dialog-footer {
        display: flex;

        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;

        gap: 9px;

        padding: 18px 24px;

        border-top: 1px solid #e2e8f0;
    }

    /* =====================================================
       FORM
    ===================================================== */

    .tk-field .sa-input,
    .tk-field .sa-textarea {
        width: 100%;
    }

    .tk-field .sa-textarea {
        min-height: 110px;

        resize: vertical;

        line-height: 1.7;
    }

    .tk-field input[readonly] {
        background: #f8fafc;
        color: #64748b;
    }

    .tk-hint {
        color: #64748b;

        font-size: 11px;
        line-height: 1.6;

        margin-top: 7px;
    }

    .tk-error {
        color: #dc2626;

        font-size: 11px;

        margin-top: 7px;
    }

    /* =====================================================
       DETAIL TIM KERJA
    ===================================================== */

    .tk-detail-title {
        display: flex;
        align-items: center;

        gap: 8px;

        color: #163f71;

        font-size: 14px;
        font-weight: 700;

        margin-bottom: 12px;
    }

    .tk-detail-box {
        padding: 15px;

        border-radius: 9px;
        border: 1px solid #e2e8f0;

        background: #f8fafc;
        color: #334155;

        font-size: 13px;
        line-height: 1.8;

        overflow-wrap: anywhere;
        white-space: pre-wrap;
    }

    .tk-info-grid {
        display: grid;

        grid-template-columns:
            repeat(2, minmax(0, 1fr));

        gap: 12px;
    }

    .tk-info-field {
        min-width: 0;

        padding: 14px;

        border: 1px solid #e2e8f0;
        border-radius: 9px;

        background: #f8fafc;
    }

    .tk-info-field small {
        display: block;

        color: #64748b;

        font-size: 11px;

        margin-bottom: 7px;
    }

    .tk-info-field strong {
        display: block;

        color: #334155;

        font-size: 13px;
        line-height: 1.7;

        overflow-wrap: anywhere;
    }

    /* =====================================================
       TABEL MAHASISWA DAN PEMBIMBING
    ===================================================== */

    .tk-student-table {
        min-width: 680px;
    }

    .tk-student-table td {
        vertical-align: middle;
    }

    .tk-pembimbing-table {
        min-width: 300px;
    }

    .tk-student-name {
        color: #163f71;

        font-size: 13px;
        font-weight: 600;

        line-height: 1.6;
    }

    .tk-student-campus {
        color: #64748b;

        font-size: 11px;
        line-height: 1.6;

        margin-top: 4px;
    }

    .tk-section-note {
        color: #64748b;

        font-size: 11px;
        line-height: 1.7;

        margin-bottom: 12px;
    }

    /* =====================================================
       RESPONSIVE
    ===================================================== */

    /* ===== Kartu Tim Kerja ringkas ===== */
    .tk-grid { grid-template-columns: repeat(auto-fill, minmax(255px, 1fr)); gap: 14px; }
    .tk-card.tk-card-ringkas { gap: 12px; padding: 16px; border-top: 3px solid var(--tk-warna, #2563eb); border-radius: 12px; }
    .tk-card.tk-card-ringkas:hover { box-shadow: 0 8px 20px rgba(15, 23, 42, .07); transform: translateY(-2px); }
    .tk-card-ringkas { transition: transform .2s, box-shadow .2s, border-color .2s; }
    .tkr-head { display: flex; align-items: flex-start; gap: 10px; }
    .tkr-icon { width: 34px; height: 34px; flex: none; display: grid; place-items: center; border-radius: 9px; font-size: 16px;
        color: var(--tk-warna); background: color-mix(in srgb, var(--tk-warna) 12%, #fff); }
    .tkr-nama { color: #163f71; font-size: 13.5px; font-weight: 700; line-height: 1.35; min-height: 36px;
        display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 3; overflow: hidden; }
    .tkr-ketua { display: flex; align-items: center; gap: 9px; padding: 8px 10px; border-radius: 9px; background: #f8fafc; border: 1px solid #eef2f7; }
    .tkr-avatar { width: 30px; height: 30px; flex: none; display: grid; place-items: center; border-radius: 50%;
        background: var(--tk-warna); color: #fff; font-size: 11px; font-weight: 700; }
    .tkr-ketua small { display: block; color: #94a3b8; font-size: 10px; text-transform: uppercase; letter-spacing: .04em; }
    .tkr-ketua strong { color: #1e293b; font-size: 12px; line-height: 1.35; display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; }
    .tkr-chips { display: flex; flex-wrap: wrap; gap: 6px; }
    .tkr-chips span { display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 999px;
        background: #f1f5f9; color: #475569; font-size: 11px; font-weight: 600; }
    .tkr-chips span.aktif { background: #dcfce7; color: #15803d; }
    .tkr-jobdesk { color: #64748b; font-size: 11.5px; line-height: 1.55; display: -webkit-box; -webkit-box-orient: vertical;
        -webkit-line-clamp: 2; overflow: hidden; min-height: 36px; }
    .tkr-jobdesk.kosong { color: #cbd5e1; font-style: italic; }
    .tkr-aksi { display: flex; align-items: center; gap: 6px; margin-top: auto; padding-top: 10px; border-top: 1px solid #eef2f7; }
    .tkr-aksi form { margin: 0; display: inline-flex; }
    .tkr-btn { display: inline-flex; align-items: center; justify-content: center; gap: 5px; height: 30px; min-width: 30px; padding: 0 9px;
        border: 1px solid #e2e8f0; border-radius: 7px; background: #fff; color: #475569; font: 700 11px Arial, sans-serif; cursor: pointer; }
    .tkr-btn.utama { flex: 1; background: #eff6ff; border-color: #dbeafe; color: #2563eb; }
    .tkr-btn.hapus { color: #dc2626; border-color: #fecaca; background: #fef2f2; }
    .tkr-btn:not(:disabled):hover { filter: brightness(.96); }
    .tkr-btn:disabled { opacity: .4; cursor: not-allowed; }
    @media (prefers-reduced-motion: reduce) { .tk-card.tk-card-ringkas:hover { transform: none; } }

    @media(max-width:650px) {

        .tk-card {
            padding: 16px;
        }

        .tk-search {
            max-width: 100%;
        }

        .tk-mini strong {
            font-size: 18px;
        }

        .tk-mini small {
            font-size: 10px;
        }

        .tk-info-grid {
            grid-template-columns: 1fr;
        }

        .tk-dialog-head,
        .tk-dialog-body {
            padding: 18px;
        }

        .tk-dialog-footer {
            padding: 15px 18px;
        }
    }

    @media(prefers-reduced-motion:reduce) {

        .tk-card {
            transition: none;
        }
    }

</style>

<div class="sa-page">

    {{-- =================================================
         HEADER HALAMAN
    ================================================= --}}

    <header class="sa-hero">

        <div>

            <h1>Tim Kerja</h1>

            <p>
                Kelola tim kerja, pembimbing, dan penugasan
                mahasiswa magang BPS Kota Batu.
            </p>

        </div>

        <button type="button"
                class="sa-btn sa-btn-primary"
                data-tk-open="tk-add">

            <i class="bi bi-plus-lg"></i>

            Tambah Tim Kerja

        </button>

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

    @if($errors->any())

        <div class="sa-alert sa-alert-error"
             role="alert">

            <strong>Periksa kembali data yang diisi.</strong>

            <ul style="margin:8px 0 0;padding-left:20px">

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

    {{-- =================================================
         DAFTAR TIM KERJA
    ================================================= --}}

    <section class="sa-panel">

        <div class="sa-panel-head">

            <div>

                <h2>Daftar Tim Kerja</h2>

                <p class="sa-panel-description">

                    Informasi Tim Kerja dan penugasan
                    mahasiswa magang.

                </p>

            </div>

            <div class="tk-search">

                <i class="bi bi-search"></i>

                <input type="search"
                       id="tk-search"
                       class="sa-input"
                       placeholder="Cari nama tim atau ketua..."
                       aria-label="Cari Tim Kerja">

            </div>

        </div>

        <div class="tk-result"
             id="tk-result"
             aria-live="polite">

            Menampilkan {{ $timKerjas->count() }} Tim Kerja.

        </div>

        <div class="tk-grid">

            @foreach($timKerjas as $tim)

                @php
                    $ref = $tim->referensiTerbaru;
                    $icon = $icons[$ref?->kode_tim] ?? 'diagram-3';
                    $ketua = $tim->ketua;
                    $inisial = $ketua
                        ? collect(preg_split('/\s+/', trim(preg_replace('/,.*$/', '', $ketua))))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('')
                        : '?';
                    $warna = ['#2563eb', '#0d9488', '#f59e0b', '#7c3aed', '#db2777', '#16a34a', '#ea580c'][$loop->index % 7];
                @endphp

                <article class="tk-card tk-card-ringkas"
                         style="--tk-warna: {{ $warna }}"
                         data-tk-card
                         data-search="{{ $tim->nama.' '.($ketua ?? '') }}">

                    <div class="tkr-head">
                        <div class="tkr-icon"><i class="bi bi-{{ $icon }}"></i></div>
                        <div class="tkr-nama" title="{{ $tim->nama }}">{{ $tim->nama }}</div>
                    </div>

                    <div class="tkr-ketua">
                        <div class="tkr-avatar">{{ $inisial }}</div>
                        <div style="min-width:0">
                            <small>Ketua Tim</small>
                            <strong title="{{ $ketua }}">{{ $ketua ?: 'Belum diisi' }}</strong>
                        </div>
                    </div>

                    <div class="tkr-chips">
                        <span><i class="bi bi-mortarboard"></i> {{ $tim->jumlah_mahasiswa }} mahasiswa</span>
                        <span class="{{ (int) $tim->magang_aktif_count > 0 ? 'aktif' : '' }}"><i class="bi bi-activity"></i> {{ (int) $tim->magang_aktif_count }} aktif</span>
                    </div>

                    <div class="tkr-jobdesk {{ $tim->deskripsi ? '' : 'kosong' }}" title="{{ $tim->deskripsi }}">
                        {{ $tim->deskripsi ?: 'Belum ada template jobdesk.' }}
                    </div>

                    <div class="tkr-aksi">
                        <button type="button" class="tkr-btn utama" data-tk-open="tk-detail-{{ $tim->id }}"><i class="bi bi-eye"></i> Detail</button>
                        <button type="button" class="tkr-btn" data-tk-open="tk-edit-{{ $tim->id }}" title="Edit {{ $tim->nama }}" aria-label="Edit {{ $tim->nama }}"><i class="bi bi-pencil-square"></i></button>
                        <form method="POST" action="{{ route('admin.tim-kerja.hapus', $tim) }}" onsubmit="return confirm('Yakin ingin menghapus Tim Kerja ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="tkr-btn hapus" aria-label="Hapus {{ $tim->nama }}"
                                    title="{{ $tim->boleh_dihapus ? 'Hapus Tim Kerja' : 'Tim memiliki referensi SK atau relasi data' }}"
                                    @disabled(!$tim->boleh_dihapus)><i class="bi bi-trash"></i></button>
                        </form>
                    </div>

                </article>

            @endforeach

        </div>

        {{-- DATA TIDAK DITEMUKAN --}}

        <div id="tk-empty"
             class="sa-empty"
             @if($timKerjas->isNotEmpty()) hidden @endif>

            <i class="bi bi-search"></i>

            <strong>Tim Kerja tidak ditemukan.</strong>

            <p>Coba gunakan kata kunci yang berbeda.</p>

        </div>

    </section>

</div>

{{-- =====================================================
     MODAL TAMBAH TIM KERJA
===================================================== --}}

<dialog class="tk-dialog"
        id="tk-add"
        aria-labelledby="tk-add-title">

    <form method="POST"
          action="{{ route('admin.tim-kerja.simpan') }}">

        @csrf

        <input type="hidden"
               name="_kt_form"
               value="add">

        <div class="tk-dialog-head">

            <div>

                <h2 id="tk-add-title">

                    Tambah Tim Kerja

                </h2>

                <p>Lengkapi informasi Tim Kerja baru.</p>

            </div>

            <button type="button"
                    class="tk-close"
                    data-tk-close
                    aria-label="Tutup">

                &times;

            </button>

        </div>

        <div class="tk-dialog-body">

            @php
                $formAktif = old('_kt_form') === 'add';
            @endphp

            {{-- NAMA TIM --}}

            <div class="tk-field">

                <label class="sa-label"
                       for="tk-add-nama">

                    Nama Tim Kerja

                    <span class="sa-required">*</span>

                </label>

                <input type="text"
                       id="tk-add-nama"
                       name="nama"
                       class="sa-input"
                       maxlength="150"
                       value="{{ $formAktif ? old('nama') : '' }}"
                       placeholder="Masukkan nama Tim Kerja"
                       required>

                @if($formAktif)
                    @error('nama')
                        <div class="tk-error">
                            {{ $message }}
                        </div>
                    @enderror
                @endif

            </div>

            <div class="tk-field">
                <label class="sa-label" for="tk-add-ketua">Ketua Tim Kerja</label>
                <input type="text" id="tk-add-ketua" name="ketua_nama" class="sa-input" maxlength="255"
                       placeholder="Nama lengkap beserta gelar" value="{{ $formAktif ? old('ketua_nama') : '' }}">
                @if($formAktif)
                    @error('ketua_nama')<div class="tk-error">{{ $message }}</div>@enderror
                @endif
            </div>

            {{-- TUGAS DAN FUNGSI --}}

            <div class="tk-field">

                <label class="sa-label"
                       for="tk-add-jobdesk">

                    Tugas dan Fungsi Tim

                </label>

                <textarea id="tk-add-jobdesk"
                          name="jobdesk"
                          class="sa-textarea"
                          maxlength="2000"
                          placeholder="Tuliskan tugas dan fungsi organisasi...">{{ $formAktif ? old('jobdesk') : '' }}</textarea>

                <div class="tk-hint">

                    Menjelaskan ruang lingkup pekerjaan
                    Tim Kerja.

                </div>

                @if($formAktif)
                    @error('jobdesk')
                        <div class="tk-error">
                            {{ $message }}
                        </div>
                    @enderror
                @endif

            </div>

            {{-- TEMPLATE JOBDESK --}}

            <div class="tk-field">

                <label class="sa-label"
                       for="tk-add-deskripsi">

                    Template Jobdesk Mahasiswa

                </label>

                <textarea id="tk-add-deskripsi"
                          name="deskripsi"
                          class="sa-textarea"
                          maxlength="2000"
                          placeholder="Tuliskan tugas yang dapat diberikan kepada mahasiswa...">{{ $formAktif ? old('deskripsi') : '' }}</textarea>

                <div class="tk-hint">

                    Template tugas mahasiswa yang dapat
                    disesuaikan pada saat penempatan.

                </div>

                @if($formAktif)
                    @error('deskripsi')
                        <div class="tk-error">
                            {{ $message }}
                        </div>
                    @enderror
                @endif

            </div>

            <div class="sa-alert sa-alert-info">

                <i class="bi bi-info-circle"></i>

                Ketua Tim berdasarkan SK belum tersedia
                untuk Tim Kerja tambahan.

            </div>

        </div>

        <div class="tk-dialog-footer">

            <button type="button"
                    class="sa-btn sa-btn-light"
                    data-tk-close>

                Batal

            </button>

            <button type="submit"
                    class="sa-btn sa-btn-primary">

                <i class="bi bi-save"></i>

                Simpan Tim Kerja

            </button>

        </div>

    </form>

</dialog>

{{-- =====================================================
     MODAL DETAIL DAN EDIT TIM KERJA
===================================================== --}}

@foreach($timKerjas as $tim)

    @php

        $ref = $tim->referensiTerbaru;

        $formAktif =
            old('_kt_form') === 'edit-'.$tim->id;

    @endphp

    {{-- =================================================
         MODAL DETAIL TIM KERJA
    ================================================= --}}

    <dialog class="tk-dialog tk-dialog-wide"
            id="tk-detail-{{ $tim->id }}"
            aria-labelledby="tk-detail-title-{{ $tim->id }}">

        <div class="tk-dialog-head">

            <div>

                <h2 id="tk-detail-title-{{ $tim->id }}">

                    Detail Tim Kerja

                </h2>

                <p>{{ $tim->nama }}</p>

            </div>

            <button type="button"
                    class="tk-close"
                    data-tk-close
                    aria-label="Tutup">

                &times;

            </button>

        </div>

        <div class="tk-dialog-body">

            {{-- INFORMASI KETUA TIM --}}

            <section>

                <div class="tk-detail-title">

                    <i class="bi bi-person-badge"></i>

                    Informasi Ketua Tim

                </div>

                <div class="tk-info-grid">

                    <div class="tk-info-field">

                        <small>Nama Ketua Tim</small>

                        <strong>

                            {{ $tim->ketua ?: 'Belum diisi' }}

                        </strong>

                    </div>

                    <div class="tk-info-field">

                        <small>Jabatan</small>

                        <strong>

                            {{ $ref?->ketua_jabatan ?: '—' }}

                        </strong>

                    </div>

                    <div class="tk-info-field">

                        <small>Tanggal SK</small>

                        <strong>

                            {{ $tanggal($ref?->tanggal_sk) }}

                        </strong>

                    </div>

                    <div class="tk-info-field">

                        <small>Instansi</small>

                        <strong>BPS Kota Batu</strong>

                    </div>

                </div>

            </section>

            {{-- TUGAS DAN FUNGSI TIM --}}

            <section>

                <div class="tk-detail-title">

                    <i class="bi bi-clipboard-check"></i>

                    Tugas dan Fungsi Tim

                </div>

                <div class="tk-detail-box">{{ $tim->jobdesk ?: 'Belum tersedia.' }}</div>

            </section>

            {{-- TEMPLATE JOBDESK MAHASISWA --}}

            <section>

                <div class="tk-detail-title">

                    <i class="bi bi-briefcase"></i>

                    Template Jobdesk Mahasiswa

                </div>

                <div class="tk-detail-box">{{ $tim->deskripsi ?: 'Belum tersedia.' }}</div>

            </section>

            {{-- STATISTIK MAGANG --}}

            <section>

                <div class="tk-detail-title">

                    <i class="bi bi-bar-chart"></i>

                    Statistik Pelaksanaan Magang

                </div>

                <div class="tk-mini-grid tk-mini-grid-three">

                    <div class="tk-mini">

                        <strong>

                            {{ $tim->magang_belum_mulai_count }}

                        </strong>

                        <small>Belum Mulai</small>

                    </div>

                    <div class="tk-mini">

                        <strong>

                            {{ $tim->magang_aktif_count }}

                        </strong>

                        <small>Aktif Magang</small>

                    </div>

                    <div class="tk-mini">

                        <strong>

                            {{ $tim->magang_selesai_count }}

                        </strong>

                        <small>Selesai Magang</small>

                    </div>

                </div>

                <p class="tk-hint">

                    Statistik berdasarkan riwayat pengajuan
                    yang telah diterima pada Tim Kerja ini.

                </p>

            </section>

            {{-- =================================================
                 DAFTAR PEMBIMBING MAGANG
            ================================================= --}}

            <section>

                <div class="tk-detail-title">

                    <i class="bi bi-person-check"></i>

                    Pembimbing Terhubung

                    ({{ $tim->pembimbings_count }})

                </div>

                @if($tim->pembimbings->isNotEmpty())

                    <div class="sa-table-wrap">

                        <table class="sa-table tk-pembimbing-table">

                            <thead>

                                <tr>

                                    <th style="width:60px">No.</th>

                                    <th>Nama Pembimbing</th>

                                </tr>

                            </thead>

                            <tbody>

                                @foreach($tim->pembimbings as $pembimbing)

                                    <tr>

                                        <td>

                                            {{ $loop->iteration }}

                                        </td>

                                        <td>

                                            <strong class="tk-student-name">

                                                {{ $pembimbing->nama }}

                                            </strong>

                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                @else

                    <div class="sa-empty">

                        <i class="bi bi-person-badge"></i>

                        <strong>

                            Belum Ada Pembimbing Terhubung

                        </strong>

                        <p>

                            Pembimbing dapat dikelola melalui
                            menu Kelola Data Pembimbing.

                        </p>

                    </div>

                @endif

            </section>

            {{-- =================================================
                 DAFTAR MAHASISWA MAGANG
            ================================================= --}}

            <section>

                <div class="tk-detail-title">

                    <i class="bi bi-mortarboard"></i>

                    Mahasiswa Ditempatkan

                    ({{ $tim->jumlah_mahasiswa }})

                </div>

                <p class="tk-section-note">

                    Daftar riwayat penempatan mahasiswa
                    yang diterima pada Tim Kerja ini.

                </p>

                @if($tim->pengajuans->isNotEmpty())

                    <div class="sa-table-wrap">

                        <table class="sa-table tk-student-table">

                            <thead>

                                <tr>

                                    <th>No.</th>

                                    <th>Mahasiswa</th>

                                    <th>Pembimbing</th>

                                    <th>Periode Magang</th>

                                    <th>Status</th>

                                    <th>Aksi</th>

                                </tr>

                            </thead>

                            <tbody>

                                @foreach($tim->pengajuans as $pengajuan)

                                    @php

                                        $profil =
                                            $pengajuan->user?->mahasiswa;

                                        $namaMahasiswa =
                                            $profil?->nama
                                            ?: (
                                                $pengajuan->user?->name
                                                ?: 'Mahasiswa'
                                            );

                                        $statusPelaksanaan =
                                            $pengajuan->status_pelaksanaan;

                                        $statusClass = isset(
                                            $statusLabels[
                                                $statusPelaksanaan
                                            ]
                                        )
                                            ? $statusPelaksanaan
                                            : 'default';

                                    @endphp

                                    <tr>

                                        {{-- NOMOR --}}

                                        <td>

                                            {{ $loop->iteration }}

                                        </td>

                                        {{-- MAHASISWA --}}

                                        <td>

                                            <div class="tk-student-name">

                                                {{ $namaMahasiswa }}

                                            </div>

                                            <div class="tk-student-campus">

                                                {{ $profil?->perguruan_tinggi
                                                    ?: '—' }}

                                            </div>

                                        </td>

                                        {{-- PEMBIMBING --}}

                                        <td>

                                            {{ $pengajuan->pembimbingRef?->nama
                                                ?: (
                                                    $pengajuan->pembimbing
                                                    ?: 'Belum ditentukan'
                                                ) }}

                                        </td>

                                        {{-- PERIODE MAGANG --}}

                                        <td>

                                            <div style="white-space:nowrap">

                                                {{ $tanggal(
                                                    $pengajuan->tanggal_mulai_aktual
                                                    ?: $pengajuan->periode_mulai
                                                ) }}

                                            </div>

                                            <div class="sa-muted"
                                                 style="white-space:nowrap">

                                                s/d

                                                {{ $tanggal(
                                                    $pengajuan->tanggal_selesai_aktual
                                                    ?: $pengajuan->periode_selesai
                                                ) }}

                                            </div>

                                        </td>

                                        {{-- STATUS --}}

                                        <td>

                                            <span class="sa-badge sa-status-{{ $statusClass }}">

                                                {{ $statusLabels[
                                                    $statusPelaksanaan
                                                ] ?? 'Belum diketahui' }}

                                            </span>

                                        </td>

                                        {{-- AKSI DETAIL --}}

                                        <td>

                                            @if($profil)

                                                <a href="{{ route('admin.mahasiswa.show', $profil) }}"
                                                   class="sa-btn sa-btn-soft sa-btn-small">

                                                    <i class="bi bi-eye"></i>

                                                    Detail

                                                </a>

                                            @else

                                                <a href="{{ route('admin.pengajuan.show', $pengajuan) }}"
                                                   class="sa-btn sa-btn-soft sa-btn-small">

                                                    <i class="bi bi-eye"></i>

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

                            Belum Ada Mahasiswa Ditempatkan

                        </strong>

                        <p>

                            Mahasiswa akan muncul setelah
                            pengajuan diterima dan Tim Kerja
                            ditentukan.

                        </p>

                    </div>

                @endif

            </section>

            {{-- SUMBER SK --}}

            @if($ref)

                <section>

                    <div class="tk-detail-title">

                        <i class="bi bi-file-earmark-text"></i>

                        Referensi Tim Kerja

                    </div>

                    <div class="tk-detail-box">{{ $ref->sumber_sk ?: '—' }}@if($ref->halaman_sk) — Halaman {{ $ref->halaman_sk }}@endif</div>

                </section>

            @endif

        </div>

        <div class="tk-dialog-footer">

            <button type="button"
                    class="sa-btn sa-btn-light"
                    data-tk-close>

                Tutup

            </button>

        </div>

    </dialog>

    {{-- =================================================
         MODAL EDIT TIM KERJA
    ================================================= --}}

    <dialog class="tk-dialog"
            id="tk-edit-{{ $tim->id }}"
            aria-labelledby="tk-edit-title-{{ $tim->id }}">

        <form method="POST"
              action="{{ route('admin.tim-kerja.update', $tim) }}">

            @csrf

            @method('PUT')

            <input type="hidden"
                   name="_kt_form"
                   value="edit-{{ $tim->id }}">

            <div class="tk-dialog-head">

                <div>

                    <h2 id="tk-edit-title-{{ $tim->id }}">

                        Edit Tim Kerja

                    </h2>

                    <p>{{ $tim->nama }}</p>

                </div>

                <button type="button"
                        class="tk-close"
                        data-tk-close
                        aria-label="Tutup">

                    &times;

                </button>

            </div>

            <div class="tk-dialog-body">

                {{-- NAMA TIM --}}

                <div class="tk-field">

                    <label class="sa-label"
                           for="tk-nama-{{ $tim->id }}">

                        Nama Tim Kerja

                        <span class="sa-required">*</span>

                    </label>

                    <input type="text"
                           class="sa-input"
                           id="tk-nama-{{ $tim->id }}"
                           name="nama"
                           maxlength="150"
                           value="{{ $tim->referensi_tim_kerjas_count > 0
                                ? $tim->nama
                                : ($formAktif ? old('nama') : $tim->nama) }}"
                           @readonly($tim->referensi_tim_kerjas_count > 0)
                           required>

                    @if($tim->referensi_tim_kerjas_count > 0)

                        <div class="tk-hint">

                            Nama Tim Kerja dilindungi karena
                            terhubung dengan referensi SK.

                        </div>

                    @endif

                    @if($formAktif)
                        @error('nama')
                            <div class="tk-error">
                                {{ $message }}
                            </div>
                        @enderror
                    @endif

                </div>

                {{-- KETUA TIM --}}

                <div class="tk-field">
                    <label class="sa-label" for="tk-ketua-{{ $tim->id }}">Ketua Tim Kerja</label>
                    <input type="text" id="tk-ketua-{{ $tim->id }}" name="ketua_nama" class="sa-input" maxlength="255"
                           placeholder="Nama lengkap beserta gelar"
                           value="{{ $formAktif ? old('ketua_nama') : $tim->ketua }}">
                    @if($formAktif)
                        @error('ketua_nama')<div class="tk-error">{{ $message }}</div>@enderror
                    @endif
                </div>

                {{-- TUGAS DAN FUNGSI --}}

                <div class="tk-field">

                    <label class="sa-label"
                           for="tk-jobdesk-{{ $tim->id }}">

                        Tugas dan Fungsi Tim

                    </label>

                    <textarea id="tk-jobdesk-{{ $tim->id }}"
                              name="jobdesk"
                              class="sa-textarea"
                              maxlength="2000">{{ $formAktif ? old('jobdesk') : $tim->jobdesk }}</textarea>

                    @if($formAktif)
                        @error('jobdesk')
                            <div class="tk-error">
                                {{ $message }}
                            </div>
                        @enderror
                    @endif

                </div>

                {{-- TEMPLATE JOBDESK --}}

                <div class="tk-field">

                    <label class="sa-label"
                           for="tk-deskripsi-{{ $tim->id }}">

                        Template Jobdesk Mahasiswa

                    </label>

                    <textarea id="tk-deskripsi-{{ $tim->id }}"
                              name="deskripsi"
                              class="sa-textarea"
                              maxlength="2000">{{ $formAktif ? old('deskripsi') : $tim->deskripsi }}</textarea>

                    @if($formAktif)
                        @error('deskripsi')
                            <div class="tk-error">
                                {{ $message }}
                            </div>
                        @enderror
                    @endif

                </div>

            </div>

            <div class="tk-dialog-footer">

                <button type="button"
                        class="sa-btn sa-btn-light"
                        data-tk-close>

                    Batal

                </button>

                <button type="submit"
                        class="sa-btn sa-btn-primary">

                    <i class="bi bi-save"></i>

                    Simpan Perubahan

                </button>

            </div>

        </form>

    </dialog>

@endforeach

{{-- =====================================================
     JAVASCRIPT
===================================================== --}}

<script>

(function () {

    let activeDialog = null;

    let lastTrigger = null;

    /*
    |--------------------------------------------------------------------------
    | BUKA MODAL
    |--------------------------------------------------------------------------
    */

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
            'tk-dialog-open'
        );
    }

    document.querySelectorAll('[data-tk-open]')
        .forEach(button => {

            button.addEventListener('click', () => {

                openDialog(
                    button.dataset.tkOpen,
                    button
                );

            });

        });

    /*
    |--------------------------------------------------------------------------
    | TUTUP MODAL
    |--------------------------------------------------------------------------
    */

    document.querySelectorAll('[data-tk-close]')
        .forEach(button => {

            button.addEventListener('click', () => {

                button.closest('dialog')?.close();

            });

        });

    document.querySelectorAll('.tk-dialog')
        .forEach(dialog => {

            dialog.addEventListener('close', () => {

                if (activeDialog !== dialog) return;

                document.body.classList.remove(
                    'tk-dialog-open'
                );

                activeDialog = null;

                if (lastTrigger) {

                    lastTrigger.focus();

                } else {

                    document.querySelector(
                        '[data-tk-open="tk-add"]'
                    )?.focus();

                }

                lastTrigger = null;

            });

        });

    /*
    |--------------------------------------------------------------------------
    | PENCARIAN TIM DAN KETUA
    |--------------------------------------------------------------------------
    */

    const search =
        document.getElementById('tk-search');

    const cards =
        document.querySelectorAll('[data-tk-card]');

    const result =
        document.getElementById('tk-result');

    const empty =
        document.getElementById('tk-empty');

    function filterTim() {

        const keyword = (search?.value || '')
            .toLowerCase()
            .trim();

        let visible = 0;

        cards.forEach(card => {

            const match = (card.dataset.search || '')
                .toLowerCase()
                .includes(keyword);

            card.hidden = !match;

            if (match) visible++;

        });

        if (result) {

            result.textContent =
                'Menampilkan ' + visible + ' Tim Kerja.';

        }

        if (empty) {

            empty.hidden = visible > 0;

        }
    }

    search?.addEventListener(
        'input',
        filterTim
    );

    filterTim();

    /*
    |--------------------------------------------------------------------------
    | BUKA KEMBALI FORM JIKA VALIDASI GAGAL
    |--------------------------------------------------------------------------
    */

    @if($errors->any())

        const formAktif =
            {{ \Illuminate\Support\Js::from(old('_kt_form')) }};

        if (formAktif === 'add') {

            openDialog('tk-add');

        } else if (
            typeof formAktif === 'string'
            && /^edit-\d+$/.test(formAktif)
        ) {

            openDialog('tk-' + formAktif);

        }

    @endif

})();

</script>

@endsection
