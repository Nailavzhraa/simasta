@extends('layouts.app')

@section('title', 'Logbook Magang - SIMASTA')
@section('page-title', 'Logbook Magang')
@section('user-role', 'Mahasiswa')
@section('user-avatar', mb_strtoupper(mb_substr(auth()->user()->name ?? 'M', 0, 1)))

@section('sidebar')
    @include('layouts.mahasiswa')
@endsection

@section('content')
@php
    // Isi logbook boleh diedit selama magang belum selesai.
    $bisaEdit = ($pengajuan->status_pelaksanaan ?? null) !== 'selesai';
    [$batasAwal, $batasAkhir] = \App\Http\Controllers\Mahasiswa\LogbookController::periode($pengajuan);
    $hariIni = now()->toDateString();
    $maksTanggal = $batasAkhir && $batasAkhir < $hariIni ? $batasAkhir : $hariIni;
    $namaHari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    $barKalender = \App\Http\Controllers\Mahasiswa\LogbookController::barMingguan($kalender);
    $namaDivisi = $pengajuan->nama_penempatan ?: ($pengajuan->bidang ?: 'Belum ditentukan');
    $namaPembimbing = $pengajuan->pembimbingRef?->nama ?: ($pengajuan->pembimbing ?: 'Belum ditentukan');
    $belumMulai = $pengajuan->status_pelaksanaan === 'belum_mulai';
    $presensiUrl = config('services.presensi.url');
    $wajibAbsen = $wajibAbsen ?? false;
    $presensiTersedia = $presensiTersedia ?? false;
    $kegiatanBerjalan = $kegiatanBerjalan ?? collect();

    $semuaHari = collect($kalender)->flatten(1);
    $hariIniData = $semuaHari->firstWhere('tanggal', $hariIni);
    $belumAbsenHariIni = $wajibAbsen && $presensiTersedia && !$belumMulai
        && ($hariIniData['presensi']['kode'] ?? null) === 'belum_absen';
    // Hari ini lewat batas jam absen tanpa absen (bukan libur/izin/sakit).
    $absenTerlewatHariIni = $wajibAbsen && $presensiTersedia && !$belumMulai
        && ($hariIniData['presensi']['kode'] ?? null) === 'tidak_hadir';
    $adaYangBisaDiisi = $semuaHari->contains(fn ($h) => $h['bisa_isi'] && $h['di_bulan']);

    // Data per tanggal untuk popup (JS).
    $dataHari = $semuaHari->filter(fn ($h) => $h['di_bulan'])->mapWithKeys(fn ($h) => [$h['tanggal'] => [
        'label' => $h['label'],
        'presensi' => $h['presensi'],
        'logbooks' => array_column($h['logbooks'], 'id'),
        'bisa_isi' => $h['bisa_isi'],
        'kunci' => $h['kunci'],
    ]]);

    // Data setiap kegiatan (satu tanggal bisa berisi beberapa kegiatan).
    $dataEntri = $semuaHari->pluck('logbooks')->flatten(1)->keyBy('id');
@endphp

