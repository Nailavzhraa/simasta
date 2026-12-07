@extends('layouts.admin')

@section('title', 'Surat Keterangan - SIMASTA')

@section('content')
@php
    $jenis = $jenis ?? 'semua';
    $status = $status ?? 'semua';
    $cari = $cari ?? '';

    $jenisLabels = [
        'loa' => 'Surat Diterima Magang (LoA)',
        'selesai_magang' => 'Surat Keterangan Selesai Magang',
    ];

    $statusLabels = [
        'draft' => 'Menunggu Admin',
        'terbit' => 'Sudah Terbit',
    ];
@endphp

<style>
    .surat-admin {
        color: #334155;
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .surat-admin * {
        box-sizing: border-box;
    }

    .sa-hero {
        background: linear-gradient(
            115deg, #fff 0%, #eaf3ff 65%, #e5f7ee 100%
        );
        border: 1px solid #dbeafe;
        border-radius: 16px;
        padding: 27px;
    }

    .sa-hero h1 {
        margin: 7px 0 9px;
        font-size: 24px;
        font-weight: 800;
        color: #163f71;
    }

    .sa-hero p {
        font-size: 13px;
        line-height: 1.7;
        color: #64748b;
        margin: 0;
    }

    .sa-eyebrow {
        font-size: 11px;
        font-weight: 800;
        color: #2563eb;
        letter-spacing: 1px;
    }

    .sa-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
    }

    .sa-stat,
    .sa-panel {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 13px;
    }

    .sa-stat {
        padding: 20px;
    }

    .sa-stat span {
        display: block;
        font-size: 12px;
        color: #64748b;
        margin-bottom: 8px;
    }

    .sa-stat strong {
        font-size: 26px;
        color: #163f71;
    }

    .sa-panel {
        padding: 22px;
    }

    .sa-title {
        font-size: 17px;
        font-weight: 800;
        color: #163f71;
        margin: 0 0 16px;
    }

    .sa-subtitle {
        font-size: 12px;
        color: #64748b;
        line-height: 1.7;
        margin: -8px 0 17px;
    }

    .sa-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }

    .sa-filter {
        display: grid;
        grid-template-columns: 1.5fr 1fr 1fr auto;
        gap: 12px;
        align-items: end;
    }

    .sa-field label {
        display: block;
        font-size: 12px;
        font-weight: 700;
        color: #475569;
        margin-bottom: 7px;
    }

    .sa-input,
    .sa-select,
    .sa-textarea {
        width: 100%;
        min-height: 42px;
        border: 1px solid #dbe3ee;
        border-radius: 9px;
        padding: 10px 12px;
        background: #f8fafc;
        color: #334155;
        outline: none;
        font-size: 12px;
    }

    .sa-textarea {
        min-height: 86px;
        line-height: 1.7;
        resize: vertical;
    }

    .sa-input:focus,
    .sa-select:focus,
    .sa-textarea:focus {
        background: #fff;
        border-color: #2563eb;
    }

    .sa-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        border: 0;
        border-radius: 9px;
        min-height: 42px;
        padding: 11px 16px;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
        color: #fff;
        background: #2563eb;
    }

    .sa-button:hover {
        color: #fff;
        background: #1d4ed8;
    }

    .sa-button-green {
        background: #059669;
    }

    .sa-button-green:hover {
        background: #047857;
    }

    .sa-badge {
        display: inline-block;
        border-radius: 20px;
        padding: 7px 11px;
        font-size: 11px;
        font-weight: 700;
    }

    .sa-badge-wait {
        color: #c2410c;
        background: #fff7ed;
    }

    .sa-badge-done {
        color: #047857;
        background: #ecfdf5;
    }

    .sa-badge-blue {
        color: #1d4ed8;
        background: #eff6ff;
    }

    .sa-alert {
        padding: 14px 17px;
        border: 1px solid #bfdbfe;
        border-radius: 11px;
        background: #eff6ff;
        color: #1d4ed8;
        font-size: 12px;
        line-height: 1.8;
    }

    .sa-alert-error {
        background: #fef2f2;
        border-color: #fecaca;
        color: #b91c1c;
    }

    .sa-item {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        margin-bottom: 15px;
        overflow: hidden;
        background: #fff;
    }

    .sa-item-head {
        padding: 18px;
        display: flex;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .sa-name {
        font-weight: 800;
        font-size: 14px;
        color: #163f71;
        margin-bottom: 6px;
    }

    .sa-muted {
        font-size: 11px;
        color: #94a3b8;
        line-height: 1.7;
    }

    .sa-detail {
        border-top: 1px solid #e2e8f0;
    }

    .sa-detail summary {
        cursor: pointer;
        padding: 13px 18px;
        background: #f8fafc;
        color: #2563eb;
        font-size: 12px;
        font-weight: 800;
    }

    .sa-detail-body {
        padding: 20px;
    }

    .sa-description {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        padding: 14px;
        font-size: 12px;
        line-height: 1.8;
        color: #475569;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        margin-bottom: 18px;
    }

    .sa-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 17px;
    }

    .sa-divider {
        border: 0;
        border-top: 1px solid #e2e8f0;
        margin: 22px 0;
    }

    .sa-help {
        font-size: 11px;
        color: #64748b;
        line-height: 1.8;
        margin-top: 6px;
    }

    .sa-empty {
        padding: 40px 15px;
        text-align: center;
        color: #64748b;
        font-size: 12px;
    }

    .sa-published-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-bottom: 17px;
    }

    .sa-published-info {
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        background: #f8fafc;
        padding: 13px;
    }

    .sa-published-info small {
        display: block;
        color: #94a3b8;
        margin-bottom: 7px;
    }

    .sa-published-info strong {
        color: #163f71;
    }

    @media (max-width: 950px) {
        .sa-stats {
            grid-template-columns: repeat(2, 1fr);
        }

        .sa-filter {
            grid-template-columns: 1fr 1fr;
        }
    }

    @media (max-width: 650px) {
        .sa-stats,
        .sa-filter,
        .sa-form-grid,
        .sa-published-grid {
            grid-template-columns: 1fr;
        }

        .sa-hero,
        .sa-panel {
            padding: 17px;
        }
    }
