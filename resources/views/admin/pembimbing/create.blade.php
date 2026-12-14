
@extends('layouts.admin')

@php

    $edit = isset($pembimbing);

    $timTerkunci = $timTerkunci ?? false;

    $judul = $edit
        ? 'Edit Pembimbing'
        : 'Tambah Pembimbing';

    $timTerpilih = $timTerkunci
        ? ($pembimbing->tim_kerja_id ?? '')
        : old(
            'tim_kerja_id',
            $pembimbing->tim_kerja_id ?? ''
        );

    $inisial = $edit
        ? collect(
            preg_split(
                '/\s+/',
                trim($pembimbing->nama ?: 'P')
            )
        )
            ->filter()
            ->take(2)
            ->map(fn ($kata) =>
                mb_strtoupper(mb_substr($kata, 0, 1))
            )
            ->implode('')
        : '';

@endphp

@section('title', $judul . ' - SIMASTA')
@section('page-title', $judul)

@section('content')

<style>

    /* =========================================
       FORM PEMBIMBING
    ========================================= */

    .pf-panel {
        width: 100%;
        max-width: 100%;
        padding: 26px;
    }

    .pf-profile {
        display: flex;
        align-items: center;
        gap: 15px;
        flex-wrap: wrap;

        padding-bottom: 22px;
        margin-bottom: 22px;

        border-bottom: 1px solid #e2e8f0;
    }

    .pf-profile .sa-avatar {
        width: 48px;
        height: 48px;
        font-size: 16px;
    }

    .pf-profile-info {
        flex: 1;
        min-width: 0;
    }

    .pf-profile-name {
        color: #163f71;
        font-weight: 700;
        font-size: 15px;
        margin-bottom: 5px;
        overflow-wrap: anywhere;
    }

    .pf-profile-team {
        color: #64748b;
        font-size: 12px;
        line-height: 1.6;
    }

    .pf-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 20px;
    }

    .pf-field {
        min-width: 0;
        width: 100%;
    }

    .pf-field .sa-label {
        margin-bottom: 8px;
        font-size: 13px;
        font-weight: 600;
    }

    .pf-field .sa-input,
    .pf-field .sa-select {
        width: 100%;
        min-height: 43px;
        padding: 11px 13px;
        font-size: 13px;
        border-radius: 9px;
    }

    .pf-field .sa-input::placeholder {
        color: #94a3b8;
    }

    .pf-field .sa-select:disabled {
        color: #64748b;
        background: #f8fafc;
        cursor: not-allowed;
        opacity: 1;
    }

    .pf-hint {
        color: #64748b;
        font-size: 11px;
        margin-top: 7px;
        line-height: 1.7;
    }

    .pf-optional {
        color: #94a3b8;
        font-size: 11px;
        font-weight: 400;
    }

    .pf-field .pf-invalid {
        border-color: #dc2626;
    }

    .pf-error {
        color: #dc2626;
        font-size: 11px;
        margin-top: 6px;
        line-height: 1.6;
    }

    .pf-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;

        margin-top: 26px;
        padding-top: 20px;

        border-top: 1px solid #e2e8f0;
    }

    .pf-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 10px;
    }

    .pf-actions .sa-btn {
        min-height: 40px;
    }

    .pf-footer-note {
        color: #64748b;
        font-size: 11px;
        line-height: 1.6;
    }

    @media(max-width:650px) {

        .pf-panel {
            padding: 18px;
        }

        .pf-grid {
            gap: 16px;
        }

        .pf-footer {
            flex-direction: column;
            align-items: stretch;
        }

        .pf-actions {
            width: 100%;
        }

        .pf-actions .sa-btn {
            flex: 1;
        }
    }

</style>

