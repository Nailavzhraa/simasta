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

    // Status Pengajuan mengikuti kartu di atas (tanpa Pembimbing): warna & ikon sama.
    // Pengajuan "diverifikasi" masih menunggu keputusan, jadi masuk Menunggu Verifikasi.
    $statusUtama = [
        ['label' => 'Menunggu Verifikasi', 'nilai' => $perluDiproses, 'warna' => '#f97316', 'kelas' => 'orange', 'icon' => 'bi-hourglass-split',
         'url' => route('admin.pengajuan.index', ['status' => 'diproses'])],
        ['label' => 'Diterima', 'nilai' => $diterima, 'warna' => '#2563eb', 'kelas' => 'blue', 'icon' => 'bi-person-check',
         'url' => route('admin.pengajuan.index', ['status' => 'diterima'])],
        ['label' => 'Ditolak', 'nilai' => $ditolak, 'warna' => '#dc2626', 'kelas' => 'red', 'icon' => 'bi-x-circle',
         'url' => route('admin.pengajuan.index', ['status' => 'ditolak'])],
    ];
    $rincianDiterima = [
        ['label' => 'Belum Mulai', 'nilai' => $statMahasiswa['belum_mulai'], 'kelas' => 'purple', 'icon' => 'bi-calendar-event',
         'url' => route('admin.mahasiswa.index', ['status' => 'belum_mulai'])],
        ['label' => 'Aktif', 'nilai' => $statMahasiswa['berlangsung'], 'kelas' => 'green', 'icon' => 'bi-person-workspace',
         'url' => route('admin.mahasiswa.index', ['status' => 'berlangsung'])],
        ['label' => 'Selesai', 'nilai' => $statMahasiswa['selesai'], 'kelas' => 'teal', 'icon' => 'bi-mortarboard',
         'url' => route('admin.mahasiswa.index', ['status' => 'selesai'])],
    ];

    $namaBulanPanjang = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

    // Grafik tren: per bulan, atau per tanggal bila satu bulan dipilih.
    $maksData = max(max($grafikData), 1);
    $langkah = max(1, (int) ceil($maksData / 4));
    $skalaMaks = $langkah * 4;
    $periodeGrafik = $bulanDipilih ? $namaBulanPanjang[$bulanDipilih - 1] . ' ' . $tahun : (string) $tahun;
    $totalGrafik = array_sum($grafikData);
    $puncak = max($grafikData) > 0 ? $grafikLabel[array_search(max($grafikData), $grafikData)] : '—';
    $puncak = $bulanDipilih && $puncak !== '—' ? $puncak . ' ' . $namaBulan[$bulanDipilih - 1] : $puncak;
    $terisi = count(array_filter($grafikData));
@endphp

