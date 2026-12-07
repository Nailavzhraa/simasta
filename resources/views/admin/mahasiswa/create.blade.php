
@extends('layouts.admin')

@section('title', 'Tambah Mahasiswa - SIMASTA')
@section('page-title', 'Tambah Mahasiswa')

@section('content')

<style>

    /* =====================================================
       FORM MAHASISWA - SIMASTA ADMIN
    ===================================================== */

    .mf-wrap {
        width: 100%;
        max-width: 100%;
    }

    .mf-panel {
        padding: 26px;
    }

    /* =====================================================
       BAGIAN FORM
    ===================================================== */

    .mf-section {
        padding: 24px 0;
        border-bottom: 1px solid var(--sa-border);
    }

    .mf-section:first-child {
        padding-top: 0;
    }

    .mf-section:last-of-type {
        border-bottom: 0;
    }

    .mf-section-head {
        margin-bottom: 20px;
    }

    .mf-section-title {
        display: flex;
        align-items: center;
        gap: 9px;

        margin: 0 0 6px;

        color: var(--sa-heading);

        font-size: 17px;
        font-weight: 700;
        line-height: 1.4;
    }

    .mf-section-title i {
        color: var(--sa-primary);
        font-size: 17px;
    }

    .mf-section-desc {
        margin: 0;

        color: var(--sa-muted);

        font-size: 12px;
        line-height: 1.6;
    }

    /* =====================================================
       FORM SATU KOLOM
    ===================================================== */

    .mf-grid {
        display: grid;

        grid-template-columns: minmax(0, 1fr);

        gap: 18px;
    }

    .mf-field {
        width: 100%;
        min-width: 0;
    }

    .mf-field .sa-label {
        margin-bottom: 8px;

        font-size: 13px;
        font-weight: 600;
    }

    .mf-field .sa-input {
        width: 100%;
        min-height: 43px;

        font-size: 13px;

        padding: 11px 13px;

        border-radius: 9px;
    }

    .mf-field .sa-input::placeholder {
        color: #94a3b8;
    }

    /* =====================================================
       VALIDASI INPUT
    ===================================================== */

    .mf-error {
        color: var(--sa-danger);

        font-size: 11px;
        line-height: 1.5;

        margin-top: 6px;
    }

    .mf-invalid {
        border-color: var(--sa-danger);
    }

    .mf-invalid:focus {
        border-color: var(--sa-danger);

        box-shadow:
            0 0 0 3px rgba(220, 38, 38, .08);
    }

    /* =====================================================
       FOOTER FORM
    ===================================================== */

    .mf-footer {
        display: flex;

        align-items: center;
        justify-content: space-between;

        flex-wrap: wrap;

        gap: 15px;

        margin-top: 10px;

        padding-top: 20px;

        border-top: 1px solid var(--sa-border);
    }

    .mf-footer-note {
        color: var(--sa-muted);

        font-size: 11px;
        line-height: 1.6;
    }

    .mf-actions {
        display: flex;

        align-items: center;
        justify-content: flex-end;

        gap: 10px;

        flex-wrap: wrap;
    }

    .mf-actions .sa-btn {
        min-height: 40px;
    }

    /* =====================================================
       RESPONSIVE
    ===================================================== */

    @media (max-width: 650px) {

        .mf-panel {
            padding: 18px;
        }

        .mf-section {
            padding: 20px 0;
        }

        .mf-section-title {
            font-size: 16px;
        }

        .mf-grid {
            gap: 15px;
        }

        .mf-footer {
            align-items: stretch;
            flex-direction: column;
        }

        .mf-actions {
            width: 100%;
        }

        .mf-actions .sa-btn {
            flex: 1;
        }
    }

</style>

