
@extends('layouts.admin')

@section('title', 'Detail Pengajuan Magang - SIMASTA')
@section('page-title', 'Detail Pengajuan Magang')

@section('content')

@php
    $mhs = $pengajuan->user?->mahasiswa;

    $nama = $mhs?->nama
        ?: ($pengajuan->user?->name ?? 'Mahasiswa');

    $tanggal = fn ($nilai) => $nilai
        ? \Illuminate\Support\Carbon::parse($nilai)
            ->locale('id')->translatedFormat('d M Y')
        : '—';

    $jumlahDokumen = $dokumen
        ->where('tersedia', true)->count();

    $lengkap = $jumlahDokumen === 3;

    $bisaDiproses = in_array(
        $pengajuan->status,
        ['diproses', 'diverifikasi'],
        true
    );

    $statusClass = isset($statusLabels[$pengajuan->status])
        ? $pengajuan->status
        : 'default';

    $pelaksanaanLabels = [
        'belum_mulai' => 'Belum Mulai',
        'berlangsung' => 'Sedang Magang',
        'selesai' => 'Selesai Magang',
    ];

    $inisial = collect(
        preg_split('/\s+/', trim($nama))
    )
        ->filter()
        ->take(2)
        ->map(fn ($kata) =>
            mb_strtoupper(mb_substr($kata, 0, 1))
        )
        ->implode('');
@endphp

