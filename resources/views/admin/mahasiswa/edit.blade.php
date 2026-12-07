
@extends('layouts.admin')

@section('title', 'Edit Mahasiswa - SIMASTA')
@section('page-title', 'Edit Mahasiswa')

@section('content')

<style>
    .mf-wrap {
        max-width: 1000px;
    }

    .mf-grid {
        display: grid;
        grid-template-columns: repeat(2,minmax(0,1fr));
        gap: 18px 20px;
    }

    .mf-full {
        grid-column: 1 / -1;
    }

    .mf-field {
        min-width: 0;
    }

    .mf-error {
        color: var(--sa-danger);
        font-size: 11px;
        margin-top: 6px;
    }

    .mf-invalid {
        border-color: var(--sa-danger);
    }

    .mf-readonly {
        background: #f8fafc;
        color: var(--sa-muted);
        cursor: default;
    }

    .mf-footer {
        display: flex;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 10px;
        padding-top: 20px;
        border-top: 1px solid var(--sa-border);
    }

    @media(max-width:650px) {
        .mf-grid {
            grid-template-columns: 1fr;
        }

        .mf-footer .sa-btn {
            width: 100%;
        }
    }
</style>

@php
    $akunTerhubung = $mahasiswa->user_id !== null;

    $sections = [
        [
            'title' => 'Identitas Mahasiswa',
            'description' => 'Nama lengkap dan nomor induk mahasiswa.',
            'icon' => 'person-vcard',
            'fields' => [
                ['nama', 'Nama Lengkap', 'text', 255, true, true, 'Masukkan nama lengkap'],
                ['nim', 'NIM', 'text', 50, true, false, 'Masukkan NIM'],
            ],
        ],

        [
            'title' => 'Informasi Kontak',
            'description' => 'Kontak mahasiswa yang dapat dihubungi.',
            'icon' => 'telephone',
            'fields' => [
                ['email', 'Email', 'email', 255, true, false, 'nama@email.com'],
                ['no_telepon', 'Nomor Telepon', 'tel', 20, false, false, '081234567890'],
            ],
        ],

        [
            'title' => 'Informasi Akademik',
            'description' => 'Perguruan tinggi, program studi, dan angkatan.',
            'icon' => 'mortarboard',
            'fields' => [
                ['perguruan_tinggi', 'Perguruan Tinggi', 'text', 255, true, false, 'Nama perguruan tinggi'],
                ['program_studi', 'Program Studi', 'text', 255, true, false, 'Nama program studi'],
                ['semester', 'Semester', 'text', 20, false, false, 'Contoh: 5'],
                ['tahun_angkatan', 'Tahun Angkatan', 'text', 20, false, false, 'Contoh: 2024'],
            ],
        ],
    ];
@endphp

