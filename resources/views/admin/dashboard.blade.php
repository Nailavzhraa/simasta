@extends('layouts.admin')

@section('title', 'Dashboard Admin - SIMASTA')
@section('page-title', 'Dashboard Admin')
@section('user-role', 'Admin')

@section('user-avatar')
    {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
@endsection

@section('content')
@php
    // Semua data disiapkan oleh Admin\DashboardController.
    // Tampilan memakai komponen sa- dari layouts/admin agar seragam dengan menu lain.
    $perluDiproses = $menunggu + $diverifikasi;

    $statistik = [
        ['label' => 'Pengajuan Magang Perlu Diproses', 'nilai' => $perluDiproses, 'satuan' => 'Pengajuan',
         'ket' => 'Menunggu keputusan Terima / Tolak', 'warna' => 'orange', 'icon' => 'bi-hourglass-split',
         'url' => route('admin.pengajuan.index', ['status' => 'diproses']), 'tindakan' => $perluDiproses > 0],
        ['label' => 'Total Mahasiswa Magang Diterima', 'nilai' => $statMahasiswa['diterima'], 'satuan' => 'Mahasiswa',
         'ket' => 'Belum mulai, aktif, dan selesai', 'warna' => 'blue', 'icon' => 'bi-person-check',
         'url' => route('admin.mahasiswa.index', ['status' => 'diterima'])],
        ['label' => 'Mahasiswa Magang Belum Mulai', 'nilai' => $statMahasiswa['belum_mulai'], 'satuan' => 'Mahasiswa',
         'ket' => 'Sudah diterima, menunggu tanggal mulai', 'warna' => 'purple', 'icon' => 'bi-calendar-event',
         'url' => route('admin.mahasiswa.index', ['status' => 'belum_mulai'])],
        ['label' => 'Mahasiswa Magang Aktif', 'nilai' => $statMahasiswa['berlangsung'], 'satuan' => 'Mahasiswa',
         'ket' => 'Sedang menjalani magang', 'warna' => 'green', 'icon' => 'bi-person-workspace',
         'url' => route('admin.mahasiswa.index', ['status' => 'berlangsung'])],
        ['label' => 'Mahasiswa Magang Selesai', 'nilai' => $statMahasiswa['selesai'], 'satuan' => 'Mahasiswa',
         'ket' => 'Masa magang sudah berakhir', 'warna' => 'teal', 'icon' => 'bi-mortarboard',
         'url' => route('admin.mahasiswa.index', ['status' => 'selesai'])],
        ['label' => 'Pembimbing Magang', 'nilai' => $totalPembimbing, 'satuan' => 'Pembimbing',
         'ket' => 'Pembimbing lapangan terdaftar', 'warna' => 'slate', 'icon' => 'bi-person-badge',
         'url' => route('admin.pembimbing.index')],
    ];

    $statusPengajuan = [
        // Pengajuan berstatus diverifikasi masih menunggu keputusan, jadi digabung ke Menunggu Verifikasi
        // (sama seperti kartu di halaman Verifikasi Magang).
        ['diproses', 'Menunggu Verifikasi', $perluDiproses, '#f97316'],
        ['diterima', 'Diterima', $diterima, '#10b981'],
        ['ditolak', 'Ditolak', $ditolak, '#dc2626'],
    ];

@endphp

<style>
    /* Hanya pelengkap kecil; komponen utama berasal dari layouts/admin (sa-). */
    .db-year{display:flex;flex-direction:column;align-items:flex-end;gap:6px}
    .db-year .sa-select{min-height:34px;padding:6px 30px 6px 10px;width:auto}
    .db-total{font-size:22px;font-weight:700;color:var(--sa-heading);line-height:1}
    .db-chart{min-width:460px}
    .db-chart .trend-chart{height:170px}
    .db-chart .trend-bar.zero{background:#e3e8ef}
    .db-legend{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:8px}
    /* Kartu ringkasan: 3 per baris, seluruh kartu bisa diklik */
    .db-stats{grid-template-columns:repeat(3,minmax(0,1fr))}
    @media(max-width:1100px){.db-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:640px){.db-stats{grid-template-columns:1fr}}
    .db-stats .sa-stat{position:relative;transition:transform .15s,box-shadow .15s,border-color .15s}
    .db-stats .sa-stat:hover{transform:translateY(-2px);box-shadow:0 10px 24px rgba(15,23,42,.08);border-color:#cbd5e1}
    .db-stats .sa-stat-value{display:flex;align-items:baseline;gap:6px}
    .db-stats .db-satuan{font-size:13px;font-weight:600;color:var(--sa-muted)}
    .db-stats .db-buka{position:absolute;top:14px;right:14px;color:#94a3b8;font-size:14px;transition:color .15s,transform .15s}
    .db-stats .sa-stat:hover .db-buka{color:var(--sa-primary);transform:translateX(2px)}
    .db-stats .db-tindakan{display:inline-flex;align-items:center;gap:4px;margin-top:6px;padding:2px 8px;border-radius:999px;
        background:#fff1e1;color:#c2410c;font-size:11px;font-weight:700}
    .db-stats .sa-stat.db-perlu{border-color:#fdba74;background:linear-gradient(180deg,#fffaf5,#fff)}
    .sa-icon-teal{background:#e6fffa;color:#0d9488}
    .sa-icon-slate{background:#eef2f7;color:#475569}
</style>

<div class="sa-page">

    {{-- HEADER --}}
    <header class="sa-hero">
        <div>
            <span class="sa-hero-label"><i class="bi bi-buildings"></i> SIMASTA · BPS KOTA BATU</span>
            <h1>Selamat Datang, {{ auth()->user()->name ?? 'Admin' }} 👋</h1>
            <p>Pantau pendaftaran, seleksi, dan pelaksanaan magang mahasiswa BPS Kota Batu dari satu tempat.</p>
        </div>
        <div class="sa-stat-icon sa-icon-blue">
            <i class="bi bi-speedometer2"></i>
        </div>
    </header>

    {{-- STATISTIK --}}
    <div class="sa-stats db-stats">
        @foreach($statistik as $stat)
            <a href="{{ $stat['url'] }}" class="sa-stat {{ !empty($stat['tindakan']) ? 'db-perlu' : '' }}" title="Buka daftar {{ strtolower($stat['label']) }}">
                <i class="bi bi-arrow-right db-buka" aria-hidden="true"></i>
                <div class="sa-stat-icon sa-icon-{{ $stat['warna'] }}">
                    <i class="bi {{ $stat['icon'] }}"></i>
                </div>
                <div class="sa-stat-content">
                    <div class="sa-stat-label">{{ $stat['label'] }}</div>
                    <div class="sa-stat-value">{{ number_format($stat['nilai'], 0, ',', '.') }} <span class="db-satuan">{{ $stat['satuan'] }}</span></div>
                    <div class="sa-stat-description">{{ $stat['ket'] }}</div>
                    @if(!empty($stat['tindakan']))
                        <span class="db-tindakan"><i class="bi bi-exclamation-circle"></i> Perlu tindakan</span>
                    @endif
                </div>
            </a>
        @endforeach
    </div>

    {{-- TREN + STATUS --}}
    <div class="sa-grid-2">

        <section class="sa-panel">
            <div class="sa-panel-head">
                <div>
                    <h2><i class="bi bi-graph-up-arrow"></i> Tren Pengajuan {{ $tahun }}</h2>
                    <p class="sa-panel-description">Jumlah pengajuan magang yang masuk setiap bulan.</p>
                </div>
                <form class="db-year" method="GET" action="{{ route('admin.dashboard') }}">
                    <label for="db-tahun" class="sa-muted">Tahun</label>
                    <select id="db-tahun" name="tahun" class="sa-select" onchange="this.form.submit()">
                        @foreach($daftarTahun as $opsiTahun)
                            <option value="{{ $opsiTahun }}" @selected($opsiTahun === $tahun)>{{ $opsiTahun }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit" class="sa-btn sa-btn-light sa-btn-small">Tampilkan</button></noscript>
                </form>
            </div>

            <div class="sa-chart-scroll">
                <div class="db-chart">
                    <div class="trend-chart">
                        @foreach($dataBulan as $i => $n)
                            <div class="trend-bar-wrap">
                                <div class="trend-bar {{ $n === 0 ? 'zero' : '' }} {{ $tahun === $tahunSekarang && $i + 1 === now()->month ? 'is-current' : '' }}"
                                     style="height:{{ $n === 0 ? 4 : max(14, round(($n / $maksGrafik) * 130)) }}px"
                                     title="{{ $namaBulan[$i] }}: {{ $n }} pengajuan">
                                    @if($n > 0)<span class="val">{{ $n }}</span>@endif
                                </div>
                                <span class="trend-year">{{ $namaBulan[$i] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="db-legend" style="margin-top:14px">
                <span class="sa-muted">Total pengajuan tahun {{ $tahun }}</span>
                <span class="db-total">{{ number_format($totalTahunan, 0, ',', '.') }}</span>
            </div>
        </section>

        <section class="sa-panel">
            <div class="sa-panel-head">
                <div>
                    <h2><i class="bi bi-pie-chart"></i> Status Pengajuan</h2>
                    <p class="sa-panel-description">Sebaran seluruh pengajuan berdasarkan status.</p>
                </div>
            </div>

            @foreach($statusPengajuan as [$kode, $label, $jumlah, $warna])
                <a class="sa-summary-row" href="{{ route('admin.pengajuan.index', ['status' => $kode]) }}">
                    <i class="sa-dot" style="background:{{ $warna }}"></i>
                    <span>{{ $label }}</span>
                    <strong>{{ $jumlah }}</strong>
                </a>
            @endforeach
            <div class="sa-summary-row">
                <i class="sa-dot" style="background:#1e293b"></i>
                <span><b>Total</b></span>
                <strong>{{ $totalPengajuan }}</strong>
            </div>
        </section>

    </div>

</div>
@endsection
