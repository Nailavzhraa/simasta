{{-- resources/views/mahasiswa/bantuan.blade.php --}}
@extends('layouts.app')

@section('title', 'Bantuan - SIMASTA')
@section('page-title', 'Bantuan')
@section('user-role', 'Mahasiswa')
@section('user-avatar', mb_strtoupper(mb_substr(auth()->user()->name ?? 'M', 0, 1)))

@section('sidebar')
    @include('layouts.mahasiswa')
@endsection

@section('content')
@php
    // ISI sesuai kontak resmi BPS Kota Batu. Baris yang null tidak ditampilkan.
    $kontak = [
        'email'    => null,   // contoh: 'admin@domain.go.id'
        'whatsapp' => '+62 821-9000-3579',   // WhatsApp PANDAWA BPS Kota Batu
        'jam'      => ['Senin–Kamis: 07.30–16.00 WIB', 'Jumat: 07.30–16.30 WIB'],
    ];

    $alur = [
        ['bi-file-earmark-text', 'Pengajuan', 'Lengkapi profil dan kirim tautan dokumen persyaratan di menu Dokumen Magang.'],
        ['bi-search', 'Verifikasi Berkas', 'Admin memeriksa kelengkapan dan kesesuaian berkas yang kamu kirim.'],
        ['bi-people', 'Seleksi', 'BPS Kota Batu menentukan peserta magang sesuai kebutuhan tim kerja.'],
        ['bi-patch-check', 'Keputusan', 'Jika diterima, menu kegiatan terbuka dan Admin menetapkan tim kerja serta pembimbing.'],
    ];

    $faq = [
        ['Kenapa beberapa menu terkunci?',
         'Presensi, Posisi Magang, Logbook, serta Penilaian & Sertifikat hanya terbuka setelah kamu dinyatakan diterima magang di BPS Kota Batu.'],
        ['Kenapa logbook hari ini belum bisa diisi?',
         'Logbook terbuka setelah kamu absen masuk di aplikasi Presensi pada hari itu. Setelah absen, muat ulang halaman Logbook. Tanggal saat kamu izin, sakit, atau tidak masuk tidak perlu diisi.'],
        ['Bagaimana jika satu tugas dikerjakan beberapa hari?',
         'Klik tanggal mulai di kalender, lalu isi "Tanggal selesai". Satu deskripsi akan berlaku untuk seluruh tanggal tersebut.'],
        ['Apa yang ditulis di Deskripsi Aktivitas dan Capaian?',
         'Deskripsi aktivitas berisi apa yang kamu kerjakan, misalnya "melakukan perbaikan data Sensus 2026 dan membuat publikasi". Capaian berisi hasilnya, misalnya publikasi atau file Excel. Masing-masing minimal 5 karakter.'],
        ['Tautan bukti apa saja yang boleh dipakai?',
         'Tautan apa pun yang diawali http:// atau https:// (Google Drive, OneDrive, Dropbox, GitHub, dll.). Pastikan aksesnya dapat dibuka oleh Admin.'],
        ['Logbook saya ditolak, apa yang harus dilakukan?',
         'Baca catatan Admin pada logbook tersebut, lalu klik tanggalnya dan pilih "Isi Ulang" untuk mengirim versi yang sudah diperbaiki.'],
        ['Bagaimana cara mendapatkan sertifikat magang?',
         'Setelah penilaian dari Admin dan pembimbing selesai, nilai dan sertifikat tersedia di menu Penilaian & Sertifikat.'],
    ];

    $adaKontak = !empty($kontak['email']) || !empty($kontak['whatsapp']);
@endphp