<div class="sa-page">

    {{-- HEADER --}}

    <header class="sa-hero">

        <div>

            <h1>Edit Mahasiswa</h1>

            <p>
                Perbarui informasi mahasiswa yang terdaftar di SIMASTA.
            </p>

        </div>

        <a href="{{ route('admin.mahasiswa.show', $mahasiswa) }}"
           class="sa-btn sa-btn-light">

            <i class="bi bi-arrow-left"></i>
            Kembali

        </a>

    </header>

    <div class="mf-wrap">

        {{-- INFORMASI MAHASISWA --}}

        <section class="sa-panel">

            <div class="sa-student">

                <div class="sa-avatar">

                    {{ mb_strtoupper(mb_substr($mahasiswa->nama ?: 'M', 0, 1)) }}

                </div>

                <div style="flex:1">

                    <div class="sa-table-title">
                        {{ $mahasiswa->nama }}
                    </div>

                    <div class="sa-muted">
                        NIM: {{ $mahasiswa->nim ?: '—' }}
                    </div>

                </div>

                <span class="sa-badge sa-status-default">

                    {{ $akunTerhubung
                        ? 'Akun Terhubung'
                        : 'Data Manual' }}

                </span>

            </div>

        </section>

        @if($akunTerhubung)

            <div class="sa-alert sa-alert-info">

                <i class="bi bi-shield-check"></i>

                Data mahasiswa sudah terhubung ke akun SIMASTA.
                Perubahan profil tidak mengubah password,
                akun login, atau riwayat pengajuan magang.

            </div>

        @endif

        @if($errors->any())

            <div class="sa-alert sa-alert-error" role="alert">

                <strong>Data belum dapat diperbarui.</strong>

                <ul style="padding-left:20px;margin-top:8px">

                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach

                </ul>

            </div>

        @endif

        {{-- FORM EDIT --}}

        <form method="POST"
              action="{{ route('admin.mahasiswa.update', $mahasiswa) }}">

            @csrf
            @method('PUT')

            @foreach($sections as $section)

                <section class="sa-panel">

                    <div class="sa-panel-head">

                        <div>

                            <h2>

                                <i class="bi bi-{{ $section['icon'] }}"></i>

                                {{ $section['title'] }}

                            </h2>

                            <p class="sa-panel-description">

                                {{ $section['description'] }}

                            </p>

                        </div>

                    </div>

                    <div class="mf-grid">

                        @foreach($section['fields'] as [
                            $name,
                            $label,
                            $type,
                            $max,
                            $required,
                            $full,
                            $placeholder
                        ])

                            @php
                                $readonly = $name === 'email'
                                    && $akunTerhubung;

                                $value = $readonly
                                    ? $mahasiswa->{$name}
                                    : old($name, $mahasiswa->{$name});
                            @endphp

                            <div class="mf-field {{ $full ? 'mf-full' : '' }}">

                                <label class="sa-label"
                                       for="{{ $name }}">

                                    {{ $label }}

                                    @if($required)
                                        <span class="sa-required">*</span>
                                    @endif

                                </label>

                                @if($type === 'textarea')

                                    <textarea
                                        id="{{ $name }}"
                                        name="{{ $name }}"
                                        class="sa-textarea @error($name) mf-invalid @enderror"
                                        placeholder="{{ $placeholder }}"

                                        @if($errors->has($name))
                                            aria-invalid="true"
                                            aria-describedby="error-{{ $name }}"
                                        @endif

                                        @required($required)>{{ $value }}</textarea>

                                @else

                                    <input type="{{ $type }}"
                                           name="{{ $name }}"
                                           id="{{ $name }}"
                                           class="sa-input
                                           {{ $readonly ? 'mf-readonly' : '' }}
                                           @error($name) mf-invalid @enderror"
                                           value="{{ $value }}"
                                           placeholder="{{ $placeholder }}"

                                           @if($max)
                                               maxlength="{{ $max }}"
                                           @endif

                                           @if(in_array($name, ['semester', 'tahun_angkatan']))
                                               inputmode="numeric"
                                           @endif

                                           @if($readonly)
                                               readonly
                                           @endif

                                           @if($errors->has($name))
                                               aria-invalid="true"
                                               aria-describedby="error-{{ $name }}"
                                           @endif

                                           @required($required)>

                                @endif

                                @if($readonly)

                                    <p class="sa-muted" style="margin-top:7px">

                                        Email akun tidak dapat diubah
                                        melalui form administrasi ini.

                                    </p>

                                @endif

                                @error($name)

                                    <div class="mf-error"
                                         id="error-{{ $name }}">

                                        {{ $message }}

                                    </div>

                                @enderror

                            </div>

                        @endforeach

                    </div>

                </section>

            @endforeach

            <div class="sa-panel">

                <p class="sa-muted" style="margin-bottom:16px">

                    Periksa kembali seluruh data sebelum menyimpan perubahan.

                </p>

                <div class="mf-footer">

                    <a href="{{ route('admin.mahasiswa.show', $mahasiswa) }}"
                       class="sa-btn sa-btn-light">

                        Batal

                    </a>

                    <button type="submit"
                            class="sa-btn sa-btn-primary">

                        <i class="bi bi-save"></i>
                        Simpan Perubahan

                    </button>

                </div>

            </div>

        </form>

    </div>

</div>

@endsection