@php

    /*
    |--------------------------------------------------------------------------
    | STRUKTUR FORM MAHASISWA
    |--------------------------------------------------------------------------
    */

    $sections = [

        /*
        |--------------------------------------------------------------------------
        | IDENTITAS MAHASISWA
        |--------------------------------------------------------------------------
        */

        [
            'title' => 'Identitas Mahasiswa',

            'description' =>
                'Nama lengkap dan nomor induk mahasiswa.',

            'icon' => 'person-vcard',

            'fields' => [

                [
                    'name' => 'nama',
                    'label' => 'Nama Lengkap',
                    'type' => 'text',
                    'max' => 255,
                    'required' => true,
                    'placeholder' => 'Masukkan nama lengkap',
                ],

                [
                    'name' => 'nim',
                    'label' => 'NIM',
                    'type' => 'text',
                    'max' => 50,
                    'required' => true,
                    'placeholder' => 'Masukkan NIM',
                ],

            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | INFORMASI KONTAK
        |--------------------------------------------------------------------------
        */

        [
            'title' => 'Informasi Kontak',

            'description' =>
                'Kontak mahasiswa yang dapat dihubungi.',

            'icon' => 'telephone',

            'fields' => [

                [
                    'name' => 'email',
                    'label' => 'Email',
                    'type' => 'email',
                    'max' => 255,
                    'required' => true,
                    'placeholder' => 'nama@email.com',
                ],

                [
                    'name' => 'no_telepon',
                    'label' => 'Nomor Telepon',
                    'type' => 'tel',
                    'max' => 20,
                    'required' => false,
                    'placeholder' => 'Contoh: 081234567890',
                ],

            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | INFORMASI AKADEMIK
        |--------------------------------------------------------------------------
        */

        [
            'title' => 'Informasi Akademik',

            'description' =>
                'Perguruan tinggi, program studi, dan angkatan.',

            'icon' => 'mortarboard',

            'fields' => [

                [
                    'name' => 'perguruan_tinggi',
                    'label' => 'Perguruan Tinggi',
                    'type' => 'text',
                    'max' => 255,
                    'required' => true,
                    'placeholder' => 'Masukkan nama perguruan tinggi',
                ],

                [
                    'name' => 'program_studi',
                    'label' => 'Program Studi',
                    'type' => 'text',
                    'max' => 255,
                    'required' => true,
                    'placeholder' => 'Masukkan program studi',
                ],

                [
                    'name' => 'semester',
                    'label' => 'Semester',
                    'type' => 'text',
                    'max' => 20,
                    'required' => false,
                    'placeholder' => 'Contoh: 5',
                    'inputmode' => 'numeric',
                ],

                [
                    'name' => 'tahun_angkatan',
                    'label' => 'Tahun Angkatan',
                    'type' => 'text',
                    'max' => 20,
                    'required' => false,
                    'placeholder' => 'Contoh: 2024',
                    'inputmode' => 'numeric',
                ],

            ],
        ],

    ];

@endphp

<div class="sa-page">

    {{-- =================================================
         HEADER HALAMAN
    ================================================= --}}

    <header class="sa-hero">

        <div>

            <h1>Tambah Mahasiswa</h1>

            <p>
                Tambahkan data administrasi mahasiswa
                ke SIMASTA.
            </p>

        </div>

        <a href="{{ route('admin.mahasiswa.index') }}"
           class="sa-btn sa-btn-light">

            <i class="bi bi-arrow-left"></i>

            Kembali

        </a>

    </header>

    <div class="mf-wrap">

        {{-- =================================================
             INFORMASI FORM
        ================================================= --}}

        <div class="sa-alert sa-alert-info">

            <i class="bi bi-info-circle"></i>

            Form ini hanya menambahkan data administrasi
            mahasiswa, tanpa membuat akun login atau
            pengajuan magang otomatis.

        </div>

        {{-- =================================================
             VALIDASI ERROR
        ================================================= --}}

        @if($errors->any())

            <div class="sa-alert sa-alert-error"
                 role="alert">

                <strong>
                    Data belum dapat disimpan.
                </strong>

                <ul style="
                    padding-left:20px;
                    margin-top:8px;
                ">

                    @foreach($errors->all() as $error)

                        <li>{{ $error }}</li>

                    @endforeach

                </ul>

            </div>

        @endif

        {{-- =================================================
             FORM TAMBAH MAHASISWA
        ================================================= --}}

        <form method="POST"

              action="{{ route('admin.mahasiswa.store') }}">

            @csrf

            {{-- SATU CARD UTAMA --}}

            <section class="sa-panel mf-panel">

                @foreach($sections as $section)

                    {{-- SUBBAGIAN FORM --}}

                    <div class="mf-section">

                        <div class="mf-section-head">

                            <h2 class="mf-section-title">

                                <i class="bi bi-{{ $section['icon'] }}"></i>

                                {{ $section['title'] }}

                            </h2>

                            <p class="mf-section-desc">

                                {{ $section['description'] }}

                            </p>

                        </div>

                        {{-- INPUT SATU KOLOM --}}

                        <div class="mf-grid">

                            @foreach($section['fields'] as $field)

                                @php

                                    $name = $field['name'];

                                    $invalid = $errors->has($name);

                                @endphp

                                <div class="mf-field">

                                    {{-- LABEL INPUT --}}

                                    <label class="sa-label"

                                           for="{{ $name }}">

                                        {{ $field['label'] }}

                                        @if($field['required'])

                                            <span class="sa-required">
                                                *
                                            </span>

                                        @endif

                                    </label>

                                    {{-- INPUT --}}

                                    <input

                                        type="{{ $field['type'] }}"

                                        id="{{ $name }}"

                                        name="{{ $name }}"

                                        class="sa-input
                                            {{ $invalid
                                                ? 'mf-invalid'
                                                : '' }}"

                                        value="{{ old($name) }}"

                                        placeholder="{{ $field['placeholder'] }}"

                                        maxlength="{{ $field['max'] }}"

                                        @if(isset($field['inputmode']))

                                            inputmode="{{ $field['inputmode'] }}"

                                        @endif

                                        @if($invalid)

                                            aria-invalid="true"

                                            aria-describedby="error-{{ $name }}"

                                        @endif

                                        @required($field['required'])>

                                    {{-- PESAN ERROR INPUT --}}

                                    @error($name)

                                        <div class="mf-error"

                                             id="error-{{ $name }}">

                                            {{ $message }}

                                        </div>

                                    @enderror

                                </div>

                            @endforeach

                        </div>

                    </div>

                @endforeach

                {{-- =================================================
                     FOOTER FORM
                ================================================= --}}

                <div class="mf-footer">

                    <p class="mf-footer-note">

                        Kolom bertanda

                        <span class="sa-required">*</span>

                        wajib diisi.

                    </p>

                    <div class="mf-actions">

                        {{-- TOMBOL BATAL --}}

                        <a href="{{ route('admin.mahasiswa.index') }}"

                           class="sa-btn sa-btn-light">

                            Batal

                        </a>

                        {{-- TOMBOL SIMPAN --}}

                        <button type="submit"

                                class="sa-btn sa-btn-primary">

                            <i class="bi bi-save"></i>

                            Simpan Mahasiswa

                        </button>

                    </div>

                </div>

            </section>

        </form>

    </div>

</div>

@endsection
