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
        ['label' => 'Total Mahasiswa', 'nilai' => $totalMahasiswa, 'ket' => 'Mahasiswa terdaftar', 'warna' => 'blue', 'icon' => 'bi-people', 'url' => route('admin.mahasiswa.index')],
        ['label' => 'Pengajuan Magang', 'nilai' => $totalPengajuan, 'ket' => 'Total pengajuan', 'warna' => 'green', 'icon' => 'bi-inbox', 'url' => route('admin.pengajuan.index')],
        ['label' => 'Perlu Diproses', 'nilai' => $perluDiproses, 'ket' => 'Menunggu verifikasi & keputusan', 'warna' => 'orange', 'icon' => 'bi-hourglass-split', 'url' => route('admin.pengajuan.index', ['status' => 'diproses'])],
        ['label' => 'Pembimbing', 'nilai' => $totalPembimbing, 'ket' => 'Pembimbing lapangan', 'warna' => 'purple', 'icon' => 'bi-person-badge', 'url' => route('admin.pembimbing.index')],
    ];

    $statusPengajuan = [
        ['diproses', 'Menunggu Verifikasi', $menunggu, '#f97316'],
        ['diverifikasi', 'Diverifikasi', $diverifikasi, '#3b82f6'],
        ['perlu_revisi', 'Perlu Revisi', $perluRevisi, '#eab308'],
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
    <div class="sa-stats">
        @foreach($statistik as $stat)
            <a href="{{ $stat['url'] }}" class="sa-stat">
                <div class="sa-stat-icon sa-icon-{{ $stat['warna'] }}">
                    <i class="bi {{ $stat['icon'] }}"></i>
                </div>
                <div class="sa-stat-content">
                    <div class="sa-stat-label">{{ $stat['label'] }}</div>
                    <div class="sa-stat-value">{{ number_format($stat['nilai'], 0, ',', '.') }}</div>
                    <div class="sa-stat-description">{{ $stat['ket'] }}</div>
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

    {{-- PENGAJUAN TERBARU --}}
    <section class="sa-panel">
        <div class="sa-panel-head">
            <div>
                <h2><i class="bi bi-clock-history"></i> Pengajuan Terbaru</h2>
                <p class="sa-panel-description">Lima pengajuan magang yang terakhir masuk.</p>
            </div>
            <a href="{{ route('admin.pengajuan.index') }}" class="sa-btn sa-btn-light sa-btn-small">Lihat semua <i class="bi bi-arrow-right"></i></a>
        </div>

        <div class="sa-table-wrap">
            <table class="sa-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Mahasiswa</th>
                        <th>Perguruan Tinggi</th>
                        <th>Tim Kerja</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($terbaru as $p)
                        @php
                            $nama = $p->user?->mahasiswa?->nama ?: ($p->user->name ?? 'Mahasiswa');
                            $inisial = collect(preg_split('/\s+/', trim($nama)))->filter()->take(2)
                                ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))->implode('');
                            $kelasStatus = in_array($p->status, ['diproses', 'diverifikasi', 'perlu_revisi', 'diterima', 'ditolak'], true)
                                ? $p->status : 'default';
                        @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>
                                <div class="sa-student">
                                    <x-avatar class="sa-avatar" :mahasiswa="$p->user?->mahasiswa" :nama="$nama" />
                                    <div>
                                        <div class="sa-table-title">{{ $nama }}</div>
                                        <div class="sa-muted">{{ $p->user?->mahasiswa?->nim ?: ($p->user->email ?? '-') }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $p->user?->mahasiswa?->perguruan_tinggi ?: '-' }}</td>
                            <td>{{ $p->timKerja?->nama ?? '-' }}</td>
                            <td style="white-space:nowrap">{{ $p->created_at?->translatedFormat('d M Y') ?? '-' }}</td>
                            <td><span class="sa-badge sa-status-{{ $kelasStatus }}">{{ $statusLabels[$p->status] ?? ucfirst((string) $p->status) }}</span></td>
                            <td><a href="{{ route('admin.pengajuan.show', $p->id) }}" class="sa-btn sa-btn-light sa-btn-small">Detail</a></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="sa-empty"><i class="bi bi-inbox"></i> Belum ada pengajuan masuk.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

</div>
@endsection