</style>

<div class="surat-admin">

    {{-- HEADER --}}
    <div class="sa-hero">
        <div class="sa-eyebrow">
            LAYANAN DOKUMEN MAGANG
        </div>

        <h1>Pengelolaan Surat Keterangan</h1>

        <p>
            Kelola permintaan Surat Keterangan Diterima
            Magang (LoA) dan Surat Keterangan Selesai
            Magang di BPS Kota Batu.
        </p>
    </div>

    {{-- PESAN --}}
    @if(session('success'))
        <div class="sa-alert" role="status">
            <strong>Berhasil!</strong>
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="sa-alert sa-alert-error" role="alert">
            <strong>Terjadi kesalahan:</strong>

            <ul style="margin:8px 0 0;padding-left:20px">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- STATISTIK --}}
    <div class="sa-stats">

        <div class="sa-stat">
            <span>Total Surat</span>
            <strong>{{ $statistik['total'] ?? 0 }}</strong>
        </div>

        <div class="sa-stat">
            <span>Permintaan LoA Menunggu</span>
            <strong>{{ $statistik['permintaan_loa'] ?? 0 }}</strong>
        </div>

        <div class="sa-stat">
            <span>Surat Selesai Magang</span>
            <strong>{{ $statistik['surat_selesai'] ?? 0 }}</strong>
        </div>

        <div class="sa-stat">
            <span>Dokumen Diterbitkan</span>
            <strong>{{ $statistik['terbit'] ?? 0 }}</strong>
        </div>

    </div>

    {{-- FILTER --}}
    <div class="sa-panel">

        <h2 class="sa-title">
            <i class="bi bi-funnel"></i>
            Filter Surat Keterangan
        </h2>

        <form
            method="GET"
            action="{{ route('admin.surat.index') }}"
            class="sa-filter"
        >

            <div class="sa-field">
                <label>Pencarian</label>
                <input
                    type="search"
                    name="cari"
                    class="sa-input"
                    value="{{ $cari }}"
                    placeholder="Nama, NIM, kampus..."
                >
            </div>

            <div class="sa-field">
                <label>Jenis Surat</label>
                <select name="jenis" class="sa-select">
                    <option value="semua" @selected($jenis === 'semua')>
                        Semua Surat
                    </option>

                    <option value="loa" @selected($jenis === 'loa')>
                        Surat Diterima Magang
                    </option>

                    <option
                        value="selesai_magang"
                        @selected($jenis === 'selesai_magang')
                    >
                        Surat Selesai Magang
                    </option>
                </select>
            </div>

            <div class="sa-field">
                <label>Status</label>
                <select name="status" class="sa-select">
                    <option value="semua" @selected($status === 'semua')>
                        Semua Status
                    </option>

                    <option value="draft" @selected($status === 'draft')>
                        Menunggu Admin
                    </option>

                    <option value="terbit" @selected($status === 'terbit')>
                        Sudah Terbit
                    </option>
                </select>
            </div>

            <button class="sa-button" type="submit">
                <i class="bi bi-search"></i>
                Terapkan
            </button>

        </form>
    </div>

    {{-- DAFTAR SURAT --}}
    <div class="sa-panel">

        <h2 class="sa-title">
            <i class="bi bi-envelope-paper"></i>
            Daftar Permintaan dan Dokumen
        </h2>

        <p class="sa-subtitle">
            Permintaan LoA mahasiswa yang sudah diterima
            magang akan muncul di sini secara otomatis.
        </p>

        @forelse($surat as $item)

            <div class="sa-item">

                <div class="sa-item-head">

                    <div>
                        <div class="sa-name">
                            {{ $item->nama_mahasiswa }}
                        </div>

                        <div class="sa-muted">
                            {{ $item->nim ?: 'NIM belum tersedia' }}
                            ·
                            {{ $item->nama_kampus ?: 'Kampus belum tersedia' }}
                        </div>

                        <div style="margin-top:11px">
                            <span class="sa-badge sa-badge-blue">
                                {{ $jenisLabels[$item->jenis_surat] ?? $item->jenis_surat }}
                            </span>
                        </div>
                    </div>

                    <div>
                        <span class="sa-badge {{ $item->status === 'terbit' ? 'sa-badge-done' : 'sa-badge-wait' }}">
                            {{ $statusLabels[$item->status] ?? $item->status }}
                        </span>

                        <div class="sa-muted" style="margin-top:9px">
                            {{
                                $item->created_at
                                    ? $item->created_at->format('d/m/Y H:i')
                                    : '-'
                            }}
                        </div>
                    </div>

                </div>

                <details class="sa-detail">

                    <summary>
                        <i class="bi bi-eye"></i>
                        Lihat Detail & Kelola Surat
                    </summary>

                    <div class="sa-detail-body">

                        <h3 class="sa-title">
                            Detail Permintaan
                        </h3>

                        <div class="sa-description">{{ $item->deskripsi ?: 'Tidak ada deskripsi.' }}</div>

                        @if($item->status === 'draft')

                            {{-- SIMPAN DRAFT --}}
                            <h3 class="sa-title">
                                Isi Data Surat
                            </h3>

                            <form
                                method="POST"
                                action="{{ route('admin.surat.simpan', $item->pengajuan_id) }}"
                            >
                                @csrf

                                <input
                                    type="hidden"
                                    name="jenis_surat"
                                    value="{{ $item->jenis_surat }}"
                                >

                                <div class="sa-form-grid">

                                    <div class="sa-field">
                                        <label>Nomor Surat</label>
                                        <input
                                            type="text"
                                            name="nomor_surat"
                                            class="sa-input"
                                            value="{{ $item->nomor_surat }}"
                                            placeholder="Nomor surat resmi"
                                        >
                                    </div>

                                    <div class="sa-field">
                                        <label>Tanggal Surat</label>
                                        <input
                                            type="date"
                                            name="tanggal_surat"
                                            class="sa-input"
                                            value="{{ $item->tanggal_surat?->format('Y-m-d') }}"
                                        >
                                    </div>

                                    <div class="sa-field">
                                        <label>Nama Pembimbing</label>
                                        <input
                                            type="text"
                                            name="nama_pembimbing"
                                            class="sa-input"
                                            value="{{ $item->nama_pembimbing }}"
                                        >
                                    </div>

                                    <div class="sa-field">
                                        <label>Nama Penandatangan</label>
                                        <input
                                            type="text"
                                            name="nama_penandatangan"
                                            class="sa-input"
                                            value="{{ $item->nama_penandatangan }}"
                                        >
                                    </div>

                                    <div class="sa-field">
                                        <label>Jabatan Penandatangan</label>
                                        <input
                                            type="text"
                                            name="jabatan_penandatangan"
                                            class="sa-input"
                                            value="{{ $item->jabatan_penandatangan }}"
                                        >
                                    </div>

                                    <div class="sa-field">
                                        <label>NIP Penandatangan</label>
                                        <input
                                            type="text"
                                            name="nip_penandatangan"
                                            class="sa-input"
                                            value="{{ $item->nip_penandatangan }}"
                                        >
                                    </div>

                                </div>

                                <div class="sa-field" style="margin-top:16px">
                                    <label>
                                        Link Google Drive / Google Docs
                                    </label>

                                    <input
                                        type="url"
                                        name="file_url"
                                        class="sa-input"
                                        value="{{ $item->file_url }}"
                                        placeholder="https://drive.google.com/file/d/..."
                                    >

                                    <div class="sa-help">
                                        Gunakan link dokumen resmi
                                        yang dapat diakses mahasiswa.
                                    </div>
                                </div>

                                <div class="sa-field" style="margin-top:16px">
                                    <label>Catatan Admin</label>

                                    <textarea
                                        name="catatan_admin"
                                        class="sa-textarea"
                                        placeholder="Catatan untuk mahasiswa"
                                    >{{ $item->catatan_admin }}</textarea>
                                </div>

                                <div class="sa-actions">
                                    <button
                                        type="submit"
                                        class="sa-button"
                                    >
                                        <i class="bi bi-save"></i>
                                        Simpan Draft
                                    </button>
                                </div>

                            </form>

                            <hr class="sa-divider">

                            {{-- TERBITKAN --}}
                            <h3 class="sa-title">
                                Terbitkan Surat
                            </h3>

                            <p class="sa-help">
                                Simpan draft terlebih dahulu.
                                Pastikan nomor surat, tanggal,
                                dan link Google Drive sudah
                                tersimpan sebelum menerbitkan.
                            </p>

                            <form
                                method="POST"
                                action="{{ route('admin.surat.terbitkan', $item->pengajuan_id) }}"
                                onsubmit="return confirm('Yakin ingin menerbitkan surat ini? Mahasiswa akan menerima notifikasi setelah berhasil.')"
                            >
                                @csrf

                                <input
                                    type="hidden"
                                    name="jenis_surat"
                                    value="{{ $item->jenis_surat }}"
                                >

                                <button
                                    type="submit"
                                    class="sa-button sa-button-green"
                                >
                                    <i class="bi bi-check-circle"></i>
                                    Terbitkan Surat
                                </button>

                            </form>

                        @else

                            {{-- SURAT SUDAH TERBIT --}}
                            <div class="sa-published-grid">

                                <div class="sa-published-info">
                                    <small>Nomor Surat</small>
                                    <strong>
                                        {{ $item->nomor_surat ?: '-' }}
                                    </strong>
                                </div>

                                <div class="sa-published-info">
                                    <small>Tanggal Surat</small>
                                    <strong>
                                        {{ $item->tanggal_surat?->format('d/m/Y') ?? '-' }}
                                    </strong>
                                </div>

                            </div>

                            @if($item->catatan_admin)
                                <h3 class="sa-title">
                                    Catatan Admin
                                </h3>

                                <div class="sa-description">{{ $item->catatan_admin }}</div>
                            @endif

                            @if($item->file_url)
                                <a
                                    href="{{ $item->file_url }}"
                                    class="sa-button sa-button-green"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <i class="bi bi-box-arrow-up-right"></i>
                                    Buka Dokumen Google Drive
                                </a>
                            @endif

                        @endif

                    </div>

                </details>

            </div>

        @empty

            <div class="sa-empty">
                <i
                    class="bi bi-inbox"
                    style="font-size:30px"
                ></i>

                <h3>Belum Ada Data Surat</h3>

                <p>
                    Permintaan surat akan tampil
                    setelah tersedia di database.
                </p>
            </div>

        @endforelse

        @if($surat->hasPages())
            <div style="margin-top:20px">
                {{ $surat->links() }}
            </div>
        @endif

    </div>

    {{-- BUAT SURAT SELESAI MAGANG --}}
    <div class="sa-panel">

        <h2 class="sa-title">
            <i class="bi bi-file-earmark-plus"></i>
            Siapkan Surat Selesai Magang
        </h2>

        <p class="sa-subtitle">
            Admin dapat membuat draft Surat Keterangan
            Selesai Magang untuk mahasiswa yang sudah
            diterima magang. Pastikan mahasiswa benar-benar
            telah menyelesaikan magangnya sebelum diterbitkan.
        </p>

        @forelse($pengajuans as $pengajuan)

            @php
                $mahasiswa = $pengajuan->user?->mahasiswa;
            @endphp

            <details class="sa-detail sa-item">

                <summary>
                    {{ $mahasiswa?->nama
                        ?: $pengajuan->user?->name
                        ?: 'Mahasiswa' }}

                    —
                    Siapkan Surat
                </summary>

                <div class="sa-detail-body">

                    <form
                        method="POST"
                        action="{{ route('admin.surat.simpan', $pengajuan->id) }}"
                    >
                        @csrf

                        <input
                            type="hidden"
                            name="jenis_surat"
                            value="selesai_magang"
                        >

                        <div class="sa-form-grid">

                            <div class="sa-field">
                                <label>Nomor Surat</label>
                                <input
                                    type="text"
                                    name="nomor_surat"
                                    class="sa-input"
                                    placeholder="Nomor surat"
                                >
                            </div>

                            <div class="sa-field">
                                <label>Tanggal Surat</label>
                                <input
                                    type="date"
                                    name="tanggal_surat"
                                    class="sa-input"
                                >
                            </div>

                            <div class="sa-field">
                                <label>Nama Pembimbing</label>
                                <input
                                    type="text"
                                    name="nama_pembimbing"
                                    class="sa-input"
                                    value="{{ $pengajuan->pembimbingRef?->nama }}"
                                >
                            </div>

                            <div class="sa-field">
                                <label>Nama Penandatangan</label>
                                <input
                                    type="text"
                                    name="nama_penandatangan"
                                    class="sa-input"
                                >
                            </div>

                        </div>

                        <div class="sa-field" style="margin-top:14px">
                            <label>Link Google Drive</label>
                            <input
                                type="url"
                                name="file_url"
                                class="sa-input"
                                placeholder="https://drive.google.com/..."
                            >
                        </div>

                        <div class="sa-field" style="margin-top:14px">
                            <label>Deskripsi</label>
                            <textarea
                                name="deskripsi"
                                class="sa-textarea"
                                placeholder="Keterangan tentang surat selesai magang"
                            ></textarea>
                        </div>

                        <div class="sa-field" style="margin-top:14px">
                            <label>Catatan Admin</label>
                            <textarea
                                name="catatan_admin"
                                class="sa-textarea"
                                placeholder="Pesan untuk mahasiswa"
                            ></textarea>
                        </div>

                        <button
                            type="submit"
                            class="sa-button"
                        >
                            <i class="bi bi-save"></i>
                            Simpan Draft Surat Selesai Magang
                        </button>

                    </form>

                    <p class="sa-help">
                        Setelah draft berhasil disimpan,
                        surat akan muncul pada daftar
                        di atas dan dapat diterbitkan dari sana.
                    </p>

                </div>

            </details>

        @empty

            <div class="sa-empty">
                Belum ada mahasiswa dengan status
                pengajuan diterima.
            </div>

        @endforelse

    </div>

</div>
@endsection
