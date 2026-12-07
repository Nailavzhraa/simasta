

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

    $statusSelesai = data_get($suratSelesai, 'status', 'belum_terbit');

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

    <div class="sk-hero">

        <div>

            <div class="sk-eyebrow">

                LAYANAN DOKUMEN MAGANG

            </div>

            <h1>Surat Keterangan</h1>

            <p>

                Ajukan Letter of Acceptance (LoA),

                pantau proses penerbitan surat,

                dan akses dokumen resmi dari BPS Kota Batu.

            </p>

        </div>

        <div class="sk-hero-icon">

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

        </a>

        <a

            href="{{ route('mahasiswa.surat', ['tab' => 'selesai']) }}"

            class="sk-tab {{ $tabAktif === 'selesai' ? 'active' : '' }}"

        >

            <i class="bi bi-award"></i>

            Surat Selesai Magang

        </a>

    </div>

    @if($tabAktif === 'loa')

        {{-- INFORMASI LOA --}}

        <div class="sk-panel">

            <div class="sk-panel-title">

                <div class="sk-stat-icon sk-blue">

                    <i class="bi bi-info-circle"></i>

                </div>

                <div>

                    <h2>Letter of Acceptance (LoA)</h2>

                    <p>

                        Surat resmi yang menyatakan bahwa kamu

                        diterima magang di BPS Kota Batu.

                    </p>

                </div>

            </div>

            <div class="sk-note" style="margin-top:0">

                <strong>Informasi</strong>

                Permintaan LoA dapat digunakan untuk administrasi

                kampus atau persyaratan akademik.

                Pengajuan LoA berlaku bagi mahasiswa

                yang sudah diterima magang.

            </div>

        </div>

        {{-- FORM PERMINTAAN LOA --}}

        @if(!$suratLoa)

            <div class="sk-panel">

                <div class="sk-panel-title">

                    <div class="sk-stat-icon sk-green">

                        <i class="bi bi-send"></i>

                    </div>

                    <div>

                        <h2>Ajukan Permintaan LoA</h2>

                        <p>

                            Isi keperluan surat sebelum mengirim

                            permintaan kepada Admin BPS Kota Batu.

                        </p>

                    </div>

                </div>

                <form

                    id="sk-loa-form"

                    method="POST"

                    action="{{ route('mahasiswa.surat.loa.ajukan') }}"

                    style="margin-top:18px"

                >

                    @csrf

                    <div class="sk-form-grid">

                        <div class="sk-field">

                            <label for="sk-nama">

                                Nama Mahasiswa

                            </label>

                            <input

                                id="sk-nama"

                                class="sk-input"

                                type="text"

                                value="{{ auth()->user()->name ?? '' }}"

                                readonly

                            >

                        </div>

                        <div class="sk-field">

                            <label for="sk-jenis">

                                Jenis Surat

                            </label>

                            <input

                                id="sk-jenis"

                                class="sk-input"

                                type="text"

                                value="Letter of Acceptance (LoA)"

                                readonly

                            >

                        </div>

                    </div>

                    <div class="sk-field">

                        <label for="sk-keperluan">

                            Keperluan Surat

                        </label>

                        <select

                            id="sk-keperluan"

                            class="sk-select"

                            name="keperluan"

                            required

                        >

                            <option value="">

                                Pilih keperluan

                            </option>

                            <option value="Administrasi kampus" @selected(old('keperluan') === 'Administrasi kampus')>

                                Administrasi kampus

                            </option>

                            <option value="Persyaratan akademik" @selected(old('keperluan') === 'Persyaratan akademik')>

                                Persyaratan akademik

                            </option>

                            <option value="Konfirmasi penerimaan magang" @selected(old('keperluan') === 'Konfirmasi penerimaan magang')>

                                Konfirmasi penerimaan magang

                            </option>

                            <option value="Lainnya" @selected(old('keperluan') === 'Lainnya')>

                                Keperluan lainnya

                            </option>

                        </select>

                    </div>

                    <div class="sk-field">

                        <label for="sk-deskripsi">

                            Deskripsi / Keterangan Permintaan

                        </label>

                        <textarea

                            id="sk-deskripsi"

                            name="deskripsi"

                            class="sk-textarea"

                            required

                            minlength="10"

                            maxlength="3000"

                            placeholder="Contoh: Saya membutuhkan Surat Bukti Diterima Magang untuk diserahkan kepada pihak kampus sebagai persyaratan administrasi."

                        >{{ old('deskripsi') }}</textarea>

                        <div class="sk-hint">

                            Jelaskan tujuan penggunaan LoA

                            agar Admin dapat menyiapkan surat

                            sesuai kebutuhan.

                        </div>

                    </div>

                    <div class="sk-actions">

                        <span class="sk-hint">

                            Permintaan akan diproses oleh

                            Admin BPS Kota Batu.

                        </span>

                        <button

                            type="submit"

                            class="sk-btn"

                        >

                            <i class="bi bi-send"></i>

                            Ajukan Permintaan LoA

                        </button>

                    </div>

                </form>

            </div>

        @endif

        {{-- STATUS PERMINTAAN LOA --}}

        <div class="sk-panel">

            <div class="sk-panel-title">

                <div class="sk-stat-icon sk-orange">

                    <i class="bi bi-clock-history"></i>

                </div>

                <div>

                    <h2>Status Permintaan LoA</h2>

                    <p>

                        Informasi permintaan dan dokumen LoA.

                    </p>

                </div>

            </div>

            @if($suratLoa)

                <div class="sk-document">

                    <div class="sk-document-left">

                        <div class="sk-stat-icon sk-blue">

                            <i class="bi bi-file-earmark-check"></i>

                        </div>

                        <div>

                            <div class="sk-document-name">

                                Surat Bukti Diterima Magang

                            </div>

                            <div class="sk-document-desc">

                                BPS Kota Batu

                            </div>

                        </div>

                    </div>

                    <span class="sk-badge {{

                        $statusLoa === 'terbit' ? 'done' :

                        ($statusLoa === 'ditolak' ? 'rejected' : 'wait')

                    }}">

                        {{ $labelStatus[$statusLoa] ?? ucfirst($statusLoa) }}

                    </span>

                </div>

                @if(data_get($suratLoa, 'catatan_admin'))

                    <div class="sk-note">

                        <strong>Catatan Admin</strong>

                        {{ data_get($suratLoa, 'catatan_admin') }}

                    </div>

                @endif

                @if($statusLoa === 'terbit' && $linkLoa)

                    <div style="margin-top:16px">

                        <a

                            href="{{ $linkLoa }}"

                            class="sk-btn"

                            target="_blank"

                            rel="noopener noreferrer"

                        >

                            <i class="bi bi-box-arrow-up-right"></i>

                            Buka LoA di Google Drive

                        </a>

                    </div>

                @endif

            @else

                <div class="sk-empty">

                    <div class="sk-empty-icon">

                        <i class="bi bi-envelope-paper"></i>

                    </div>

                    <h3>Belum Ada Permintaan LoA</h3>

                    <p>

                        Kamu belum mempunyai permintaan LoA

                        yang tercatat di sistem.

                    </p>

                </div>

            @endif

        </div>

    @else

        {{-- SURAT KETERANGAN SELESAI MAGANG --}}
        <div class="sk-panel">
            <div class="sk-panel-title">
                <div class="sk-stat-icon sk-green">
                    <i class="bi bi-patch-check"></i>
                </div>
                <div>
                    <h2>Surat Keterangan Selesai Magang</h2>
                    <p>Dokumen resmi BPS Kota Batu yang tersedia setelah selesai magang dan diterbitkan oleh Admin.</p>
                </div>
            </div>

            @if($statusSelesai === 'terbit' && $linkSelesai)
                {{-- Surat sudah diterbitkan: hanya status dan link, tanpa metadata kosong --}}
                <div class="sk-completion">
                    <div class="sk-completion-header">
                        <div class="sk-document-left">
                            <div class="sk-stat-icon sk-green">
                                <i class="bi bi-file-earmark-check"></i>
                            </div>
                            <div>
                                <div class="sk-document-name">Surat Keterangan Selesai Magang</div>
                                <div class="sk-document-desc">Dokumen resmi BPS Kota Batu</div>
                            </div>
                        </div>
                        <span class="sk-badge done">Sudah Terbit</span>
                    </div>
                    <div class="sk-completion-ready">
                        <i class="bi bi-check-circle-fill"></i>
                        <span>Surat selesai magangmu sudah diterbitkan oleh BPS Kota Batu. Kamu dapat membukanya melalui Google Drive.</span>
                    </div>
                    <div class="sk-completion-actions">
                        <a href="{{ $linkSelesai }}" class="sk-btn" target="_blank" rel="noopener noreferrer">
                            <i class="bi bi-box-arrow-up-right"></i>
                            Buka Surat di Google Drive
                        </a>
                    </div>
                </div>
            @else
                {{-- Belum diterbitkan: tampilan menunggu yang lebih informatif --}}
                <div class="sk-completion-wait">
                    <div class="sk-completion-wait-icon"><i class="bi bi-file-earmark-clock"></i></div>
                    <h3>Surat Belum Tersedia</h3>
                    <p>Surat Keterangan Selesai Magang akan tersedia setelah kamu menyelesaikan masa magang dan Admin BPS Kota Batu menerbitkan dokumen.</p>
                    <span class="sk-completion-wait-status"><i class="bi bi-clock-history"></i> Menunggu Penerbitan</span>
                </div>
                <div class="sk-completion-help">
                    <i class="bi bi-info-circle"></i>
                    <span>Kamu tidak perlu mengajukan surat selesai magang secara manual. Setelah diterbitkan, tautan Google Drive akan muncul otomatis di halaman ini.</span>
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