<style>
.lkc,.lkc-overlay{--lkc-blue:#245fa6;--lkc-navy:#193c63;--lkc-line:#e1e9f2;--lkc-muted:#71839b;color:#263e59}
.lkc{font-family:inherit;max-width:1440px;margin:0 auto}
.lkc *,.lkc-overlay *{box-sizing:border-box}.lkc button,.lkc input,.lkc textarea,.lkc-overlay button,.lkc-overlay input,.lkc-overlay textarea,.lkc-overlay a{font-family:inherit}
.lkc-hero{background:linear-gradient(110deg,#fff 0%,#edf5ff 65%,#e9f8ee 100%);padding:24px 26px;border:1px solid #d9e6f0;border-radius:15px;display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:17px}
.lkc-eyebrow{font-size:10px;font-weight:800;color:#2467a9;letter-spacing:.09em;text-transform:uppercase}.lkc h1{font-size:24px;margin:7px 0;color:#173e6c}.lkc-hero p{font-size:12px;color:#6a7e95;margin:0;line-height:1.65;max-width:760px}.lkc-hero-icon{font-size:30px;color:#477bb5}
.lkc-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:17px}.lkc-stat{background:#fff;border:1px solid var(--lkc-line);padding:16px;border-radius:13px;display:flex;align-items:center;gap:12px}.lkc-stat i{font-size:20px;color:#2369b4;background:#ebf3ff;padding:11px;border-radius:11px}.lkc-stat.green i{color:#0e9866;background:#e7f8ef}.lkc-stat.red i{color:#c0392b;background:#ffeceb}.lkc-stat.orange i{color:#c77a19;background:#fff4e3}.lkc-stat span{font-size:11px;color:var(--lkc-muted);display:block}.lkc-stat strong{font-size:24px;color:var(--lkc-navy)}
.lkc-panel{border:1px solid var(--lkc-line);border-radius:14px;background:#fff;margin-bottom:17px;overflow:hidden}.lkc-head{padding:17px 20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;border-bottom:1px solid #e9eff5}.lkc-head h2{font-size:16px;color:var(--lkc-navy);margin:0 0 5px}.lkc-head p{font-size:11px;color:var(--lkc-muted);margin:0;line-height:1.5}
.lkc-toolbar{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.lkc-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:10px 13px;border-radius:9px;border:1px solid transparent;background:var(--lkc-blue);color:#fff;text-decoration:none;font-size:12px;font-weight:700;cursor:pointer}.lkc-btn:hover{background:#1a4d88;color:#fff}.lkc-btn.light{background:#f8fafc;color:#375572;border-color:#dee7f0}.lkc-btn.light:hover{background:#edf3fa;color:#375572}.lkc-btn.green{background:#14895c}.lkc-btn.green:hover{background:#0f6e49}.lkc-btn:disabled{opacity:.5;cursor:not-allowed}
/* Kalender (gaya bar kegiatan) */
.lkc-month{display:flex;align-items:center;gap:8px}
.lkc-month strong{font-size:13.5px;color:#fff;background:var(--lkc-blue);border-radius:999px;padding:7px 16px;min-width:130px;text-align:center;box-shadow:0 3px 10px rgba(36,95,166,.25)}
.lkc-nav{border:0;background:var(--lkc-blue);color:#fff;width:28px;height:28px;border-radius:50%;display:grid;place-items:center;text-decoration:none;font-size:12px}
.lkc-nav:hover{background:#1a4d88;color:#fff}
.lkc-calendar-scroll{overflow-x:auto}.lkc-calendar{min-width:820px}
.lkc-weekdays{display:grid;grid-template-columns:repeat(7,minmax(0,1fr))}
.lkc-weekdays span{text-align:center;background:#f7faff;font-size:12px;font-weight:800;color:#3e5873;padding:9px 0;border-bottom:1px solid #e3e9f1;border-right:1px solid #eef2f7}
.lkc-weekdays span:last-child{border-right:0}
.lkc-weekdays span.weekend{color:#d0312d}
.lkc-week{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));grid-template-rows:38px repeat(var(--jalur,1),28px) minmax(30px,1fr);min-height:132px;border-bottom:1px solid #e3e9f1}
.lkc-day{grid-row:1/-1;display:flex;flex-direction:column;align-items:stretch;text-align:left;width:100%;padding:7px 8px;border:0;border-right:1px solid #eef2f7;background:#fff;color:#35516d;position:relative;cursor:pointer;font:inherit}
.lkc-day:nth-child(7){border-right:0}
.lkc-day:hover{background:#f3f8ff}
.lkc-day.weekend{background:#fff7f7}.lkc-day.weekend:hover{background:#ffeeee}
.lkc-day.outside-period{background:repeating-linear-gradient(135deg,#fcfdff 0 8px,#f6f8fb 8px 16px)}
.lkc-day.other{background:#eceff3;cursor:default}.lkc-day.other:hover{background:#eceff3}
.lkc-day:focus-visible{outline:2px solid #2e77c4;outline-offset:-2px}
.lkc-dayhead{display:flex;align-items:center;justify-content:center;position:relative;min-height:26px}
.lkc-daynum{font-size:13px;font-weight:700;width:26px;height:26px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;border:2px solid transparent;color:#3e5873}
.lkc-day.weekend .lkc-daynum{color:#d0312d}
.lkc-day.other .lkc-daynum{color:#a3afbd}
.lkc-daynum.p-hadir{background:#e2f6eb;border-color:#40b77f;color:#0b6d45}
.lkc-daynum.p-izin{background:#fff1dc;border-color:#f0a43a;color:#a85d06}
.lkc-daynum.p-sakit{background:#e4efff;border-color:#4d8fe0;color:#1d5aa3}
.lkc-daynum.p-tidak_hadir{background:#ffe5e3;border-color:#e5584b;color:#b3261e}
.lkc-daynum.p-belum_absen{border:2px dashed #9fb2c7;color:#4d6580}
.lkc-day.today .lkc-daynum{box-shadow:0 0 0 2px #fff,0 0 0 4px #2e77c4}
.lkc-ptag{position:absolute;right:0;top:3px;font-size:9px;font-weight:700;border-radius:20px;padding:2px 6px;white-space:nowrap;max-width:46%;overflow:hidden;text-overflow:ellipsis}
.lkc-ptag.p-hadir{color:#0b6d45;background:#ecf9f2}.lkc-ptag.p-izin{color:#a85d06;background:#fff5e6}.lkc-ptag.p-sakit{color:#1d5aa3;background:#ecf3ff}.lkc-ptag.p-tidak_hadir{color:#b3261e;background:#fff0ef}.lkc-ptag.p-belum_absen{color:#4d6580;background:#f1f5f9}.lkc-ptag.libur{color:#b3261e;background:#fff0ef}
.lkc-addhint{font-size:10px;color:#3d7cc0;font-weight:700;margin-top:auto;text-align:center;opacity:0;transition:opacity .15s}
.lkc-day:hover .lkc-addhint,.lkc-day:focus-visible .lkc-addhint,.lkc-day.today .lkc-addhint{opacity:1}
.lkc-lockhint{font-size:10px;color:#93a3b5;margin-top:auto;display:flex;gap:4px;align-items:center;justify-content:center}
.lkc-bar{z-index:1;align-self:center;display:flex;align-items:center;gap:6px;height:24px;margin:0 4px;padding:0 9px;border:0;border-radius:6px;color:#fff;font:inherit;font-size:12px;font-weight:700;text-align:left;white-space:nowrap;overflow:hidden;cursor:pointer;box-shadow:0 1px 2px rgba(16,40,70,.18);min-width:0}
.lkc-bar span{overflow:hidden;text-overflow:ellipsis;min-width:0}
.lkc-bar:hover{filter:brightness(1.06);box-shadow:0 3px 8px rgba(16,40,70,.22)}
.lkc-bar:focus-visible{outline:2px solid #173e6c;outline-offset:1px}
.lkc-bar.lanjut-kiri{margin-left:0;border-top-left-radius:0;border-bottom-left-radius:0}
.lkc-bar.lanjut-kanan{margin-right:0;border-top-right-radius:0;border-bottom-right-radius:0}
.lkc-bar.sambung{margin-left:0;border-top-left-radius:0;border-bottom-left-radius:0;box-shadow:inset 1px 0 0 rgba(255,255,255,.35),0 1px 2px rgba(16,40,70,.18)}
.lkc-sr{position:absolute!important;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
.lkc-bar.mati{cursor:default;opacity:.55}
.lkc-dot{flex:0 0 auto;width:9px;height:9px;border-radius:50%;background:#9ff0bf;box-shadow:0 0 0 2px rgba(255,255,255,.35)}
.lkc-bar.ditolak .lkc-dot{background:#fff}
.lkc-bar.biru,.lkc-swatch.biru{background:#2f7be0}
.lkc-bar.hijau,.lkc-swatch.hijau{background:#1fa95b}
.lkc-bar.oranye,.lkc-swatch.oranye{background:#ef8a0c}
.lkc-bar.tosca,.lkc-swatch.tosca{background:#13a9bd}
.lkc-bar.ungu,.lkc-swatch.ungu{background:#9a3fd4}
.lkc-bar.ditolak,.lkc-swatch.ditolak{background:repeating-linear-gradient(135deg,#e5484d 0 8px,#d63a40 8px 16px)}
.lkc-bar.ditolak span{text-decoration:line-through;text-decoration-thickness:1px}
.lkc-legend{padding:13px 17px;display:flex;gap:10px 18px;flex-wrap:wrap;font-size:11px;color:#698199;border-top:1px solid #eef2f7;align-items:center}
.lkc-legend b{color:#4a6580;font-size:10.5px;text-transform:uppercase;letter-spacing:.05em}
.lkc-legend .lkc-daynum{width:16px;height:16px;font-size:0;margin-right:5px;vertical-align:middle}
.lkc-swatch{display:inline-block;width:16px;height:10px;border-radius:3px;margin-right:3px;vertical-align:middle}
.lkc-swatch.weekend{background:#fff7f7;border:1px solid #f3c9c9}
.lkc-legend .lkc-dot{display:inline-block;vertical-align:middle;margin-right:5px;box-shadow:0 0 0 2px #1fa95b}

.lkc-info{margin-bottom:15px;padding:12px 16px;background:#f4f9fe;border:1px solid #e4eef8;border-radius:10px;display:flex;gap:12px 20px;flex-wrap:wrap;font-size:11px;color:#607891}.lkc-info b{color:#345779}
.lkc-alert{padding:12px 14px;margin-bottom:14px;background:#f0f7ff;border:1px solid #d4e8fa;border-radius:10px;font-size:12px;color:#315f86;display:flex;gap:10px;align-items:flex-start;flex-wrap:wrap}.lkc-alert ul{margin:6px 0 0;padding-left:18px}.lkc-alert.success{background:#effaf3;border-color:#c6ebd5;color:#166f48}.lkc-alert.error{background:#fff2f2;border-color:#ffd0d0;color:#a83840}.lkc-alert.warn{background:#fff8ec;border-color:#f8dcaa;color:#8a5507}.lkc-alert a{color:inherit;font-weight:800}
.lkc-table-scroll{overflow-x:auto}.lkc-table{width:100%;min-width:760px;border-collapse:collapse}.lkc-table th{padding:12px 15px;text-align:left;font-size:11px;color:#698199;background:#f7faff}.lkc-table td{padding:14px 15px;font-size:12px;border-top:1px solid #edf2f8;color:#445f79;vertical-align:top;line-height:1.6}.lkc-table td.activity{white-space:pre-wrap;overflow-wrap:anywhere;max-width:380px}
.lkc-badge{font-size:10px;font-weight:750;display:inline-flex;align-items:center;gap:4px;border-radius:30px;padding:5px 9px;white-space:nowrap}.lkc-badge.ok{background:#e5f8ed;color:#0a7b50}.lkc-badge.no{background:#ffecea;color:#b3261e}
.lkc-footer{padding:14px 18px;border-top:1px solid #edf2f8;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;color:#8394a8;font-size:11px}

/* Popup */
.lkc-overlay{position:fixed;inset:0;z-index:1200;background:rgba(17,33,54,.58);padding:20px;display:none;align-items:center;justify-content:center}.lkc-overlay.open{display:flex}
.lkc-dialog{background:#fff;width:min(100%,600px);max-height:92vh;display:flex;flex-direction:column;overflow:hidden;border-radius:16px;box-shadow:0 20px 60px rgba(18,35,59,.28)}
.lkc-dialog-head{background:linear-gradient(110deg,#1f5d9f,#2a78c2);color:#fff;padding:17px 21px;display:flex;align-items:center;justify-content:space-between;gap:10px}.lkc-dialog-head h2{color:#fff;font-size:16px;margin:0}.lkc-dialog-head small{display:block;font-size:11px;opacity:.85;margin-top:3px}
.lkc-close{color:#fff;border:0;background:transparent;font-size:24px;cursor:pointer;line-height:1}
.lkc-dialog-body{padding:20px 22px 0;overflow-y:auto;flex:1 1 auto}
.lkc-dialog-body>form,.lkc-dialog-body>div{padding-bottom:0}
.lkc-field{margin-bottom:16px}.lkc-field label{display:block;margin:0 0 7px;font-size:12px;font-weight:750;color:#435c75}.lkc-field label small{font-weight:500;color:#8394a8}
.lkc-field input,.lkc-field textarea{width:100%;padding:11px 12px;border:1px solid #d8e3ef;border-radius:9px;color:#294562;font-size:13px;background:#fff}
.lkc-field textarea{min-height:96px;resize:vertical;line-height:1.6}.lkc-field textarea#lkcCapaian{min-height:72px}
.lkc-field textarea::placeholder,.lkc-field input::placeholder{color:#9aabbd}
.lkc-datebox{display:flex;align-items:center;gap:9px;min-height:44px;padding:10px 12px;border:1px solid #d8e3ef;border-radius:9px;background:#f6f9fc;color:#294562;font-size:13px;font-weight:700}
.lkc-datebox i{color:#2467a9}
.lkc-inputicon{position:relative}.lkc-inputicon i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#7d93ab;pointer-events:none}.lkc-inputicon input{padding-left:36px}
.lkc-field input:focus,.lkc-field textarea:focus{outline:0;border-color:#3674ae;box-shadow:0 0 0 3px #e4f0fb}
.lkc-field input[readonly]{background:#f6f9fc}
.lkc-row2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.lkc-field select{width:100%;padding:11px 12px;border:1px solid #d8e3ef;border-radius:9px;color:#294562;font:inherit;font-size:13px;background:#fff;cursor:pointer}
.lkc-field select:focus{outline:0;border-color:#3674ae;box-shadow:0 0 0 3px #e4f0fb}
.lkc-lanjut{background:#f4f8fd;border:1px solid #dce7f3;border-radius:12px;padding:12px 14px;margin-bottom:16px}
.lkc-lanjut label{display:flex;align-items:center;gap:6px}
.lkc-lanjut .lkc-help{margin-top:7px}
.lkc-field textarea.terisi{background:#f6f9fc}
.lkc-check{display:flex;align-items:flex-start;gap:10px;padding:11px 13px;margin:-4px 0 16px;border:1px dashed #f0c27a;background:#fffaf0;border-radius:10px;font-size:12px;color:#7a4b06;cursor:pointer;line-height:1.5}
.lkc-check input{width:16px;height:16px;margin:1px 0 0;accent-color:#ef8a0c;flex:none}
.lkc-sudah{background:#f1f8f4;border:1px solid #cdebd9;border-radius:10px;padding:9px 12px;margin:0 0 16px;font-size:12px;color:#25654a}
.lkc-sudah ul{margin:5px 0 0;padding-left:18px}
.lkc-badge.jalan{background:#fff3df;color:#9a5a00}
.lkc-badge.lanjut{background:#eaf2fd;color:#245fa6}
.lkc-bar .bi{font-size:11px;flex:none}
.lkc-alert .lkc-btn-mini{margin-left:auto;border:1px solid #9fd8b8;background:#fff;color:#166f48;border-radius:8px;padding:5px 10px;font:inherit;font-size:12px;font-weight:800;cursor:pointer}
.lkc-help{color:#7b8da2;font-size:11px;line-height:1.6;margin:6px 0 0}.lkc-help.example{background:#f6f9fd;border:1px dashed #d4e1ef;border-radius:8px;padding:7px 10px}
.lkc-count{float:right;font-weight:600;color:#93a3b5;font-size:10.5px}.lkc-count.short{color:#c0392b}.lkc-count.ok{color:#14895c}
.lkc-dialog-actions{position:sticky;bottom:0;z-index:2;display:flex;justify-content:flex-end;align-items:center;gap:9px;flex-wrap:wrap;margin:6px -22px 0;padding:14px 22px;background:#fff;border-top:1px solid #edf1f6;box-shadow:0 -6px 14px rgba(25,60,99,.05)}
.lkc-dialog-actions .lkc-btn{min-height:42px;padding:10px 18px}
#lkcSimpan{min-width:160px}
.lkc-readonly{white-space:pre-wrap;overflow-wrap:anywhere;background:#f6f9fc;padding:12px;border:1px solid #e2eaf2;border-radius:9px;font-size:12px;line-height:1.6}
.lkc-view-row{margin-bottom:13px}.lkc-view-row strong{font-size:11px;color:#5e7590;display:block;margin-bottom:6px}
.lkc-proof-link{color:#225eaa;font-weight:700;text-decoration:none;font-size:12px;overflow-wrap:anywhere}.lkc-proof-link:hover{text-decoration:underline}
.lkc-lockbox{text-align:center;padding:10px 6px 4px}.lkc-lockbox i{font-size:34px;color:#7d93ab}.lkc-lockbox p{font-size:13px;color:#445f79;line-height:1.7;margin:10px 0 0}
body.lkc-modal-open{overflow:hidden}
@media(max-width:980px){.lkc-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:640px){.lkc-stats{grid-template-columns:1fr}.lkc-hero{padding:20px}.lkc-hero-icon{display:none}.lkc-head{padding:15px}.lkc-dialog-body{padding:16px}.lkc-row2{grid-template-columns:1fr}}
/* ===== Kalender ringkas ===== */
.lkc-calendar{min-width:720px}
.lkc-weekdays span{font-size:11px;padding:6px 0}
.lkc-week{grid-template-rows:30px repeat(var(--jalur,1),22px) minmax(18px,1fr);min-height:88px}
.lkc-day{padding:4px 6px}
.lkc-dayhead{min-height:22px}
.lkc-daynum{width:22px;height:22px;font-size:11.5px}
.lkc-ptag{font-size:8.5px;padding:1px 5px;top:2px}
.lkc-bar{height:19px;margin:0 3px;padding:0 7px;gap:5px;font-size:10.5px;border-radius:5px}
.lkc-addhint,.lkc-lockhint{font-size:9.5px}
/* Atribut hidden harus menang atas display:inline-flex milik .lkc-btn */
.lkc-overlay [hidden],.lkc [hidden]{display:none !important}
/* ===== Tabel riwayat ringkas ===== */
.lkc-table th{padding:8px 10px;font-size:10.5px}
.lkc-table td{padding:8px 10px;font-size:11.5px;line-height:1.45}
.lkc-table .lkc-badge{font-size:9.5px;padding:3px 7px}
.lkc-table .lkc-badge-mini{margin-left:4px;padding:1px 6px;font-size:9px;vertical-align:1px}
.lkc-field.invalid input,.lkc-field.invalid textarea,.lkc-field.invalid .lkc-inputicon input{border-color:#e05252;background:#fffafa}
.lkc-field.invalid input:focus,.lkc-field.invalid textarea:focus{box-shadow:0 0 0 3px #fde3e3;border-color:#d93b3b}
.lkc-err{display:flex;align-items:flex-start;gap:6px;margin:6px 0 0;font-size:11.5px;font-weight:600;color:#c22f2f;line-height:1.45}
.lkc-err i{margin-top:1px}
.lkc-editinfo{display:flex;gap:10px;align-items:flex-start;padding:10px 12px;margin-bottom:14px;border-radius:10px;background:#fff8e8;border:1px solid #f5dca4;color:#7a5410;font-size:12px;line-height:1.55}
.lkc-editinfo i{font-size:16px;color:#d18a07;margin-top:1px}
.lkc-edit-btn{display:inline-flex;align-items:center;gap:5px;padding:5px 10px;border-radius:8px;border:1px solid #d6e2ef;background:#fff;color:#225eaa;font-size:11px;font-weight:700;cursor:pointer;white-space:nowrap}
.lkc-edit-btn:hover{background:#f1f7ff;border-color:#9dbbe0}
.lkc-rincian{margin:0;padding:0;list-style:none;display:grid;gap:8px}
.lkc-rincian li{padding:10px 12px;border:1px solid #e3eaf2;border-radius:10px;background:#f7faff;font-size:13px;color:#294562;line-height:1.55;white-space:pre-wrap}
.lkc-rincian-head{display:flex;align-items:center;gap:10px;margin-bottom:4px;white-space:normal}
.lkc-rincian-head strong{font-size:12px;color:#173e6c}
.lkc-rincian-head .lkc-edit-btn{margin-left:auto}
.lkc-edit-btn+.lkc-edit-btn{margin-left:5px}
.lkc-rincian-head .lkc-edit-btn+.lkc-edit-btn{margin-left:0}
.lkc-edit-btn.hapus{color:#c22f2f;border-color:#f1d0d0}
.lkc-edit-btn.hapus:hover{background:#fff4f4;border-color:#e6a5a5}
.lkc-btn.light.danger{color:#c22f2f}
.lkc-btn.red{background:#d93b3b;border-color:#d93b3b;color:#fff}
.lkc-btn.red:hover{background:#c22f2f}
.lkc-hapusbox{display:flex;gap:14px;align-items:flex-start;padding:16px;border-radius:12px;background:#fff6f6;border:1px solid #f5d0d0;margin-bottom:6px}
.lkc-hapusbox>i{font-size:22px;color:#d93b3b;margin-top:2px}
.lkc-hapusbox strong{display:block;font-size:15px;color:#7f1d1d;margin-bottom:4px}
.lkc-hapusbox p{margin:0 0 8px;font-size:12px;color:#8a4a4a}
.lkc-hapusbox blockquote{margin:0 0 8px;padding:8px 11px;border-left:3px solid #e8a3a3;background:#fff;border-radius:6px;font-size:12.5px;color:#4a2b2b}
.lkc-hapusbox small{font-size:11px;color:#a05a5a}
.lkc-aksi{text-align:center;white-space:nowrap}
.lkc-aksi .lkc-edit-btn{width:30px;height:30px;padding:0;justify-content:center;font-size:13px}
</style>

<div class="lkc">
    <header class="lkc-hero sim-hero">
        <div>
            <h1>Kalender Logbook Magang</h1>
        </div>
        <i class="bi bi-calendar3 lkc-hero-icon sim-hero-icon" aria-hidden="true"></i>
    </header>

    @if(session('success'))
        <div class="lkc-alert success" role="status" style="align-items:center">
            <i class="bi bi-check-circle"></i> <span>{{ session('success') }}</span>
            @if(session('tanggal_tersimpan'))
                <button type="button" class="lkc-btn-mini" data-tambah-tanggal="{{ session('tanggal_tersimpan') }}"><i class="bi bi-plus-lg"></i> Tambah kegiatan lain di tanggal ini</button>
            @endif
        </div>
    @endif
    @if(session('error'))<div class="lkc-alert error" role="alert">{{ session('error') }}</div>@endif
    @if($errors->any())
        <div class="lkc-alert error" role="alert"><div><strong>Periksa isian:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>
    @endif

    @if($belumMulai)
        <div class="lkc-alert" role="status"><i class="bi bi-lock"></i> Logbook dapat diisi setelah Admin menandai magang kamu sudah dimulai. Hubungi Admin BPS Kota Batu jika magang sudah berjalan.</div>
    @elseif($wajibAbsen && !$presensiTersedia)
        <div class="lkc-alert warn" role="status"><i class="bi bi-exclamation-triangle"></i> Data presensi tidak dapat dibaca saat ini, sehingga logbook belum bisa diisi. Coba lagi beberapa saat lagi atau hubungi Admin.</div>
    @elseif($absenTerlewatHariIni)
        <div class="lkc-alert error" role="status">
            <i class="bi bi-lock"></i>
            <span>Batas absen hari ini ({{ \App\Support\JamAbsen::rentang(now()) }}) sudah lewat dan kamu tidak absen, jadi logbook tanggal ini terkunci.</span>
        </div>
    @elseif($belumAbsenHariIni)
        <div class="lkc-alert warn" role="status">
            <i class="bi bi-fingerprint"></i>
            <span>Kamu belum absen masuk hari ini. Batas absen <strong>{{ \App\Support\JamAbsen::rentang(now()) }}</strong>; logbook hari ini terbuka setelah absen.
                @if($presensiUrl && \App\Support\JamAbsen::status() === 'buka')<a href="{{ $presensiUrl }}" target="_blank" rel="noopener">Buka aplikasi Presensi <i class="bi bi-box-arrow-up-right"></i></a>@endif
            </span>
        </div>
    @endif

    <div class="lkc-stats">
        <div class="lkc-stat"><i class="bi bi-journals"></i><div><span>Total Kegiatan</span><strong>{{ $statistik['total'] ?? 0 }}</strong></div></div>
        <div class="lkc-stat green"><i class="bi bi-check-circle"></i><div><span>Disetujui</span><strong>{{ $statistik['disetujui'] ?? 0 }}</strong></div></div>
        <div class="lkc-stat red"><i class="bi bi-x-circle"></i><div><span>Ditolak Admin</span><strong>{{ $statistik['ditolak'] ?? 0 }}</strong></div></div>
        <div class="lkc-stat orange"><i class="bi bi-person-check"></i><div><span>Hari Hadir Bulan Ini</span><strong>{{ $statistik['hadir'] ?? '—' }}</strong></div></div>
    </div>

    <div class="lkc-info">
        <span><b>Tim Kerja:</b> {{ $namaDivisi }}</span>
        <span><b>Pembimbing:</b> {{ $namaPembimbing }}</span>
        <span><b>Periode:</b> {{ $batasAwal ? \Carbon\Carbon::parse($batasAwal)->format('d/m/Y') : '—' }} – {{ $batasAkhir ? \Carbon\Carbon::parse($batasAkhir)->format('d/m/Y') : '—' }}</span>
    </div>

    <section class="lkc-panel" aria-label="Kalender logbook">
        <div class="lkc-head">
            <div><h2>Kalender Kegiatan</h2><p>Bar berwarna berisi kegiatan (memanjang jika beberapa hari). Lingkaran tanggal menunjukkan status presensi.</p></div>
            <div class="lkc-toolbar">
                <div class="lkc-month">
                    <a class="lkc-nav" href="{{ route('mahasiswa.logbook', ['bulan' => $awalBulan->copy()->subMonth()->format('Y-m')]) }}" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></a>
                    <strong>{{ $awalBulan->translatedFormat('F Y') }}</strong>
                    <a class="lkc-nav" href="{{ route('mahasiswa.logbook', ['bulan' => $awalBulan->copy()->addMonth()->format('Y-m')]) }}" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"></i></a>
                </div>
                <button class="lkc-btn" type="button" id="lkcTambah" @disabled(!$adaYangBisaDiisi)><i class="bi bi-plus-lg"></i> Tambah Kegiatan</button>
            </div>
        </div>
        <div class="lkc-calendar-scroll">
            <div class="lkc-calendar">
                <div class="lkc-weekdays">@foreach($namaHari as $i => $hari)<span class="{{ in_array($i, [0, 6], true) ? 'weekend' : '' }}">{{ $hari }}</span>@endforeach</div>
                @foreach($kalender as $m => $minggu)
                    @php $barMinggu = $barKalender[$m] ?? ['bar' => [], 'jalur' => 0]; @endphp
                    <div class="lkc-week" style="--jalur: {{ max(1, $barMinggu['jalur']) }}">
                        @foreach($minggu as $kolom => $hari)
                            @php
                                $kode = $hari['presensi']['kode'];
                                $tandai = in_array($kode, ['hadir', 'izin', 'sakit', 'tidak_hadir', 'belum_absen'], true) ? 'p-' . $kode : '';
                                $jumlahLb = count($hari['logbooks']);
                                $kelas = collect([
                                    !$hari['di_bulan'] ? 'other' : null,
                                    $hari['akhir_pekan'] || $hari['libur'] ? 'weekend' : null,
                                    $hari['di_bulan'] && !$hari['di_periode'] ? 'outside-period' : null,
                                    $hari['hari_ini'] ? 'today' : null,
                                ])->filter()->implode(' ');
                                $aria = $hari['label'] . ', ' . $hari['presensi']['label']
                                    . ($jumlahLb ? ', ' . $jumlahLb . ' kegiatan' : '') . ($hari['bisa_isi'] ? ', bisa diisi' : '');
                                $tag = $hari['di_bulan'] ? 'button' : 'div';
                            @endphp
                            <{{ $tag }} @if($hari['di_bulan']) type="button" data-date="{{ $hari['tanggal'] }}" aria-label="{{ $aria }}" title="{{ $hari['libur'] && $kode !== 'libur' ? $hari['libur'] . ' · ' : '' }}{{ $hari['presensi']['label'] }}" @else aria-hidden="true" @endif
                                class="lkc-day {{ $kelas }}" style="grid-column: {{ $kolom + 1 }}">
                                <span class="lkc-dayhead">
                                    <span class="lkc-daynum {{ $hari['di_bulan'] ? $tandai : '' }}">{{ str_pad($hari['angka'], 2, '0', STR_PAD_LEFT) }}</span>
                                    @if($hari['di_bulan'] && $tandai)
                                        <span class="lkc-ptag {{ $tandai }}">{{ match($kode) { 'hadir' => $hari['presensi']['label'] === 'Hadir (WFH)' ? 'WFH' : 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'tidak_hadir' => 'Absen', default => 'Belum absen' } }}</span>
                                    @elseif($hari['di_bulan'] && $hari['libur'])
                                        <span class="lkc-ptag libur">{{ \Illuminate\Support\Str::limit($hari['libur'], 18) }}</span>
                                    @endif
                                </span>
                                @if($hari['di_bulan'] && $hari['bisa_isi'])
                                    <span class="lkc-addhint">+ {{ $jumlahLb ? 'Tambah kegiatan' : 'Isi kegiatan' }}</span>
                                @elseif($hari['di_bulan'] && !$jumlahLb && $kode === 'belum_absen' && $wajibAbsen)
                                    <span class="lkc-lockhint"><i class="bi bi-lock"></i> Absen dulu</span>
                                @endif
                            </{{ $tag }}>
                        @endforeach

                        @foreach($barMinggu['bar'] as $bar)
                            @php
                                $lb = $bar['logbook'];
                                $bisaKlik = isset($dataHari[$bar['tanggal']]);
                                $judul = \Illuminate\Support\Str::of($lb['kegiatan'])->before("\n")->squish();
                                $kelasBar = $lb['warna'] . (!$bar['awal'] ? ' lanjut-kiri' : '') . (!$bar['akhir'] ? ' lanjut-kanan' : '') . (!empty($bar['sambung_kiri']) ? ' sambung' : '') . (!$bisaKlik ? ' mati' : '');
                            @endphp
                            <{{ $bisaKlik ? 'button' : 'div' }} @if($bisaKlik) type="button" data-id="{{ $lb['id'] }}" data-date="{{ $bar['tanggal'] }}" @endif
                                class="lkc-bar {{ $kelasBar }}"
                                style="grid-column: {{ $bar['kolom'] }} / span {{ $bar['lebar'] }}; grid-row: {{ $bar['jalur'] + 1 }}"
                                title="{{ $lb['rentang'] }} · {{ $lb['status'] === 'ditolak' ? 'Ditolak Admin' : 'Disetujui' }}{{ $lb['berlanjut'] ? ' · Belum selesai' : '' }} — {{ \Illuminate\Support\Str::limit($lb['kegiatan'], 160) }}">
                                @if($bar['judul'])
                                    <i class="lkc-dot" aria-hidden="true"></i>
                                @endif
                                @if($lb['lanjutan'])
                                    <i class="bi bi-arrow-return-right" aria-label="lanjutan"></i>
                                @endif
                                <span class="{{ $bar['judul'] ? '' : 'lkc-sr' }}">{{ $judul }}</span>
                                @if($bar['berlanjut'] ?? $lb['berlanjut'])
                                    <i class="bi bi-hourglass-split" aria-label="belum selesai" style="margin-left:auto"></i>
                                @endif
                            </{{ $bisaKlik ? 'button' : 'div' }}>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
        <div class="lkc-legend">
            <b>Presensi</b>
            <span><i class="lkc-daynum p-hadir"></i>Hadir</span>
            <span><i class="lkc-daynum p-izin"></i>Izin</span>
            <span><i class="lkc-daynum p-sakit"></i>Sakit</span>
            <span><i class="lkc-daynum p-tidak_hadir"></i>Tidak masuk</span>
            <span><i class="lkc-daynum p-belum_absen"></i>Belum absen</span>
            <b style="margin-left:8px">Logbook</b>
            <span><i class="lkc-swatch biru"></i><i class="lkc-swatch hijau"></i><i class="lkc-swatch oranye"></i><i class="lkc-swatch tosca"></i><i class="lkc-swatch ungu"></i> Kegiatan (bar memanjang = beberapa hari)</span>
            <span><i class="lkc-dot"></i>Disetujui</span>
            <span><i class="lkc-swatch ditolak"></i>Ditolak Admin</span>
            <span><i class="lkc-swatch weekend"></i>Sabtu / Minggu / Libur</span>
        </div>
    </section>

    <section class="lkc-panel" aria-label="Riwayat logbook">
        <div class="lkc-head"><div><h2>Riwayat Kegiatan</h2><p>Semua logbook langsung tercatat. Admin dapat menolak kegiatan yang tidak sesuai beserta alasannya.</p></div>
            <div class="lkc-toolbar">
                <a class="lkc-btn light" href="{{ route('mahasiswa.logbook.laporan', ['format' => 'docx']) }}"><i class="bi bi-file-earmark-word" style="color:#2b579a"></i> Unduh Word</a>
                <button class="lkc-btn" type="button" id="lkcUnduhPdf" data-url="{{ route('mahasiswa.logbook.laporan') }}"><i class="bi bi-file-earmark-pdf"></i> Unduh PDF</button>
            </div>
        </div>
        <div class="lkc-table-scroll">
            <table class="lkc-table">
                <thead><tr><th>Tanggal</th><th>Deskripsi Aktivitas</th><th>Capaian</th><th>Bukti</th><th>Status</th><th>Catatan Admin</th>@if($bisaEdit)<th style="text-align:center">Aksi</th>@endif</tr></thead>
                <tbody>
                    @forelse($logbooks as $logbook)
                        <tr>
                            <td style="white-space:nowrap">{{ $logbook->rentang_label }}</td>
                            {{-- Kolom ini memakai white-space:pre-wrap, jadi lencana ditulis menempel tanpa baris kosong. --}}
                            <td class="activity">{{ $logbook->kegiatan }}@if($logbook->lanjutan_dari) <span class="lkc-badge lanjut lkc-badge-mini"><i class="bi bi-arrow-return-right"></i> Lanjutan</span>@endif @if($logbook->berlanjut)<span class="lkc-badge jalan lkc-badge-mini"><i class="bi bi-hourglass-split"></i> Belum selesai</span>@endif</td>
                            <td class="activity">{{ $logbook->capaian ?: '—' }}</td>
                            <td>
                                @if(\App\Support\Tautan::valid($logbook->link_bukti))
                                    <a class="lkc-proof-link" style="white-space:nowrap" href="{{ $logbook->link_bukti }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right"></i> Buka Bukti</a>
                                @else — @endif
                            </td>
                            <td>
                                @if($logbook->status === 'ditolak')
                                    <span class="lkc-badge no"><i class="bi bi-x-circle"></i> Ditolak</span>
                                @else
                                    <span class="lkc-badge ok"><i class="bi bi-check-circle"></i> Disetujui</span>
                                @endif
                            </td>
                            <td>{{ $logbook->catatan_admin ?: '—' }}</td>
                            @if($bisaEdit)
                                <td class="lkc-aksi"><button type="button" class="lkc-edit-btn" data-edit='@json($logbook->untukKalender())' title="Edit kegiatan" aria-label="Edit kegiatan {{ $logbook->rentang_label }}"><i class="bi bi-pencil-square"></i></button><button type="button" class="lkc-edit-btn hapus" data-hapus='@json($logbook->untukKalender())' title="Hapus kegiatan" aria-label="Hapus kegiatan {{ $logbook->rentang_label }}"><i class="bi bi-trash3"></i></button></td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $bisaEdit ? 7 : 6 }}" style="text-align:center;padding:35px;color:#8193a8">Belum ada logbook. Klik tanggal di kalender untuk mulai mencatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logbooks->hasPages())<div class="lkc-footer"><span>Menampilkan {{ $logbooks->firstItem() }}–{{ $logbooks->lastItem() }} dari {{ $logbooks->total() }} kegiatan</span>{{ $logbooks->links() }}</div>@endif
    </section>
</div>

{{-- POPUP --}}
<div id="lkcModal" class="lkc-overlay" role="dialog" aria-modal="true" aria-labelledby="lkcModalTitle" aria-hidden="true">
    <div class="lkc-dialog">
        <div class="lkc-dialog-head"><div><h2 id="lkcModalTitle">Tambah Kegiatan</h2><small id="lkcModalSub"></small></div><button type="button" class="lkc-close" data-close aria-label="Tutup">&times;</button></div>
        <div class="lkc-dialog-body">
            <form action="{{ route('mahasiswa.logbook.simpan') }}" method="POST" id="lkcForm" novalidate
                  data-simpan-url="{{ route('mahasiswa.logbook.simpan') }}" data-ubah-url="{{ route('mahasiswa.logbook.ubah', ['logbook' => '__ID__']) }}">
                @csrf
                <input id="lkcMethod" type="hidden" name="_method" value="PUT" disabled>
                <input id="lkcEditId" type="hidden" name="edit_id" value="{{ old('edit_id') }}" disabled>
                <input id="lkcGanti" type="hidden" name="ganti_id" value="{{ old('ganti_id') }}">
                <div class="lkc-editinfo" id="lkcEditInfo" hidden><i class="bi bi-pencil-square"></i><div><strong>Mode edit</strong> · <span id="lkcEditTanggal"></span><br>Ubah deskripsi, capaian, atau tautan bukti. Tanggal mulai tetap, tapi <strong>tanggal selesai bisa diperpanjang</strong> (mis. 7 → 8 Des) kalau kegiatannya berlanjut, jadi satu deskripsi mencakup beberapa hari.@if($wajibAbsen) Hari kerja tambahan harus sudah absen.@endif</div></div>

                <div class="lkc-sudah" id="lkcSudah" hidden><strong><i class="bi bi-check2-circle"></i> Sudah diisi di tanggal ini:</strong><ul id="lkcSudahList"></ul>Isi kegiatan lain dengan topik berbeda di bawah.</div>

                @if($kegiatanBerjalan->isNotEmpty())
                    <div class="lkc-lanjut lkc-field" id="lkcLanjutWrap">
                        <label for="lkcLanjut"><i class="bi bi-hourglass-split" style="color:#ef8a0c"></i> Kegiatan</label>
                        <select id="lkcLanjut" name="lanjutan_dari">
                            <option value="">+ Kegiatan baru (ketik sendiri)</option>
                            <optgroup label="Lanjutkan kegiatan yang belum selesai">
                                @foreach($kegiatanBerjalan as $kb)
                                    <option value="{{ $kb['id'] }}" data-akhir="{{ $kb['akhir'] }}" @selected((string) old('lanjutan_dari') === (string) $kb['id'])>{{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($kb['kegiatan']), 70) }} (terakhir {{ $kb['rentang'] }})</option>
                                @endforeach
                            </optgroup>
                        </select>
                        <p class="lkc-help">Pilih kegiatan yang belum selesai supaya tidak perlu mengetik ulang deskripsinya. Cukup isi capaian/progres hari ini.</p>
                    </div>
                @endif
                <div class="lkc-row2" id="lkcRowTanggal">
                    <div class="lkc-field">
                        <label>Tanggal mulai</label>
                        <div class="lkc-datebox"><i class="bi bi-calendar-event"></i><span id="lkcTanggalLabel">—</span></div>
                        <input id="lkcTanggal" type="hidden" name="tanggal" value="{{ old('tanggal') }}">
                    </div>
                    <div class="lkc-field">
                        <label for="lkcSelesai" id="lkcSelesaiLabel">Tanggal selesai *</label>
                        <input id="lkcSelesai" type="date" name="tanggal_selesai" max="{{ $maksTanggal }}" value="{{ old('tanggal_selesai') }}" required>
                    </div>
                </div>
                <p class="lkc-help" id="lkcHelpTanggal" style="margin:-8px 0 16px">Kegiatan satu hari: tanggal selesai sama dengan tanggal mulai. Jika dikerjakan beberapa hari (mis. tanggal 1–3), pilih tanggal terakhirnya; cukup satu deskripsi.@if($wajibAbsen) Setiap hari kerja dalam rentang harus sudah absen masuk.@endif</p>

                <div class="lkc-field">
                    <label for="lkcKegiatan">Deskripsi aktivitas * <span class="lkc-count" data-count-for="lkcKegiatan"></span></label>
                    <textarea id="lkcKegiatan" name="kegiatan" minlength="5" maxlength="5000" required placeholder="Contoh: Melakukan perbaikan data Sensus 2026 dan membuat publikasi">{{ old('kegiatan') }}</textarea>
                </div>
                <div class="lkc-field">
                    <label for="lkcCapaian">Capaian * <span class="lkc-count" data-count-for="lkcCapaian"></span></label>
                    <textarea id="lkcCapaian" name="capaian" minlength="5" maxlength="3000" required placeholder="Contoh: Membuat publikasi atau file Excel hasil perbaikan data">{{ old('capaian') }}</textarea>
                    <p class="lkc-help">Tuliskan hasil nyata kegiatan, misalnya publikasi, tabel Excel, atau laporan. Minimal 5 karakter.</p>
                </div>
                <div class="lkc-field">
                    <label for="lkcBukti">Tautan bukti kegiatan *</label>
                    <div class="lkc-inputicon"><i class="bi bi-link-45deg"></i><input id="lkcBukti" type="url" name="link_bukti" maxlength="2048" required placeholder="https://drive.google.com/... atau tautan lain" value="{{ old('link_bukti') }}"></div>
                    <p class="lkc-help">Boleh tautan apa saja (Google Drive, OneDrive, Dropbox, GitHub, dll.). Pastikan aksesnya bisa dibuka Admin.</p>
                </div>
                <div class="lkc-dialog-actions">
                    <button type="button" class="lkc-btn light" data-close>Batal</button>
                    <button type="submit" class="lkc-btn" id="lkcSimpan"><i class="bi bi-send"></i> Simpan Logbook</button>
                </div>
            </form>

            <div id="lkcExisting" hidden>
                <div class="lkc-view-row"><strong>Tanggal</strong><div id="lkcExistingDate"></div></div>
                <div class="lkc-view-row"><strong>Status</strong><div id="lkcExistingStatus"></div></div>
                <div class="lkc-view-row"><strong>Deskripsi Aktivitas</strong><div class="lkc-readonly" id="lkcExistingText"></div></div>
                <div class="lkc-view-row" id="lkcExistingCapaianRow"><strong>Capaian</strong><div class="lkc-readonly" id="lkcExistingCapaian"></div></div>
                <div class="lkc-view-row" id="lkcRincianRow" hidden><strong>Capaian per hari</strong><ol class="lkc-rincian" id="lkcRincian"></ol></div>
                <div class="lkc-view-row" id="lkcExistingBuktiRow"><strong>Bukti Kegiatan</strong><a id="lkcExistingBukti" class="lkc-proof-link" target="_blank" rel="noopener noreferrer"></a></div>
                <div class="lkc-view-row" id="lkcExistingNoteRow"><strong>Catatan Admin</strong><div class="lkc-readonly" id="lkcExistingNote"></div></div>
                <div class="lkc-dialog-actions">
                    <button type="button" class="lkc-btn light" data-close>Tutup</button>
                    <button type="button" class="lkc-btn light danger" id="lkcHapus" hidden><i class="bi bi-trash3"></i> Hapus</button>
                    <button type="button" class="lkc-btn light" id="lkcEdit" hidden><i class="bi bi-pencil-square"></i> Edit</button>
                    <button type="button" class="lkc-btn light" id="lkcTambahLain" hidden><i class="bi bi-plus-lg"></i> Tambah Kegiatan Lain</button>
                    <button type="button" class="lkc-btn" id="lkcIsiUlang" hidden><i class="bi bi-arrow-repeat"></i> Isi Ulang</button>
                </div>
            </div>

            <div id="lkcHapusView" hidden>
                <div class="lkc-hapusbox">
                    <i class="bi bi-trash3"></i>
                    <div>
                        <strong>Hapus kegiatan ini?</strong>
                        <p id="lkcHapusInfo"></p>
                        <blockquote id="lkcHapusTeks"></blockquote>
                        <small>Kegiatan yang dihapus tidak bisa dikembalikan.</small>
                    </div>
                </div>
                <form method="POST" id="lkcHapusForm" data-url="{{ route('mahasiswa.logbook.hapus', ['logbook' => '__ID__']) }}">
                    @csrf
                    @method('DELETE')
                    <div class="lkc-dialog-actions">
                        <button type="button" class="lkc-btn light" id="lkcHapusBatal">Batal</button>
                        <button type="submit" class="lkc-btn red" id="lkcHapusYa"><i class="bi bi-trash3"></i> Ya, Hapus</button>
                    </div>
                </form>
            </div>

            <div id="lkcLocked" hidden>
                <div class="lkc-lockbox"><i class="bi bi-lock"></i><p id="lkcLockedText"></p></div>
                <div class="lkc-dialog-actions">
                    @if($presensiUrl)<a class="lkc-btn green" id="lkcPresensiLink" href="{{ $presensiUrl }}" target="_blank" rel="noopener" hidden><i class="bi bi-fingerprint"></i> Buka Presensi</a>@endif
                    <button type="button" class="lkc-btn light" data-close>Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('lkcModal');
    const form = document.getElementById('lkcForm');
    if (!modal || !form) return;
    const $ = id => document.getElementById(id);
    const existing = $('lkcExisting'), locked = $('lkcLocked');
    const dateInput = $('lkcTanggal'), endInput = $('lkcSelesai');
    const textarea = $('lkcKegiatan'), capaianInput = $('lkcCapaian'), buktiInput = $('lkcBukti');
    const saveButton = $('lkcSimpan'), title = $('lkcModalTitle'), sub = $('lkcModalSub');
    const days = @json($dataHari);
    const entries = @json($dataEntri);
    const gantiInput = $('lkcGanti');
    const lanjutSelect = $('lkcLanjut'), lanjutWrap = $('lkcLanjutWrap');
    const berjalan = @json($kegiatanBerjalan->keyBy('id'));
    const bisaEdit = @json($bisaEdit);

    // Pilih kegiatan yang belum selesai: deskripsi & tautan terisi otomatis.
    const pakaiLanjutan = () => {
        const kb = lanjutSelect && berjalan[lanjutSelect.value];
        if (kb) {
            textarea.value = kb.kegiatan;
            if (!buktiInput.value) buktiInput.value = kb.link_bukti || '';
            textarea.classList.add('terisi');
            capaianInput.focus();
        } else if (textarea.classList.contains('terisi')) {
            textarea.value = '';
            buktiInput.value = '';
            textarea.classList.remove('terisi');
        }
        counters();
    };
    lanjutSelect?.addEventListener('change', pakaiLanjutan);

    // Hanya kegiatan yang terakhir dikerjakan sebelum tanggal ini yang bisa dilanjutkan.
    const saringLanjutan = date => {
        if (!lanjutSelect) return;
        let ada = 0;
        lanjutSelect.querySelectorAll('option[data-akhir]').forEach(o => {
            const boleh = o.dataset.akhir < date;
            o.hidden = !boleh; o.disabled = !boleh;
            if (boleh) ada++;
            if (!boleh && o.selected) lanjutSelect.value = '';
        });
        lanjutWrap.hidden = ada === 0;
    };

    const tampilkanSudahAda = date => {
        const ids = days[date]?.logbooks || [];
        const list = $('lkcSudahList');
        list.innerHTML = '';
        ids.map(id => entries[id]).filter(Boolean).forEach(e => {
            const li = document.createElement('li');
            li.textContent = e.kegiatan.split('\n')[0].slice(0, 90) + (e.status === 'ditolak' ? ' (ditolak)' : '');
            list.append(li);
        });
        $('lkcSudah').hidden = ids.length === 0;
    };
    const today = @json($hariIni);
    const maxDate = @json($maksTanggal);

    const validUrl = value => { try { const u = new URL(value); return ['http:', 'https:'].includes(u.protocol) && !!u.hostname; } catch (_) { return false; } };
    const presensiText = p => {
        if (!p) return '';
        if (p.kode === 'hadir') return 'Presensi: ' + p.label + (p.jam_masuk ? ' · masuk ' + p.jam_masuk : '') + (p.jam_pulang ? ' · pulang ' + p.jam_pulang : '');
        return 'Presensi: ' + p.label + (p.keterangan ? ' — ' + p.keterangan : '');
    };
    const counters = () => document.querySelectorAll('[data-count-for]').forEach(el => {
        const n = ($(el.dataset.countFor).value || '').trim().length;
        el.textContent = n === 0 ? 'min. 5 karakter' : (n < 5 ? n + ' karakter (min. 5)' : '✓ ' + n + ' karakter');
        el.classList.toggle('short', n > 0 && n < 5);
        el.classList.toggle('ok', n >= 5);
    });
    [textarea, capaianInput].forEach(el => el.addEventListener('input', counters));

    let lastTrigger = null;
    const open = () => { modal.classList.add('open'); modal.setAttribute('aria-hidden', 'false'); document.body.classList.add('lkc-modal-open'); modal.querySelector('.lkc-close').focus(); };
    const close = () => { modal.classList.remove('open'); modal.setAttribute('aria-hidden', 'true'); document.body.classList.remove('lkc-modal-open'); lastTrigger?.focus(); };
    const hapusView = $('lkcHapusView');
    const only = el => { [form, existing, locked, hapusView].forEach(x => x.hidden = x !== el); };

    // Konfirmasi hapus di dalam popup (bukan dialog bawaan browser).
    let kembaliDariHapus = null;
    const showHapus = (lb, kembali) => {
        only(hapusView);
        kembaliDariHapus = kembali || null;
        title.textContent = 'Hapus Kegiatan';
        sub.textContent = lb.rentang || '';
        $('lkcHapusInfo').textContent = 'Tanggal: ' + (lb.rentang || '-') + (lb.lanjutan ? ' · isian lanjutan' : '');
        $('lkcHapusTeks').textContent = (lb.kegiatan || '').split('\n')[0].slice(0, 160);
        const f = $('lkcHapusForm');
        f.action = f.dataset.url.replace('__ID__', lb.id);
        $('lkcHapusYa').disabled = false;
        $('lkcHapusYa').innerHTML = '<i class="bi bi-trash3"></i> Ya, Hapus';
        open();
    };
    $('lkcHapusBatal').addEventListener('click', () => kembaliDariHapus ? kembaliDariHapus() : close());
    $('lkcHapusForm').addEventListener('submit', () => { $('lkcHapusYa').disabled = true; $('lkcHapusYa').textContent = 'Menghapus...'; });

    // Mode form: tambah (POST simpan) atau edit (PUT ubah/{id}).
    const methodInput = $('lkcMethod'), editIdInput = $('lkcEditId');
    const setMode = (lb) => {
        const edit = !!lb;
        form.action = edit ? form.dataset.ubahUrl.replace('__ID__', lb.id) : form.dataset.simpanUrl;
        methodInput.disabled = !edit; editIdInput.disabled = !edit;
        editIdInput.value = edit ? lb.id : '';
        $('lkcEditInfo').hidden = !edit;
        $('lkcHelpTanggal').hidden = edit;
        dateInput.disabled = edit; gantiInput.disabled = edit;
        $('lkcSelesaiLabel').textContent = edit ? 'Tanggal selesai (bisa diperpanjang) *' : 'Tanggal selesai *';
        if (lanjutWrap) { if (edit) lanjutWrap.hidden = true; if (lanjutSelect) lanjutSelect.disabled = edit; }
        if (edit) $('lkcSudah').hidden = true;
        clearErrors();
    };

    const showEdit = (lb) => {
        only(form);
        setMode(lb);
        title.textContent = 'Edit Kegiatan';
        sub.textContent = lb.rentang + (lb.status === 'ditolak' ? ' · ditolak Admin, perbaiki lalu simpan' : '');
        $('lkcEditTanggal').textContent = lb.rentang;
        dateInput.value = lb.tanggal;
        $('lkcTanggalLabel').textContent = fmtTgl(lb.tanggal, true);
        endInput.min = lb.tanggal; endInput.max = maxDate;
        endInput.value = lb.tanggal_selesai || lb.tanggal;
        textarea.value = lb.kegiatan || ''; capaianInput.value = lb.capaian || ''; buktiInput.value = lb.link_bukti || '';
        textarea.classList.remove('terisi');
        saveButton.disabled = false;
        saveButton.innerHTML = '<i class="bi bi-check2-circle"></i> Simpan Perubahan';
        counters();
        open();
        textarea.focus();
    };

    const showForm = (date, keep) => {
        const d = days[date];
        only(form);
        setMode(null);
        title.textContent = 'Tambah Kegiatan';
        sub.textContent = (d ? d.label : date) + (d ? ' · ' + presensiText(d.presensi) : '');
        dateInput.value = date;
        $('lkcTanggalLabel').textContent = d ? d.label : date;
        endInput.min = date;
        endInput.max = maxDate;
        if (!keep) {
            // Default kegiatan satu hari: tanggal selesai = tanggal mulai.
            endInput.value = date; textarea.value = ''; capaianInput.value = ''; buktiInput.value = ''; gantiInput.value = '';
            textarea.classList.remove('terisi');
            if (lanjutSelect) lanjutSelect.value = '';
        }
        saringLanjutan(date);
        tampilkanSudahAda(date);
        saveButton.disabled = false;
        saveButton.innerHTML = '<i class="bi bi-send"></i> Simpan Logbook';
        counters();
        open();
    };

    const BLN = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    const fmtTgl = (iso, tahun) => { const [y, m, dd] = iso.split('-'); return dd + ' ' + BLN[+m - 1] + (tahun ? ' ' + y : ''); };
    const fmtRentang = (a, b) => (!b || a === b) ? fmtTgl(a, true)
        : (a.slice(0, 4) === b.slice(0, 4) ? fmtTgl(a) : fmtTgl(a, true)) + ' – ' + fmtTgl(b, true);
    const jumlahHari = (a, b) => Math.round((new Date(b) - new Date(a)) / 864e5) + 1;
    // Semua isian satu rangkaian (kegiatan yang dilanjutkan) yang tampil di bulan ini.
    const rangkaianDari = lb => Object.values(entries)
        .filter(e => e.rangkaian === lb.rangkaian && e.status !== 'ditolak')
        .sort((a, b) => a.tanggal.localeCompare(b.tanggal) || a.id - b.id);

    const showEntry = (date, id) => {
        const d = days[date] || days[entries[id]?.tanggal];
        const lb = entries[id];
        if (!d || !lb) return;
        only(existing);
        title.textContent = 'Detail Kegiatan';
        sub.textContent = presensiText(d.presensi);
        const rk = lb.status === 'ditolak' ? [lb] : rangkaianDari(lb);
        const awalRk = rk[0].tanggal, akhirRk = rk.reduce((m, e) => (e.tanggal_selesai || e.tanggal) > m ? (e.tanggal_selesai || e.tanggal) : m, awalRk);
        const nHari = jumlahHari(awalRk, akhirRk);
        $('lkcExistingDate').textContent = fmtRentang(awalRk, akhirRk) + (nHari > 1 ? ' (' + nHari + ' hari)' : '');
        // Rangkaian beberapa isian: tampilkan capaian tiap hari, masing-masing bisa diedit.
        const multi = rk.length > 1;
        $('lkcExistingCapaianRow').hidden = multi;
        $('lkcRincianRow').hidden = !multi;
        const ol = $('lkcRincian'); ol.innerHTML = '';
        if (multi) rk.forEach(e => {
            const li = document.createElement('li');
            const head = document.createElement('div'); head.className = 'lkc-rincian-head';
            const tgl = document.createElement('strong'); tgl.textContent = fmtRentang(e.tanggal, e.tanggal_selesai);
            head.append(tgl);
            if (validUrl(e.link_bukti)) { const a = document.createElement('a'); a.href = e.link_bukti; a.target = '_blank'; a.rel = 'noopener noreferrer'; a.className = 'lkc-proof-link'; a.innerHTML = '<i class="bi bi-box-arrow-up-right"></i> Bukti'; head.append(a); }
            if (bisaEdit) {
                const b = document.createElement('button'); b.type = 'button'; b.className = 'lkc-edit-btn'; b.innerHTML = '<i class="bi bi-pencil-square"></i> Edit'; b.onclick = () => showEdit(e); head.append(b);
                const h = document.createElement('button'); h.type = 'button'; h.className = 'lkc-edit-btn hapus'; h.innerHTML = '<i class="bi bi-trash3"></i> Hapus'; h.onclick = () => showHapus(e, () => showEntry(date, id)); head.append(h);
            }
            const p = document.createElement('div'); p.textContent = e.capaian || '—';
            li.append(head, p); ol.append(li);
        });
        $('lkcExistingStatus').innerHTML = (lb.status === 'ditolak'
            ? '<span class="lkc-badge no"><i class="bi bi-x-circle"></i> Ditolak Admin</span>'
            : '<span class="lkc-badge ok"><i class="bi bi-check-circle"></i> Disetujui</span>')
            + (lb.lanjutan ? ' <span class="lkc-badge lanjut"><i class="bi bi-arrow-return-right"></i> Lanjutan</span>' : '')
            + (lb.berlanjut ? ' <span class="lkc-badge jalan"><i class="bi bi-hourglass-split"></i> Belum selesai</span>' : '');
        $('lkcExistingText').textContent = lb.kegiatan || '—';
        $('lkcExistingCapaian').textContent = lb.capaian || '—';
        const link = $('lkcExistingBukti');
        const ok = validUrl(lb.link_bukti);
        $('lkcExistingBuktiRow').hidden = !ok || multi;
        if (ok) { link.href = lb.link_bukti; link.textContent = lb.link_bukti; } else { link.removeAttribute('href'); }
        $('lkcExistingNoteRow').hidden = !lb.catatan_admin;
        $('lkcExistingNote').textContent = lb.catatan_admin || '';
        const ulang = $('lkcIsiUlang');
        const tglUlang = days[lb.tanggal]?.bisa_isi ? lb.tanggal : date;
        ulang.hidden = !(lb.status === 'ditolak' && days[tglUlang]?.bisa_isi);
        ulang.onclick = () => { showForm(tglUlang); gantiInput.value = lb.id; title.textContent = 'Isi Ulang Kegiatan'; };
        const lain = $('lkcTambahLain');
        // Satu tindakan utama: kegiatan ditolak -> Isi Ulang; selain itu -> Tambah Kegiatan Lain.
        lain.hidden = !(days[date]?.bisa_isi) || !ulang.hidden;
        lain.onclick = () => showForm(date);
        const edit = $('lkcEdit');
        edit.hidden = !bisaEdit;
        edit.onclick = () => showEdit(lb);
        const hapus = $('lkcHapus');
        // Rangkaian beberapa isian: hapus per hari lewat daftar "Capaian per hari".
        hapus.hidden = !bisaEdit || multi;
        hapus.onclick = () => showHapus(lb, () => showEntry(date, id));
        open();
    };

    const showLocked = (date, d) => {
        only(locked);
        title.textContent = d.label;
        sub.textContent = presensiText(d.presensi);
        $('lkcLockedText').textContent = d.kunci || 'Tanggal ini tidak dapat diisi.';
        const pl = $('lkcPresensiLink');
        if (pl) pl.hidden = !(d.presensi.kode === 'belum_absen' && d.presensi.bisa_absen);
        open();
    };

    const show = date => {
        const d = days[date];
        if (!d) return;
        if (d.bisa_isi) showForm(date);
        else if (d.logbooks.length) showEntry(date, d.logbooks[0]);
        else showLocked(date, d);
    };

    document.querySelectorAll('.lkc-day[data-date]').forEach(btn => btn.addEventListener('click', () => { lastTrigger = btn; show(btn.dataset.date); }));
    document.querySelectorAll('.lkc-bar[data-id]').forEach(btn => btn.addEventListener('click', () => { lastTrigger = btn; showEntry(btn.dataset.date, btn.dataset.id); }));

    document.querySelectorAll('[data-tambah-tanggal]').forEach(btn => btn.addEventListener('click', () => {
        lastTrigger = btn;
        if (days[btn.dataset.tambahTanggal]?.bisa_isi) showForm(btn.dataset.tambahTanggal);
        else show(btn.dataset.tambahTanggal);
    }));

    document.querySelectorAll('[data-hapus]').forEach(btn => btn.addEventListener('click', () => {
        lastTrigger = btn;
        try { showHapus(JSON.parse(btn.dataset.hapus)); } catch (_) {}
    }));

    document.querySelectorAll('[data-edit]').forEach(btn => btn.addEventListener('click', () => {
        lastTrigger = btn;
        try { showEdit(JSON.parse(btn.dataset.edit)); } catch (_) {}
    }));

    $('lkcTambah')?.addEventListener('click', () => {
        lastTrigger = $('lkcTambah');
        const kosong = Object.keys(days).filter(t => days[t].bisa_isi);
        if (kosong.length) showForm(kosong.includes(today) ? today : kosong[kosong.length - 1]);
        else alert('Tidak ada tanggal yang bisa diisi pada bulan ini.');
    });

    modal.querySelectorAll('[data-close]').forEach(b => b.addEventListener('click', close));
    modal.addEventListener('mousedown', e => { if (e.target === modal) close(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && modal.classList.contains('open')) close(); });

    // Validasi sendiri (form novalidate) dengan pesan bahasa Indonesia di bawah kolom,
    // menggantikan balon bawaan browser "Please fill out this field".
    function setError(el, msg) {
        const field = el.closest('.lkc-field');
        if (!field) return;
        let box = field.querySelector('.lkc-err');
        if (!msg) { field.classList.remove('invalid'); box?.remove(); return; }
        if (!box) { box = document.createElement('p'); box.className = 'lkc-err'; field.append(box); }
        box.innerHTML = '<i class="bi bi-exclamation-circle-fill"></i> ';
        box.append(document.createTextNode(msg));
        field.classList.add('invalid');
    }
    function clearErrors() { [textarea, capaianInput, buktiInput, endInput].forEach(el => setError(el, '')); }
    const cekForm = () => {
        const errs = [];
        const keg = textarea.value.trim(), cap = capaianInput.value.trim(), url = buktiInput.value.trim();
        if (!endInput.disabled) {
            if (!endInput.value) errs.push([endInput, 'Tanggal selesai wajib diisi.']);
            else if (endInput.value < dateInput.value) errs.push([endInput, 'Tanggal selesai tidak boleh sebelum tanggal mulai.']);
            else if (endInput.max && endInput.value > endInput.max) errs.push([endInput, 'Tanggal selesai tidak boleh melewati hari ini atau akhir masa magang.']);
        }
        if (!keg) errs.push([textarea, 'Deskripsi aktivitas belum diisi. Ceritakan kegiatan yang kamu kerjakan.']);
        else if (keg.length < 5) errs.push([textarea, 'Deskripsi aktivitas minimal 5 karakter.']);
        if (!cap) errs.push([capaianInput, 'Capaian belum diisi. Tuliskan hasil dari kegiatan ini.']);
        else if (cap.length < 5) errs.push([capaianInput, 'Capaian minimal 5 karakter.']);
        if (!url) errs.push([buktiInput, 'Tautan bukti kegiatan belum diisi. Tempel link Google Drive atau tautan lain.']);
        else if (!validUrl(url)) errs.push([buktiInput, 'Tautan belum valid. Pastikan diawali https:// (contoh: https://drive.google.com/...).']);
        return errs;
    };
    form.addEventListener('submit', e => {
        clearErrors();
        const errs = cekForm();
        if (errs.length) {
            e.preventDefault();
            errs.forEach(([el, msg]) => setError(el, msg));
            errs[0][0].focus();
            errs[0][0].closest('.lkc-field')?.scrollIntoView({ block: 'center', behavior: 'smooth' });
            return;
        }
        saveButton.disabled = true; saveButton.textContent = 'Menyimpan...';
    });
    [textarea, capaianInput, buktiInput, endInput].forEach(el => el.addEventListener('input', () => setError(el, '')));

    @if($errors->any() && old('edit_id'))
        @php $lbLama = \App\Models\Logbook::where('user_id', auth()->id())->find((int) old('edit_id'))?->untukKalender(); @endphp
        @if($lbLama)
            showEdit(Object.assign(@json($lbLama), { kegiatan: @json(old('kegiatan', '')), capaian: @json(old('capaian', '')), link_bukti: @json(old('link_bukti', '')) }));
            if (@json(old('tanggal_selesai'))) endInput.value = @json(old('tanggal_selesai'));
        @endif
        @foreach(['tanggal_selesai' => 'lkcSelesai', 'kegiatan' => 'lkcKegiatan', 'capaian' => 'lkcCapaian', 'link_bukti' => 'lkcBukti'] as $kolom => $idEl)
            @error($kolom) setError($('{{ $idEl }}'), @json($message)); @enderror
        @endforeach
    @elseif($errors->any() && old('tanggal'))
        const oldDate = @json(old('tanggal'));
        if (days[oldDate]) {
            showForm(oldDate, true);
            endInput.value = @json(old('tanggal_selesai', ''));
            gantiInput.value = @json(old('ganti_id', ''));
            if (lanjutSelect && lanjutSelect.value) textarea.classList.add('terisi');
        }
    @endif
})();
</script>
<script src="{{ asset('vendor/sertifikat/jspdf.umd.min.js') }}"></script>
<script src="{{ asset('vendor/sertifikat/jspdf.plugin.autotable.min.js') }}"></script>
<script>
// Laporan logbook PDF (A4 tegak): identitas, tabel kegiatan, dan kolom tanda tangan kosong.
document.getElementById('lkcUnduhPdf')?.addEventListener('click', async function () {
    const tombol = this, teksAwal = tombol.innerHTML;
    tombol.disabled = true; tombol.innerHTML = '<i class="bi bi-hourglass-split"></i> Membuat PDF...';
    try {
        const res = await fetch(tombol.dataset.url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!res.ok) throw new Error('gagal');
        // Huruf standar PDF tidak mengenal tanda pisah/kutip khusus; ganti ke versi biasa.
        const rapikan = v => typeof v === 'string' ? v.replace(/[\u2013\u2014]/g, '-').replace(/[\u2018\u2019]/g, "'").replace(/[\u201C\u201D]/g, '"').replace(/\u2026/g, '...') : v;
        const d = JSON.parse(JSON.stringify(await res.json()), (k, v) => rapikan(v));
        const doc = new window.jspdf.jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
        const lebar = doc.internal.pageSize.getWidth(), kiri = 20, kanan = lebar - 20;

        // Kotak kop surat kampus/fakultas (diganti mahasiswa), lalu garis ganda.
        doc.setDrawColor(140); doc.setLineWidth(0.3); doc.setLineDashPattern([1.5, 1.2], 0);
        doc.rect(kiri, 12, kanan - kiri, 26);
        doc.setLineDashPattern([], 0); doc.setDrawColor(0);
        doc.setTextColor(127); doc.setFont('helvetica', 'bolditalic'); doc.setFontSize(10);
        doc.text(d.kop.judul, lebar / 2, 22, { align: 'center' });
        doc.setFont('helvetica', 'italic'); doc.setFontSize(8.5);
        doc.text(doc.splitTextToSize(d.kop.keterangan, kanan - kiri - 16), lebar / 2, 28, { align: 'center' });
        doc.setTextColor(0);
        doc.setLineWidth(0.9); doc.line(kiri, 41, kanan, 41);
        doc.setLineWidth(0.3); doc.line(kiri, 42.3, kanan, 42.3);

        doc.setFont('helvetica', 'bold'); doc.setFontSize(12);
        doc.text(d.instansi, lebar / 2, 51, { align: 'center' });
        doc.setFontSize(14);
        doc.text(d.judul, lebar / 2, 58, { align: 'center' });

        doc.autoTable({
            startY: 64, theme: 'plain', margin: { left: kiri, right: 20 },
            styles: { font: 'helvetica', fontSize: 10, cellPadding: { top: 0.8, bottom: 0.8, left: 0, right: 1 }, textColor: 20 },
            columnStyles: { 0: { cellWidth: 45 }, 1: { cellWidth: 4 } },
            body: d.identitas.map(([l, v]) => [l, ':', v]),
        });

        doc.autoTable({
            startY: doc.lastAutoTable.finalY + 6, margin: { left: kiri, right: 20, top: 20, bottom: 20 },
            head: [['No', 'Tanggal', 'Uraian Kegiatan', 'Hasil / Capaian', 'Paraf Pembimbing']],
            body: d.kegiatan.length ? d.kegiatan.map(k => [k.no, k.tanggal, k.kegiatan, k.capaian, ''])
                                    : [[{ content: 'Belum ada kegiatan yang tercatat.', colSpan: 5, styles: { halign: 'center' } }]],
            theme: 'grid', rowPageBreak: 'avoid',
            styles: { font: 'helvetica', fontSize: 9, cellPadding: 2, lineColor: 0, lineWidth: 0.2, textColor: 20, valign: 'top' },
            headStyles: { fillColor: [217, 226, 239], textColor: 20, fontStyle: 'bold', halign: 'center', valign: 'middle' },
            columnStyles: { 0: { cellWidth: 10, halign: 'center' }, 1: { cellWidth: 30 }, 2: { cellWidth: 60 }, 3: { cellWidth: 45 }, 4: { cellWidth: 25 } },
        });

        // Tanda tangan; pindah halaman bila ruang tidak cukup.
        let y = doc.lastAutoTable.finalY + 10;
        if (y + 48 > doc.internal.pageSize.getHeight() - 12) { doc.addPage(); y = 25; }
        const t = d.ttd, kolKiri = kiri + 40, kolKanan = kanan - 40;
        doc.setFont('helvetica', 'normal'); doc.setFontSize(10);
        // Kiri: mahasiswa. Kanan: tempat & tanggal, lalu pembimbing lapangan.
        doc.text(t.kota_tanggal, kolKanan, y, { align: 'center' });
        doc.text('Mengetahui,', kolKanan, y + 6, { align: 'center' });
        doc.text('Pembimbing Lapangan', kolKanan, y + 12, { align: 'center' });
        doc.text('Mahasiswa', kolKiri, y + 12, { align: 'center' });
        doc.setFont('helvetica', 'bold');
        doc.text(t.mahasiswa, kolKiri, y + 40, { align: 'center' });
        doc.text(t.pembimbing || '(......................................)', kolKanan, y + 40, { align: 'center' });
        doc.setFont('helvetica', 'normal');
        doc.text('NIM. ' + (t.nim || '..............'), kolKiri, y + 46, { align: 'center' });
        doc.text('NIP. ' + (t.nip_pembimbing || '........................'), kolKanan, y + 46, { align: 'center' });

        const total = doc.getNumberOfPages();
        for (let i = 1; i <= total; i++) {
            doc.setPage(i); doc.setFontSize(8); doc.setTextColor(120);
            doc.text('Halaman ' + i + ' dari ' + total, lebar / 2, doc.internal.pageSize.getHeight() - 10, { align: 'center' });
        }
        doc.save(d.nama_file + '.pdf');
    } catch (e) {
        alert('PDF belum bisa dibuat. Coba muat ulang halaman.');
    } finally {
        tombol.disabled = false; tombol.innerHTML = teksAwal;
    }
});
</script>
@endsection