<div class="sa-page">

    {{-- HEADER --}}

    <header class="sa-hero">

        <div>

            <h1>{{ $judul }}</h1>

            <p>

                {{ $edit
                    ? 'Perbarui informasi pembimbing lapangan.'
                    : 'Tambahkan pegawai yang ditugaskan sebagai pembimbing magang.' }}

            </p>

        </div>

        <a href="{{ route('admin.pembimbing.index') }}"
           class="sa-btn sa-btn-light">

            <i class="bi bi-arrow-left"></i>

            Kembali

        </a>

    </header>

    {{-- VALIDASI --}}

    @if($errors->any())

        <div class="sa-alert sa-alert-error"
             role="alert">

            <strong>

                Data belum dapat disimpan.

            </strong>

            <ul style="margin:8px 0 0;padding-left:20px">

                @foreach($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif

    {{-- FORM GABUNGAN TAMBAH DAN EDIT --}}

    <form method="POST"
          action="{{ $edit
              ? route('admin.pembimbing.update', $pembimbing)
              : route('admin.pembimbing.simpan') }}">

        @csrf

        @if($edit)

            @method('PUT')

        @endif

        <section class="sa-panel pf-panel">

            {{-- PROFIL KHUSUS EDIT --}}

            @if($edit)

                <div class="pf-profile">

                    <div class="sa-avatar">

                        {{ $inisial }}

                    </div>

                    <div class="pf-profile-info">

                        <div class="pf-profile-name">

                            {{ $pembimbing->nama }}

                        </div>

                        <div class="pf-profile-team">

                            {{ $pembimbing->timKerja?->nama
                                ?? 'Tanpa Tim Kerja Tetap' }}

                        </div>

                    </div>

                    <span class="sa-badge sa-status-default">

                        Pembimbing Lapangan

                    </span>

                </div>

            @endif

            <div class="sa-panel-head">

                <div>

                    <h2>

                        <i class="bi bi-person-vcard"></i>

                        Informasi Pembimbing

                    </h2>

                    <p class="sa-panel-description">

                        Lengkapi identitas dan tim kerja pembimbing.

                    </p>

                </div>

            </div>

            {{-- INPUT SATU KOLOM --}}

            <div class="pf-grid">

                {{-- NAMA --}}

                <div class="pf-field">

                    <label for="nama"
                           class="sa-label">

                        Nama Lengkap

                        <span class="sa-required">*</span>

                    </label>

                    <input type="text"
                           id="nama"
                           name="nama"
                           class="sa-input
                           @error('nama') pf-invalid @enderror"
                           value="{{ old('nama', $pembimbing->nama ?? '') }}"
                           placeholder="Masukkan nama lengkap pembimbing"
                           maxlength="150"
                           @error('nama')
                               aria-invalid="true"
                               aria-describedby="error-nama"
                           @enderror
                           required>

                    @error('nama')

                        <div class="pf-error"
                             id="error-nama">

                            {{ $message }}

                        </div>

                    @enderror

                </div>

                {{-- NIP --}}

                <div class="pf-field">

                    <label for="nip"
                           class="sa-label">

                        NIP

                        <span class="pf-optional">

                            (Opsional)

                        </span>

                    </label>

                    <input type="text"
                           id="nip"
                           name="nip"
                           class="sa-input
                           @error('nip') pf-invalid @enderror"
                           maxlength="50"
                           inputmode="numeric"
                           value="{{ old('nip', $pembimbing->nip ?? '') }}"
                           placeholder="Masukkan NIP pembimbing"
                           @error('nip')
                               aria-invalid="true"
                               aria-describedby="error-nip"
                           @enderror>

                    <p class="pf-hint">

                        Masukkan NIP resmi apabila tersedia.
                        NIP yang sama tidak boleh digunakan
                        oleh dua pembimbing.

                    </p>

                    @error('nip')

                        <div class="pf-error"
                             id="error-nip">

                            {{ $message }}

                        </div>

                    @enderror

                </div>

                {{-- JABATAN --}}

                <div class="pf-field">

                    <label for="jabatan" class="sa-label">
                        Jabatan
                        <span class="pf-optional">(Opsional)</span>
                    </label>

                    <input type="text"
                           id="jabatan"
                           name="jabatan"
                           class="sa-input @error('jabatan') pf-invalid @enderror"
                           maxlength="150"
                           value="{{ old('jabatan', $pembimbing->jabatan ?? '') }}"
                           placeholder="Contoh: Statistisi Ahli Muda">

                    <p class="pf-hint">Jabatan fungsional pembimbing di BPS Kota Batu.</p>

                    @error('jabatan')
                        <div class="pf-error">{{ $message }}</div>
                    @enderror

                </div>

                {{-- NOMOR HP --}}

                <div class="pf-field">

                    <label for="no_hp" class="sa-label">
                        Nomor HP
                        <span class="pf-optional">(Opsional)</span>
                    </label>

                    <input type="text"
                           id="no_hp"
                           name="no_hp"
                           class="sa-input @error('no_hp') pf-invalid @enderror"
                           maxlength="20" inputmode="tel"
                           value="{{ old('no_hp', $pembimbing->no_hp ?? '') }}"
                           placeholder="Contoh: 081234567890">

                    <p class="pf-hint">Nomor yang bisa dihubungi mahasiswa bimbingan.</p>

                    @error('no_hp')
                        <div class="pf-error">{{ $message }}</div>
                    @enderror

                </div>

                {{-- TIM KERJA --}}

                <div class="pf-field">

                    <label for="tim_kerja_id"
                           class="sa-label">

                        Tim Kerja

                    </label>

                    <select id="tim_kerja_id"
                            name="tim_kerja_id"
                            class="sa-select
                            @error('tim_kerja_id') pf-invalid @enderror"

                            @error('tim_kerja_id')
                                aria-invalid="true"
                                aria-describedby="error-tim"
                            @enderror

                            @disabled($timTerkunci)>

                        <option value=""
                            @selected((string) $timTerpilih === '')>

                            Tanpa Tim Kerja Tetap

                        </option>

                        @foreach($timKerjas as $tim)

                            <option value="{{ $tim->id }}"
                                @selected(
                                    (string) $timTerpilih
                                    === (string) $tim->id
                                )>

                                {{ $tim->nama }}

                            </option>

                        @endforeach

                    </select>

                    {{-- Select disabled tidak dikirim browser --}}

                    @if($timTerkunci)

                        <input type="hidden"
                               name="tim_kerja_id"
                               value="{{ $pembimbing->tim_kerja_id }}">

                        <p class="pf-hint">

                            <i class="bi bi-shield-check"></i>

                            Tim Kerja dilindungi karena pembimbing
                            memiliki riwayat penempatan mahasiswa.

                        </p>

                    @else

                        <p class="pf-hint">

                            Pilih tim kerja asal pembimbing.
                            Pilihan tanpa tim tetap dapat digunakan
                            apabila pembimbing tidak memiliki
                            tim kerja yang ditetapkan.

                        </p>

                    @endif

                    @error('tim_kerja_id')

                        <div class="pf-error"
                             id="error-tim">

                            {{ $message }}

                        </div>

                    @enderror

                </div>

            </div>

            {{-- INFORMASI --}}

            <div class="sa-alert sa-alert-info"
                 style="margin-top:22px">

                <i class="bi bi-info-circle"></i>

                Pembimbing yang terdaftar dapat ditugaskan
                pada penempatan mahasiswa magang, termasuk
                penugasan lintas Tim Kerja.

            </div>

            {{-- FOOTER FORM --}}

            <div class="pf-footer">

                <p class="pf-footer-note">

                    Kolom bertanda

                    <span class="sa-required">*</span>

                    wajib diisi.

                </p>

                <div class="pf-actions">

                    <a href="{{ route('admin.pembimbing.index') }}"
                       class="sa-btn sa-btn-light">

                        Batal

                    </a>

                    <button type="submit"
                            class="sa-btn sa-btn-primary">

                        <i class="bi bi-save"></i>

                        {{ $edit
                            ? 'Simpan Perubahan'
                            : 'Simpan Pembimbing' }}

                    </button>

                </div>

            </div>

        </section>

    </form>

</div>

@endsection