<style>
    /* Hanya pelengkap kecil; komponen utama berasal dari layouts/admin (sa-). */
    .db-year{display:flex;flex-direction:column;align-items:flex-end;gap:6px}
    .db-periode{display:flex;gap:10px;align-items:flex-end}
    .db-bars.is-harian{gap:3px}
    .db-bars.is-harian .db-bar-label{font-size:9px}
    .db-bars.is-harian .db-bar-val{font-size:9px;padding:1px 5px}
    .db-year label{font-size:11px;font-weight:700;color:var(--sa-muted);text-transform:uppercase;letter-spacing:.04em}
    .db-year .sa-select{min-height:34px;padding:6px 30px 6px 10px;width:auto}

    /* Panel bawah: tinggi sama, sedikit aksen */
    .db-bawah{align-items:stretch}
    .db-card{display:flex;flex-direction:column;position:relative;overflow:hidden}
    .db-card::before{content:"";position:absolute;inset:0 0 auto 0;height:3px;background:linear-gradient(90deg,#2563eb,#10b981)}

    /* Ringkasan tren */
    .db-ringkas{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:4px 0 18px}
    .db-ringkas-item{padding:10px 12px;border:1px solid var(--sa-border);border-radius:12px;background:#f8fafc}
    .db-ringkas-item span{display:block;font-size:11px;color:var(--sa-muted);margin-bottom:3px}
    .db-ringkas-item strong{font-size:18px;color:var(--sa-heading)}
    .db-ringkas-item small{font-size:12px;color:var(--sa-muted);font-weight:600}

    /* Grafik batang dengan garis bantu; label angka diberi ruang agar tidak terpotong */
    .db-chart-scroll{overflow-x:auto;overflow-y:hidden;margin-top:auto;--plot:190px}
    .db-chart{min-width:480px;display:flex;gap:10px;padding-top:6px}
    .db-axis{display:flex;flex-direction:column;justify-content:space-between;height:calc(var(--plot) + 26px);padding-top:26px;
        font-size:10px;color:#94a3b8;text-align:right;min-width:18px}
    .db-axis span{line-height:0}
    .db-plot{position:relative;flex:1}
    .db-grid{position:absolute;left:0;right:0;top:26px;height:var(--plot);display:flex;flex-direction:column;justify-content:space-between}
    .db-grid i{display:block;border-top:1px dashed #e2e8f0}
    .db-grid i:last-child{border-top:1px solid #cbd5e1}
    .db-bars{position:relative;display:flex;gap:8px;height:calc(var(--plot) + 50px);padding-top:26px}
    .db-bar-col{flex:1;display:flex;flex-direction:column;align-items:center;min-width:0}
    .db-bar-track{flex:1;width:100%;display:flex;align-items:flex-end;justify-content:center}
    .db-bar{position:relative;width:100%;max-width:34px;border-radius:8px 8px 3px 3px;
        background:linear-gradient(180deg,#60a5fa,#2563eb);box-shadow:0 6px 14px rgba(37,99,235,.18);transition:filter .15s}
    .db-bar-col:hover .db-bar{filter:brightness(1.08)}
    .db-bar-col.is-current .db-bar{background:linear-gradient(180deg,#34d399,#059669);box-shadow:0 6px 14px rgba(5,150,105,.2)}
    .db-bar-val{position:absolute;bottom:calc(100% + 5px);left:50%;transform:translateX(-50%);
        padding:1px 7px;border-radius:999px;background:#163f71;color:#fff;font-size:11px;font-weight:700;white-space:nowrap}
    .db-bar-col.is-current .db-bar-val{background:#059669}
    .db-bar-label{height:24px;line-height:24px;font-size:11px;color:#94a3b8}
    .db-bar-col.is-current .db-bar-label{color:#059669;font-weight:700}

    /* Ikon judul panel: lencana bergradasi */
    .db-judul{display:flex;align-items:center;gap:10px}
    .db-judul-ikon{width:34px;height:34px;border-radius:10px;display:grid;place-items:center;color:#fff;font-size:16px;flex-shrink:0}
    .db-judul .db-judul-ikon i{color:#fff !important;margin:0}
    .db-ikon-tren{background:linear-gradient(135deg,#60a5fa,#2563eb);box-shadow:0 6px 14px rgba(37,99,235,.25)}
    .db-ikon-status{background:linear-gradient(135deg,#34d399,#059669);box-shadow:0 6px 14px rgba(5,150,105,.25)}

    /* Status pengajuan: daftar seperti kartu ringkasan */
    .db-status{display:flex;flex-direction:column;flex:1;justify-content:flex-start;margin-top:6px}
    .db-status-total{background:#f8fafc;border-style:dashed}
    .db-status-total .db-status-label{font-weight:800}
    .db-status-list{width:100%;display:flex;flex-direction:column;gap:12px}
    .db-status-row{display:flex;align-items:center;gap:10px;padding:13px 14px;border:1px solid var(--sa-border);border-radius:12px;
        color:var(--sa-text-dark);text-decoration:none;transition:border-color .15s,background .15s}
    .db-status-row:hover{border-color:#bfdbfe;background:#f8fbff}
    .db-status-icon{width:30px;height:30px;border-radius:9px;display:grid;place-items:center;font-size:14px;flex-shrink:0}
    .db-status-label{flex:1;font-size:13px;font-weight:600}
    .db-status-row strong{min-width:24px;text-align:right;font-size:16px;color:var(--sa-heading)}
    .db-sub{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;margin:-4px 0 0}
    .db-sub-item{display:flex;align-items:center;gap:6px;padding:9px 10px;border-radius:10px;background:#f8fafc;
        font-size:11px;color:var(--sa-text);text-decoration:none;min-width:0}
    .db-sub-item:hover{background:#eff6ff}
    .db-sub-item span:nth-child(2){flex:1;line-height:1.2}
    .db-sub-item strong{font-size:13px;color:var(--sa-heading)}
    .db-sub-icon{width:22px;height:22px;border-radius:7px;display:grid;place-items:center;font-size:11px;flex-shrink:0}
    @media(max-width:640px){.db-ringkas{grid-template-columns:1fr}.db-sub{grid-template-columns:1fr}}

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
    <div class="sa-grid-2 db-bawah">

        <section class="sa-panel db-card">
            <div class="sa-panel-head">
                <div>
                    <h2 class="db-judul"><span class="db-judul-ikon db-ikon-tren"><i class="bi bi-bar-chart-line-fill"></i></span> Tren Pengajuan {{ $periodeGrafik }}</h2>
                    <p class="sa-panel-description">Jumlah pengajuan magang yang masuk setiap {{ $bulanDipilih ? 'tanggal' : 'bulan' }}.</p>
                </div>
                <form class="db-periode" method="GET" action="{{ route('admin.dashboard') }}">
                    <div class="db-year">
                        <label for="db-bulan">Bulan</label>
                        <select id="db-bulan" name="bulan" class="sa-select" onchange="this.form.submit()">
                            <option value="">Semua bulan</option>
                            @foreach($namaBulanPanjang as $i => $nm)
                                <option value="{{ $i + 1 }}" @selected($bulanDipilih === $i + 1)>{{ $nm }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="db-year">
                        <label for="db-tahun">Tahun</label>
                        <select id="db-tahun" name="tahun" class="sa-select" onchange="this.form.submit()">
                            @foreach($daftarTahun as $opsiTahun)
                                <option value="{{ $opsiTahun }}" @selected($opsiTahun === $tahun)>{{ $opsiTahun }}</option>
                            @endforeach
                        </select>
                    </div>
                    <noscript><button type="submit" class="sa-btn sa-btn-light sa-btn-small">Tampilkan</button></noscript>
                </form>
            </div>

            <div class="db-ringkas">
                <div class="db-ringkas-item"><span>Total {{ $periodeGrafik }}</span><strong>{{ number_format($totalGrafik, 0, ',', '.') }}</strong></div>
                <div class="db-ringkas-item"><span>{{ $bulanDipilih ? 'Tanggal' : 'Bulan' }} tertinggi</span><strong>{{ $puncak }}</strong></div>
                <div class="db-ringkas-item"><span>{{ $bulanDipilih ? 'Hari' : 'Bulan' }} ada pengajuan</span><strong>{{ $terisi }} <small>/ {{ count($grafikData) }}</small></strong></div>
            </div>

            <div class="db-chart-scroll">
                <div class="db-chart">
                    <div class="db-axis">
                        @for($g = 4; $g >= 0; $g--)
                            <span>{{ $langkah * $g }}</span>
                        @endfor
                    </div>
                    <div class="db-plot">
                        <div class="db-grid" aria-hidden="true">
                            @for($g = 0; $g < 5; $g++)<i></i>@endfor
                        </div>
                        <div class="db-bars {{ $bulanDipilih ? 'is-harian' : '' }}">
                            @foreach($grafikData as $i => $n)
                                <div class="db-bar-col {{ $grafikSorot === $i ? 'is-current' : '' }}"
                                     title="{{ $bulanDipilih ? $grafikLabel[$i] . ' ' . $periodeGrafik : $namaBulanPanjang[$i] . ' ' . $tahun }}: {{ $n }} pengajuan">
                                    <div class="db-bar-track">
                                        <div class="db-bar {{ $n === 0 ? 'zero' : '' }}" style="height:{{ $n === 0 ? 0 : max(4, round($n / $skalaMaks * 100, 2)) }}%">
                                            @if($n > 0)<span class="db-bar-val">{{ $n }}</span>@endif
                                        </div>
                                    </div>
                                    <span class="db-bar-label">{{ $grafikLabel[$i] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

        </section>

        <section class="sa-panel db-card">
            <div class="sa-panel-head">
                <div>
                    <h2 class="db-judul"><span class="db-judul-ikon db-ikon-status"><i class="bi bi-clipboard2-data-fill"></i></span> Status Pengajuan</h2>
                    <p class="sa-panel-description">Jumlah pengajuan per status, sesuai kartu ringkasan di atas.</p>
                </div>
            </div>

            <div class="db-status">
                <div class="db-status-list">
                    @foreach($statusUtama as $s)
                        <a class="db-status-row" href="{{ $s['url'] }}">
                            <span class="db-status-icon sa-icon-{{ $s['kelas'] }}"><i class="bi {{ $s['icon'] }}"></i></span>
                            <span class="db-status-label">{{ $s['label'] }}</span>
                            <strong>{{ $s['nilai'] }}</strong>
                        </a>
                        @if($s['label'] === 'Diterima')
                            <div class="db-sub">
                                @foreach($rincianDiterima as $r)
                                    <a class="db-sub-item" href="{{ $r['url'] }}">
                                        <span class="db-sub-icon sa-icon-{{ $r['kelas'] }}"><i class="bi {{ $r['icon'] }}"></i></span>
                                        <span>{{ $r['label'] }}</span>
                                        <strong>{{ $r['nilai'] }}</strong>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    @endforeach
                    <div class="db-status-row db-status-total">
                        <span class="db-status-icon sa-icon-slate"><i class="bi bi-files"></i></span>
                        <span class="db-status-label">Total Pengajuan</span>
                        <strong>{{ number_format($totalPengajuan, 0, ',', '.') }}</strong>
                    </div>
                </div>
            </div>
        </section>

    </div>

</div>
@endsection