<style>
.bt{color:#263e59;max-width:1440px;margin:0 auto}
.bt *{box-sizing:border-box}
.bt-hero{background:linear-gradient(110deg,#fff 0%,#edf5ff 65%,#e9f8ee 100%);padding:24px 26px;border:1px solid #d9e6f0;border-radius:15px;display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:17px}
.bt-eyebrow{font-size:10px;font-weight:800;color:#2467a9;letter-spacing:.09em;text-transform:uppercase}
.bt-hero h1{font-size:24px;margin:7px 0;color:#173e6c}
.bt-hero p{font-size:12px;color:#6a7e95;margin:0;line-height:1.65;max-width:720px}
.bt-hero-icon{font-size:30px;color:#477bb5}

.bt-panel{border:1px solid #e1e9f2;border-radius:14px;background:#fff;margin-bottom:17px;overflow:hidden}
.bt-head{padding:17px 20px;border-bottom:1px solid #e9eff5}
.bt-head h2{font-size:16px;color:#193c63;margin:0 0 5px}
.bt-head p{font-size:11px;color:#71839b;margin:0;line-height:1.5}
.bt-body{padding:18px 20px}

.bt-steps{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.bt-step{position:relative;background:#fff;border:1px solid #e1e9f2;padding:16px;border-radius:13px}
.bt-step-top{display:flex;align-items:center;gap:10px;margin-bottom:10px}
.bt-step-icon{font-size:18px;color:#2369b4;background:#ebf3ff;width:40px;height:40px;border-radius:11px;display:grid;place-items:center;flex:0 0 auto}
.bt-step:nth-child(2) .bt-step-icon{color:#c77a19;background:#fff4e3}
.bt-step:nth-child(3) .bt-step-icon{color:#7146b7;background:#f1ebfb}
.bt-step:nth-child(4) .bt-step-icon{color:#0e9866;background:#e7f8ef}
.bt-step-no{font-size:10px;font-weight:800;color:#71839b;text-transform:uppercase;letter-spacing:.06em}
.bt-step b{display:block;font-size:14px;color:#193c63}
.bt-step span.bt-step-text{display:block;font-size:12px;color:#6a7e95;line-height:1.6}

.bt-grid{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);gap:17px;align-items:start}
.bt-grid .bt-panel{margin-bottom:0}

.bt-faq details{border:1px solid #e4ebf3;border-radius:10px;margin-bottom:9px;background:#fff;transition:border-color .15s}
.bt-faq details:last-child{margin-bottom:0}
.bt-faq summary{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:13px 15px;cursor:pointer;list-style:none;color:#294562;font-weight:700;font-size:13px}
.bt-faq summary::-webkit-details-marker{display:none}
.bt-faq summary::after{content:"\F282";font-family:"bootstrap-icons";flex-shrink:0;color:#2467a9;font-size:13px;transition:transform .2s}
.bt-faq details[open] summary::after{transform:rotate(180deg)}
.bt-faq details[open]{border-color:#bcd6f3;background:#f7fbff}
.bt-faq summary:focus-visible{outline:2px solid #2e77c4;outline-offset:2px;border-radius:10px}
.bt-faq p{margin:0;padding:0 15px 14px;color:#5f738b;font-size:12.5px;line-height:1.7}

.bt-contact-row{display:flex;align-items:center;gap:12px;padding:12px 14px;margin-bottom:9px;border-radius:10px;background:#f4f9fe;border:1px solid #e4eef8;color:#345779;text-decoration:none;font-size:12.5px;line-height:1.5}
.bt-contact-row:last-child{margin-bottom:0}
.bt-contact-row i{font-size:17px;color:#2467a9;flex-shrink:0}
a.bt-contact-row:hover{background:#eaf3fd;color:#1a4d88}
a.bt-contact-row:focus-visible{outline:2px solid #2e77c4;outline-offset:2px}
.bt-tip{margin-top:14px;padding:12px 14px;border-radius:10px;background:#effaf3;border:1px solid #c6ebd5;color:#166f48;font-size:12px;line-height:1.6;display:flex;gap:9px}

@media(max-width:1100px){.bt-steps{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:900px){.bt-grid{grid-template-columns:1fr}}
@media(max-width:640px){.bt-steps{grid-template-columns:1fr}.bt-hero{padding:20px}.bt-hero-icon{display:none}.bt-head,.bt-body{padding:15px}}
</style>

<div class="bt">
    <header class="bt-hero">
        <div>
            <h1>Pusat Bantuan</h1>
            <p>Panduan singkat memakai SIMASTA, jawaban atas pertanyaan yang sering muncul, dan cara menghubungi Admin BPS Kota Batu.</p>
        </div>
        <i class="bi bi-question-circle bt-hero-icon" aria-hidden="true"></i>
    </header>

    <section class="bt-panel" aria-labelledby="btAlur">
        <div class="bt-head">
            <h2 id="btAlur">Alur Magang di SIMASTA</h2>
            <p>Empat tahap yang akan kamu lalui, dari pengajuan sampai keputusan.</p>
        </div>
        <div class="bt-body">
            <div class="bt-steps">
                @foreach($alur as $i => [$ikon, $judul, $teks])
                    <div class="bt-step">
                        <div class="bt-step-top">
                            <span class="bt-step-icon"><i class="bi {{ $ikon }}" aria-hidden="true"></i></span>
                            <div><span class="bt-step-no">Tahap {{ $i + 1 }}</span><b>{{ $judul }}</b></div>
                        </div>
                        <span class="bt-step-text">{{ $teks }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <div class="bt-grid">
        <section class="bt-panel" aria-labelledby="btFaq">
            <div class="bt-head">
                <h2 id="btFaq">Pertanyaan yang Sering Diajukan</h2>
                <p>Klik pertanyaan untuk melihat jawabannya.</p>
            </div>
            <div class="bt-body bt-faq">
                @foreach($faq as [$tanya, $jawab])
                    <details>
                        <summary>{{ $tanya }}</summary>
                        <p>{{ $jawab }}</p>
                    </details>
                @endforeach
            </div>
        </section>

        <section class="bt-panel" aria-labelledby="btKontak">
            <div class="bt-head">
                <h2 id="btKontak">Masih Butuh Bantuan?</h2>
                <p>Hubungi Admin SIMASTA. Sebutkan nama dan NIM supaya lebih cepat dibantu.</p>
            </div>
            <div class="bt-body">
                @if(!empty($kontak['email']))
                    <a class="bt-contact-row" href="mailto:{{ $kontak['email'] }}"><i class="bi bi-envelope"></i><span>{{ $kontak['email'] }}</span></a>
                @endif
                @if(!empty($kontak['whatsapp']))
                    <a class="bt-contact-row" href="https://wa.me/{{ preg_replace('/\D/', '', $kontak['whatsapp']) }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp" style="color:#16a34a"></i><span><strong>PANDAWA BPS Kota Batu</strong><br>{{ $kontak['whatsapp'] }}</span></a>
                @endif
                <div class="bt-contact-row"><i class="bi bi-geo-alt"></i><span><strong>Resepsionis BPS Kota Batu</strong><br>Datang langsung pada jam kerja.</span></div>
                @if(!empty($kontak['jam']))
                    <div class="bt-contact-row"><i class="bi bi-clock"></i><span><strong>Jam kerja</strong>@foreach((array) $kontak['jam'] as $jam)<br>{{ $jam }}@endforeach</span></div>
                @endif
                <div class="bt-tip"><i class="bi bi-lightbulb"></i><span>Kendala absen? Pastikan sudah absen masuk di aplikasi Presensi sebelum mengisi logbook hari itu.</span></div>
            </div>
        </section>
    </div>
</div>
@endsection