<style>
    .pd-grid {
        display: grid;
        grid-template-columns:
            minmax(0,1.5fr)
            minmax(300px,1fr);
        gap: 20px;
        align-items: start;
    }

    .pd-identity {
        display: flex;
        align-items: center;
        gap: 15px;
        padding-bottom: 20px;
        margin-bottom: 20px;
        border-bottom: 1px solid var(--sa-border);
    }

    .pd-identity .sa-avatar {
        width: 52px;
        height: 52px;
        font-size: 17px;
        border-radius: 12px;
    }

    .pd-fields {
        display: grid;
        grid-template-columns: repeat(2,minmax(0,1fr));
        gap: 20px 16px;
    }

    .pd-field {
        min-width: 0;
    }

    .pd-field small {
        display: block;
        font-size: 12px;
        color: var(--sa-muted);
        margin-bottom: 6px;
    }

    .pd-field strong {
        display: block;
        color: var(--sa-text);
        font-size: 13px;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .pd-separator {
        border: 0;
        border-top: 1px solid var(--sa-border);
        margin: 20px 0;
    }

    .pd-note {
        padding: 14px;
        border: 1px solid var(--sa-border);
        border-radius: 9px;
        background: #f8fafc;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        font-size: 13px;
        line-height: 1.7;
    }

    .pd-doc {
        padding: 16px;
        border: 1px solid var(--sa-border);
        border-radius: 11px;
        margin-bottom: 12px;
        background: #fff;
    }

    .pd-doc-name {
        font-weight: 700;
        font-size: 13px;
        color: var(--sa-heading);
    }

    .pd-doc-url {
        min-height: 36px;
        height: 36px;
        padding: 8px 12px;
        background: #f8fafc;
        font-size: 11px;
        margin-top: 13px;
        text-overflow: ellipsis;
    }

    .pd-doc-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 8px;
        margin-top: 12px;
    }

    .pd-doc-actions .sa-btn {
        min-width: 110px;
    }

    .pd-form {
        padding-top: 20px;
        border-top: 1px solid var(--sa-border);
        margin-top: 20px;
    }

    .pd-form h3 {
        font-size: 15px;
        color: var(--sa-heading);
        margin-bottom: 18px;
    }

    .pd-hint {
        font-size: 11px;
        color: var(--sa-muted);
        line-height: 1.7;
        margin-top: 7px;
    }

    .pd-toast {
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

    .pd-toast[hidden] {
        display: none !important;
    }

    @media(max-width:1100px) {
        .pd-grid {
            grid-template-columns: 1fr;
        }
    }

    @media(max-width:650px) {
        .pd-fields {
            grid-template-columns: 1fr;
        }

        .pd-toast {
            top: 15px;
            right: 15px;
        }
    }
</style>

<div class="sa-page">

    {{-- HEADER --}}

    <header class="sa-hero">

        <div>
            <h1>Detail Pengajuan Magang</h1>

            <p>
                Informasi mahasiswa, periode magang,
                dokumen persyaratan, dan keputusan pengajuan.
            </p>
        </div>

        <a href="{{ route('admin.pengajuan.index') }}"
           class="sa-btn sa-btn-light">

            <i class="bi bi-arrow-left"></i>
            Kembali ke Daftar

        </a>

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

            <ul style="padding-left:20px;margin-top:7px">

                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach

            </ul>

        </div>

    @endif

    {{-- KONTEN UTAMA --}}

    <div class="pd-grid">

        {{-- KOLOM KIRI --}}

        <div>

            {{-- IDENTITAS MAHASISWA --}}

            <section class="sa-panel">

                <div class="sa-panel-head">

                    <h2>
                        <i class="bi bi-person-vcard"></i>
                        Identitas Mahasiswa
                    </h2>

                    @if($mhs)

                        <a href="{{ route('admin.mahasiswa.show', $mhs) }}"
                           class="sa-link">

                            Lihat Profil
                            <i class="bi bi-arrow-right"></i>

                        </a>

                    @endif

                </div>

                <div class="pd-identity">

                    <x-avatar class="sa-avatar" :mahasiswa="$mhs" :nama="$nama" />

                    <div>
                        <div style="font-size:16px;font-weight:700;color:var(--sa-heading)">
                            {{ $nama }}
                        </div>

                        <div class="sa-muted">
                            {{ $mhs?->perguruan_tinggi ?: '—' }}
                        </div>
                    </div>

                </div>

                <div class="pd-fields">

                    @foreach([
                        'Nama Lengkap' => $nama,

                        'NIM' =>
                            $mhs?->nim ?: '—',

                        'Email' =>
                            $mhs?->email ?: ($pengajuan->user?->email ?? '—'),

                        'Nomor HP / WhatsApp' =>
                            $mhs?->no_wa ?: ($mhs?->no_telepon ?: '—'),

                        'Perguruan Tinggi' =>
                            $mhs?->perguruan_tinggi ?: '—',

                        'Program Studi' =>
                            $mhs?->program_studi ?: '—',

                        'Semester' =>
                            $mhs?->semester ?: '—',

                        'Tahun Angkatan' =>
                            $mhs?->tahun_angkatan ?: '—',

                        'Dosen Pembimbing Kampus' =>
                            $mhs?->dosen_pembimbing ?: '—',

                        'No. HP Dosen Pembimbing' =>
                            $mhs?->no_wa_dosen ?: ($mhs?->no_telp_dosen ?: '—'),

                    ] as $label => $value)

                        <div class="pd-field">
                            <small>{{ $label }}</small>
                            <strong>{{ $value }}</strong>
                        </div>

                    @endforeach

                </div>

            </section>

            {{-- INFORMASI PENGAJUAN --}}

            <section class="sa-panel">

                <div class="sa-panel-head">

                    <h2>
                        <i class="bi bi-calendar3"></i>
                        Informasi Pengajuan
                    </h2>

                </div>

                <div class="pd-fields">

                    @foreach([
                        'Instansi Tujuan' =>
                            $pengajuan->instansi ?: 'BPS Kota Batu',

                        'Tanggal Pengajuan' =>
                            $tanggal($pengajuan->created_at),

                        'Mulai Magang (Rencana)' =>
                            $tanggal($pengajuan->periode_mulai),

                        'Selesai Magang (Rencana)' =>
                            $tanggal($pengajuan->periode_selesai),

                        'Durasi Magang' =>
                            $pengajuan->durasi_bulan
                                ? $pengajuan->durasi_bulan.' bulan'
                                : '—',

                        'Status Pelaksanaan' =>
                            $pengajuan->status === 'diterima'
                                ? ($pelaksanaanLabels[$pengajuan->status_pelaksanaan] ?? '—')
                                : 'Belum diterima',

                        'Mulai Aktual' =>
                            $tanggal($pengajuan->tanggal_mulai_aktual),

                        'Selesai Aktual' =>
                            $tanggal($pengajuan->tanggal_selesai_aktual),

                    ] as $label => $value)

                        <div class="pd-field">
                            <small>{{ $label }}</small>
                            <strong>{{ $value }}</strong>
                        </div>

                    @endforeach

                </div>

                <hr class="pd-separator">

                <div class="sa-label">
                    Maksud dan Tujuan Magang
                </div>

                <div class="pd-note">{{ $pengajuan->tujuan_magang ?: ($pengajuan->motivasi ?: '—') }}</div>

                @if(filled($pengajuan->keterangan_tambahan))

                    <div style="margin-top:18px">

                        <div class="sa-label">
                            Keterangan Tambahan
                        </div>

                        <div class="pd-note">{{ $pengajuan->keterangan_tambahan }}</div>

                    </div>

                @endif

            </section>

            {{-- DOKUMEN PERSYARATAN --}}

            <section class="sa-panel">

                <div class="sa-panel-head">

                    <div>

                        <h2>
                            <i class="bi bi-folder2-open"></i>
                            Dokumen Persyaratan
                        </h2>

                        <p class="sa-panel-description">
                            Periksa CV, surat pengantar, dan proposal magang.
                        </p>

                    </div>

                    <span class="sa-badge
                        {{ $lengkap
                            ? 'sa-status-diterima'
                            : 'sa-status-diproses' }}">

                        {{ $jumlahDokumen }}/3 Dokumen

                    </span>

                </div>

                <div class="sa-alert
                    {{ $lengkap ? 'sa-alert-info' : 'sa-alert-error' }}">

                    @if($lengkap)

                        Seluruh dokumen tersedia.
                        Pastikan dokumen dapat dibuka dan isinya sesuai.

                    @else

                        Dokumen belum lengkap.
                        Verifikasi dan penerimaan belum dapat dilakukan.

                    @endif

                </div>

                @foreach($dokumen as $d)

                    <div class="pd-doc">

                        <div class="sa-student">

                            <div class="sa-avatar">

                                <i class="bi {{ $d['icon'] }}"
                                   style="font-size:19px"></i>

                            </div>

                            <div>

                                <div class="pd-doc-name">
                                    {{ $d['judul'] }}
                                </div>

                                <div class="sa-muted"
                                     style="color:{{ $d['tersedia'] ? '#059669' : '#b45309' }}">

                                    {{ $d['status'] }}

                                </div>

                            </div>

                        </div>

                        <input type="text"
                               class="sa-input pd-doc-url"
                               value="{{ $d['informasi'] }}"
                               aria-label="Informasi {{ $d['judul'] }}"
                               readonly>

                        <div class="pd-doc-actions">

                            <button type="button"
                                    class="sa-btn sa-btn-light sa-btn-small"

                                    @if($d['drive'])
                                        data-pd-copy="{{ $d['link'] }}"
                                    @else
                                        disabled
                                        title="Tidak memiliki link Google Drive"
                                    @endif>

                                <i class="bi bi-copy"></i>
                                Salin Link

                            </button>

                            @if($d['tersedia'])

                                <a href="{{ route('admin.pengajuan.dokumen', [$pengajuan, $d['jenis']]) }}"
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

                <p class="pd-hint">

                    <i class="bi bi-info-circle"></i>

                    Dokumen Google Drive harus dibagikan
                    kepada akun Google Admin agar dapat diperiksa.
                    Dokumen PDF lama tetap dapat dibuka melalui SIMASTA.

                </p>

            </section>

        </div>

        {{-- KOLOM KANAN --}}

        <div>

            {{-- STATUS DAN KEPUTUSAN --}}

            <section class="sa-panel">

                <div class="sa-panel-head">

                    <h2>
                        <i class="bi bi-clipboard-check"></i>
                        Status & Keputusan
                    </h2>

                </div>

                <span class="sa-badge sa-status-{{ $statusClass }}">

                    {{ $statusLabels[$pengajuan->status] ?? 'Tidak diketahui' }}

                </span>

                @if(filled($pengajuan->catatan_admin))

                    <div style="margin-top:18px">

                        <div class="sa-label">
                            Catatan Admin
                        </div>

                        <div class="pd-note">{{ $pengajuan->catatan_admin }}</div>

                    </div>

                @endif

                @if($bisaDiproses)

                    @if(!$lengkap)

                        <div class="sa-alert sa-alert-error"
                             style="margin-top:18px">

                            Dokumen harus lengkap sebelum
                            diverifikasi atau diterima.

                        </div>

                    @endif

                    @if($pengajuan->status === 'diproses')

                        <form method="POST"
                              action="{{ route('admin.pengajuan.verifikasi', $pengajuan) }}"
                              style="margin-top:20px">

                            @csrf

                            <button type="submit"
                                    class="sa-btn sa-btn-success"
                                    @disabled(!$lengkap)>

                                <i class="bi bi-check2-circle"></i>
                                Verifikasi Berkas

                            </button>

                        </form>

                    @endif

                    {{-- TERIMA PENGAJUAN: hanya setelah berkas diverifikasi (satu tombol per tahap) --}}

                    @if($pengajuan->status === 'diverifikasi')

                    <form method="POST"
                          action="{{ route('admin.pengajuan.terima', $pengajuan) }}"
                          class="pd-form">

                        @csrf

                        <h3>Terima & Tentukan Penempatan</h3>

                        @if($timKerjas->isEmpty() || $pembimbings->isEmpty())

                            <div class="sa-alert sa-alert-error">

                                Master tim kerja atau pembimbing
                                belum tersedia.

                            </div>

                        @endif

                        <div class="sa-field">

                            <label class="sa-label"
                                   for="pdTim">

                                Tim Kerja
                                <span class="sa-required">*</span>

                            </label>

                            <select name="tim_kerja_id"
                                    id="pdTim"
                                    class="sa-select"
                                    required>

                                <option value="">Pilih Tim Kerja</option>

                                @foreach($timKerjas as $tim)

                                    <option value="{{ $tim->id }}"
                                            data-jobdesk="{{ $tim->jobdesk ?? '' }}"
                                            @selected(
                                                (string) old(
                                                    'tim_kerja_id',
                                                    $pengajuan->tim_kerja_id
                                                ) === (string) $tim->id
                                            )>

                                        {{ $tim->nama }}

                                    </option>

                                @endforeach

                            </select>

                        </div>

                        <div class="sa-field">

                            <label class="sa-label"
                                   for="pdPembimbing">

                                Pembimbing Lapangan
                                <span class="sa-required">*</span>

                            </label>

                            <select name="pembimbing_id"
                                    id="pdPembimbing"
                                    class="sa-select"
                                    required>

                                <option value="">Pilih Pembimbing</option>

                                @foreach($pembimbings as $pb)

                                    <option value="{{ $pb->id }}"
                                            @selected(
                                                (string) old(
                                                    'pembimbing_id',
                                                    $pengajuan->pembimbing_id
                                                ) === (string) $pb->id
                                            )>

                                        {{ $pb->nama }}

                                    </option>

                                @endforeach

                            </select>

                            <p class="pd-hint">
                                Pembimbing dapat dipilih lintas tim.
                            </p>

                        </div>

                        <div class="sa-field">

                            <label class="sa-label"
                                   for="pdJobdesk">

                                Jobdesk Magang
                                <span class="sa-required">*</span>

                            </label>

                            <textarea name="jobdesk"
                                      id="pdJobdesk"
                                      class="sa-textarea"
                                      maxlength="2000"
                                      required>{{ old('jobdesk', $pengajuan->jobdesk ?: $pengajuan->timKerja?->jobdesk) }}</textarea>

                            <p class="pd-hint">

                                Jobdesk terisi otomatis berdasarkan
                                tim kerja dan dapat diedit.

                            </p>

                        </div>

                        <button type="submit"
                                class="sa-btn sa-btn-primary"
                                style="width:100%"
                                @disabled(
                                    !$lengkap
                                    || $timKerjas->isEmpty()
                                    || $pembimbings->isEmpty()
                                )>

                            <i class="bi bi-check-circle"></i>
                            Terima Pengajuan

                        </button>

                    </form>

                    @else

                        <p class="pd-hint" style="margin-top:10px">
                            Setelah berkas diverifikasi, formulir penerimaan
                            (tim kerja, pembimbing, dan jobdesk) akan muncul di sini.
                        </p>

                    @endif

                    {{-- TOLAK PENGAJUAN --}}

                    <form method="POST"
                          action="{{ route('admin.pengajuan.tolak', $pengajuan) }}"
                          class="pd-form">

                        @csrf

                        <h3>Tolak Pengajuan</h3>

                        <div class="sa-field">

                            <label class="sa-label"
                                   for="pdCatatan">

                                Alasan Penolakan
                                <span class="sa-required">*</span>

                            </label>

                            <textarea name="catatan_admin"
                                      id="pdCatatan"
                                      class="sa-textarea"
                                      minlength="5"
                                      maxlength="1000"
                                      required
                                      placeholder="Tuliskan alasan penolakan...">{{ old('catatan_admin') }}</textarea>

                            <p class="pd-hint">
                                Alasan penolakan akan terlihat oleh mahasiswa.
                            </p>

                        </div>

                        <button type="submit"
                                class="sa-btn sa-btn-danger"
                                style="width:100%">

                            <i class="bi bi-x-circle"></i>
                            Tolak Pengajuan

                        </button>

                    </form>

                @endif

            </section>

            {{-- INFORMASI PENEMPATAN --}}

            @if($pengajuan->status === 'diterima')

                <section class="sa-panel">

                    <div class="sa-panel-head">

                        <h2>
                            <i class="bi bi-diagram-3"></i>
                            Informasi Penempatan
                        </h2>

                    </div>

                    <div class="pd-fields">

                        <div class="pd-field">

                            <small>Tim Kerja</small>

                            <strong>
                                {{ $pengajuan->timKerja?->nama ?: 'Belum ditentukan' }}
                            </strong>

                        </div>

                        <div class="pd-field">

                            <small>Pembimbing Lapangan</small>

                            <strong>
                                {{ $pengajuan->pembimbingRef?->nama
                                    ?: ($pengajuan->pembimbing ?: 'Belum ditentukan') }}
                            </strong>

                        </div>

                        <div class="pd-field">

                            <small>Status Pelaksanaan</small>

                            <strong>
                                {{ $pelaksanaanLabels[$pengajuan->status_pelaksanaan] ?? '—' }}
                            </strong>

                        </div>

                    </div>

                    <hr class="pd-separator">

                    <div class="sa-label">
                        Jobdesk Magang
                    </div>

                    <div class="pd-note">{{ $pengajuan->jobdesk ?: '—' }}</div>

                    <div style="margin-top:18px">

                        <a href="{{ route('admin.penempatan.index', ['q' => $nama]) }}"
                           class="sa-btn sa-btn-primary">

                            <i class="bi bi-briefcase"></i>
                            Lihat Penempatan

                        </a>

                    </div>

                </section>

            @endif

        </div>

    </div>

    {{-- NOTIFIKASI COPY --}}

    <div id="pdToast"
         class="pd-toast sa-alert sa-alert-success"
         role="status"
         aria-live="polite"
         hidden>
    </div>

</div>

<script>
(function () {

    'use strict';

    const tim = document.getElementById('pdTim');
    const jobdesk = document.getElementById('pdJobdesk');

    if (tim && jobdesk) {

        tim.addEventListener('change', () => {

            jobdesk.value =
                tim.selectedOptions[0]?.dataset.jobdesk
                || '';

        });

    }

    let toastTimer = null;

    function tampilkanToast(message, success = true) {

        const toast = document.getElementById('pdToast');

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

    document.querySelectorAll('[data-pd-copy]')
        .forEach(button => {

            button.addEventListener('click', async () => {

                const value = button.dataset.pdCopy;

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

})();
</script>

@endsection
