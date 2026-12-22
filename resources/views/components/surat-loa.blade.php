@props(['data' => [], 'id' => null])

{{--
    Surat Diterima Magang (LoA) BPS Kota Batu, mengikuti format surat
    "Tanggapan Permohonan Magang". Ukuran desain tetap 794 x 1123 px
    (A4 tegak pada 96 dpi); tampilan diperkecil oleh pembungkus .bps-surat-frame.
    Setiap isian memakai data-surat="..." agar editor admin dapat memperbarui
    pratinjau secara langsung, dan PDF dibuat dari elemen yang sama.
--}}

@php
    $d = $data + [
        'nomor' => '', 'tanggal' => '', 'tujuan' => '', 'kampus' => '',
        'nomor_kampus' => '', 'tanggal_kampus' => '', 'nama' => '', 'nim' => '',
        'asal' => '', 'mulai' => '', 'selesai' => '', 'pembimbing' => '',
    ];
    $tgl = function ($v) {
        if (blank($v)) return '';
        try { return \Illuminate\Support\Carbon::parse($v)->translatedFormat('j F Y'); } catch (\Throwable) { return $v; }
    };
    $isi = fn ($kunci, $ph, $tanggal = false) => filled($d[$kunci]) ? ($tanggal ? $tgl($d[$kunci]) : $d[$kunci]) : $ph;
    $kosong = fn ($kunci) => blank($d[$kunci]) ? 'is-empty' : '';
@endphp

@include('surat.gaya')

<div class="bps-surat" @if($id) id="{{ $id }}" @endif>
    @include('surat.kop')

    <div class="s-tempat">Batu, <span data-surat="tanggal" data-ph="[tanggal surat]" class="{{ $kosong('tanggal') }}">{{ $isi('tanggal', '[tanggal surat]', true) }}</span></div>

    <table class="s-meta">
        <tr><td>Nomor</td><td>:</td><td><span data-surat="nomor" data-ph="[nomor surat]" class="{{ $kosong('nomor') }}">{{ $isi('nomor', '[nomor surat]') }}</span></td></tr>
        <tr><td>Sifat</td><td>:</td><td>Biasa</td></tr>
        <tr><td>Hal</td><td>:</td><td>Tanggapan Permohonan Magang</td></tr>
    </table>

    <div class="s-yth">
        <div>Yth.&nbsp; <span data-surat="tujuan" data-ph="[jabatan tujuan]" class="{{ $kosong('tujuan') }}">{{ $isi('tujuan', '[jabatan tujuan]') }}</span></div>
        <div class="s-yth-sub"><span data-surat="kampus" data-ph="[perguruan tinggi]" class="{{ $kosong('kampus') }}">{{ $isi('kampus', '[perguruan tinggi]') }}</span></div>
        <div class="s-yth-sub">di Tempat</div>
    </div>

    <p class="s-par">Menindaklanjuti surat Nomor <span data-surat="nomor_kampus" data-ph="[nomor surat kampus]" class="{{ $kosong('nomor_kampus') }}">{{ $isi('nomor_kampus', '[nomor surat kampus]') }}</span> tanggal <span data-surat="tanggal_kampus" data-ph="[tanggal surat kampus]" class="{{ $kosong('tanggal_kampus') }}">{{ $isi('tanggal_kampus', '[tanggal surat kampus]', true) }}</span>, perihal Permohonan Magang atas nama <span data-surat="nama" data-ph="[nama mahasiswa]" class="{{ $kosong('nama') }}">{{ $isi('nama', '[nama mahasiswa]') }}</span> (NIM: <span data-surat="nim" data-ph="[NIM]" class="{{ $kosong('nim') }}">{{ $isi('nim', '[NIM]') }}</span>)<span data-surat="asal">{{ $d['asal'] }}</span>, dengan ini kami menyatakan <b>bersedia menerima</b> mahasiswa tersebut untuk melaksanakan magang di BPS Kota Batu pada tanggal <span data-surat="mulai" data-ph="[tanggal mulai]" class="{{ $kosong('mulai') }}">{{ $isi('mulai', '[tanggal mulai]', true) }}</span> s.d. <span data-surat="selesai" data-ph="[tanggal selesai]" class="{{ $kosong('selesai') }}">{{ $isi('selesai', '[tanggal selesai]', true) }}</span>. Adapun pembimbing lapangan yang kami tugaskan adalah <span data-surat="pembimbing" data-ph="[pembimbing lapangan]" class="{{ $kosong('pembimbing') }}">{{ $isi('pembimbing', '[pembimbing lapangan]') }}</span>.</p>

    <p class="s-par">Demikian disampaikan. Atas perhatian dan kerja sama Bapak/Ibu, kami ucapkan terima kasih.</p>

    @include('surat.ttd')

    <div class="s-garis-bawah"></div>
</div>
