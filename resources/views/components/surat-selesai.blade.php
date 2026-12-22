@props(['data' => [], 'id' => null])

{{--
    Surat Keterangan Selesai Magang BPS Kota Batu. Kop, nomor, dan tanda tangan
    sama dengan LoA (resources/views/surat/*). Ukuran desain 794 x 1123 px
    (A4 tegak); tampilan diperkecil oleh pembungkus .bps-surat-frame.
    Setiap isian memakai data-surat="..." agar editor admin dapat memperbarui
    pratinjau secara langsung, dan PDF dibuat dari elemen yang sama.
--}}

@php
    $d = $data + [
        'nomor' => '', 'tanggal' => '', 'nama' => '', 'nim' => '', 'prodi' => '',
        'kampus' => '', 'mulai' => '', 'selesai' => '', 'penempatan' => '',
    ];
    $tgl = function ($v) {
        if (blank($v)) return '';
        try { return \Illuminate\Support\Carbon::parse($v)->translatedFormat('j F Y'); } catch (\Throwable) { return $v; }
    };
    $isi = fn ($kunci, $ph, $tanggal = false) => filled($d[$kunci]) ? ($tanggal ? $tgl($d[$kunci]) : $d[$kunci]) : $ph;
    $kosong = fn ($kunci) => blank($d[$kunci]) ? 'is-empty' : '';
    $span = fn ($kunci, $ph, $tanggal = false) => '<span data-surat="' . $kunci . '" data-ph="' . e($ph) . '" class="' . $kosong($kunci) . '">' . e($isi($kunci, $ph, $tanggal)) . '</span>';
@endphp

@include('surat.gaya')

<div class="bps-surat" @if($id) id="{{ $id }}" @endif>
    @include('surat.kop')

    <div class="s-judul">
        <h1>SURAT KETERANGAN</h1>
        <div>Nomor: {!! $span('nomor', '[nomor surat]') !!}</div>
    </div>

    <div class="s-teks">Yang bertanda tangan di bawah ini:</div>
    <table class="s-data">
        <tr><td>Nama</td><td>:</td><td>{{ \App\Support\SuratDinas::namaPejabat() }}</td></tr>
        <tr><td>NIP</td><td>:</td><td>{{ config('sertifikat.nip') }}</td></tr>
        <tr><td>Jabatan</td><td>:</td><td>{{ config('sertifikat.jabatan') }}</td></tr>
    </table>

    <div class="s-teks" style="margin-top:14px">dengan ini menerangkan bahwa:</div>
    <table class="s-data">
        <tr><td>Nama</td><td>:</td><td>{!! $span('nama', '[nama mahasiswa]') !!}</td></tr>
        <tr><td>NIM</td><td>:</td><td>{!! $span('nim', '[NIM]') !!}</td></tr>
        <tr><td>Program Studi</td><td>:</td><td>{!! $span('prodi', '[program studi]') !!}</td></tr>
        <tr><td>Perguruan Tinggi</td><td>:</td><td>{!! $span('kampus', '[perguruan tinggi]') !!}</td></tr>
    </table>

    <p class="s-par" style="margin-top:14px;text-indent:0">telah melaksanakan magang di Badan Pusat Statistik Kota Batu pada tanggal {!! $span('mulai', '[tanggal mulai]', true) !!} s.d. {!! $span('selesai', '[tanggal selesai]', true) !!}<span data-surat="penempatan">{{ $d['penempatan'] }}</span>. Selama melaksanakan magang, yang bersangkutan telah menyelesaikan tugas-tugas yang diberikan dengan <b>baik dan penuh tanggung jawab</b>.</p>

    <p class="s-par">Demikian surat keterangan ini dibuat untuk dapat dipergunakan sebagaimana mestinya.</p>

    @include('surat.ttd', ['tempat' => '<div class="s-tempat-ttd">Batu, ' . $span('tanggal', '[tanggal surat]', true) . '</div>'])

    <div class="s-garis-bawah"></div>
</div>
