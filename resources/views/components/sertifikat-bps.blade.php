@props(['data' => [], 'id' => null])

{{--
    Sertifikat Penyelesaian Magang BPS Kota Batu.
    Ukuran desain tetap 1123 x 794 px (A4 lanskap pada 96 dpi); tampilan
    diperkecil dengan CSS transform oleh pembungkus .bps-cert-frame.
    Setiap isian memakai data-cert="..." agar editor admin dapat memperbarui
    pratinjau secara langsung, dan PDF dibuat dari elemen yang sama.
--}}

@php
    $d = $data + [
        'instansi' => 'Badan Pusat Statistik Kota Batu',
        'nomor' => '', 'nama' => '', 'nim' => '', 'kampus' => '',
        'mulai' => '', 'selesai' => '', 'kota' => 'Batu', 'terbit' => '',
        'jabatan' => '', 'pejabat' => '', 'nip' => '',
    ];
    $kosong = fn ($v, $ph) => filled($v) ? $v : $ph;
    // Tanda tangan & stempel hanya untuk sertifikat yang ditandatangani pejabat yang dikunci.
    $pakaiTtd = \App\Support\Penandatangan::milikPejabat($d['pejabat']);
    $ttd = $pakaiTtd ? \App\Support\Penandatangan::gambar('ttd') : null;
    $stempel = $pakaiTtd ? \App\Support\Penandatangan::gambar('stempel') : null;
@endphp

@once
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Inter:ital,wght@0,400;0,600;0,700;0,800;1,400&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
<style>
    .bps-cert-frame { position:relative; width:100%; aspect-ratio:1123/794; overflow:hidden; border-radius:10px; box-shadow:0 10px 30px rgba(15,40,80,.14); background:#faf6ea; }
    .bps-cert-frame > .bps-cert { position:absolute; top:0; left:0; transform-origin:top left; }

    .bps-cert { width:1123px; height:794px; position:relative; background:#faf6ea; color:#1a4a7a; font-family:'Inter',Arial,sans-serif; overflow:hidden; box-sizing:border-box; }
    .bps-cert *, .bps-cert *::before, .bps-cert *::after { box-sizing:border-box; }
    .bps-cert .c-line-navy { position:absolute; inset:24px; border:3px solid #1a4a7a; }
    .bps-cert .c-line-orange { position:absolute; inset:36px; border:1px solid #f39a2b; }
    .bps-cert .c-sq { position:absolute; width:22px; height:22px; }
    .bps-cert .sq-blue { background:#2196d3; } .bps-cert .sq-green { background:#6ab43e; }
    .bps-cert .sq-orange { background:#f7941d; } .bps-cert .sq-navy { background:#174a7c; }

    .bps-cert .c-body { position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; text-align:center; padding-top:76px; }
    .bps-cert .c-logo { width:88px; height:auto; display:block; }
    .bps-cert .c-instansi { margin-top:20px; font-size:18px; font-weight:800; letter-spacing:.36em; text-transform:uppercase; color:#1a4a7a; padding-left:.36em; }
    .bps-cert .c-title-row { display:flex; align-items:center; gap:22px; margin-top:12px; }
    .bps-cert .c-title-row i { display:block; width:150px; height:2px; background:#f39a2b; }
    .bps-cert .c-title { font-family:'Playfair Display',Georgia,serif; font-size:60px; font-weight:700; letter-spacing:.13em; line-height:1; color:#1a4a7a; padding-left:.13em; }
    .bps-cert .c-banner { margin-top:20px; background:#174a7c; color:#fff; width:400px; padding:8px 0 7px; font-size:15px; font-weight:800; letter-spacing:.42em; padding-left:.42em; }
    .bps-cert .c-nomor { margin-top:9px; font-size:13px; color:#4b5563; }
    .bps-cert .c-intro { margin-top:16px; font-size:16px; font-style:italic; color:#4b5563; }
    .bps-cert .c-nama { font-family:'Great Vibes',cursive; font-size:62px; line-height:1.15; color:#1a4a7a; margin-top:2px; white-space:nowrap; max-width:900px; }
    .bps-cert .c-rule { width:520px; height:2px; background:#94a3b8; margin-top:4px; }
    .bps-cert .c-akademik { margin-top:8px; font-size:14px; color:#4b5563; }
    .bps-cert .c-teks { margin-top:13px; font-size:16.5px; line-height:1.65; color:#4b5563; }
    .bps-cert .c-periode { font-size:14px; font-weight:700; color:#1a4a7a; }
    .bps-cert .c-ttd { margin-top:18px; font-size:13px; color:#4b5563; line-height:1.4; }
    .bps-cert .c-jabatan { font-size:13px; font-weight:700; color:#1a4a7a; }
    .bps-cert .c-ttd-space { height:76px; width:360px; position:relative; }
    .bps-cert .c-ttd-img { position:absolute; left:50%; top:-6px; height:86px; width:auto; transform:translateX(-50%); z-index:2; }
    .bps-cert .c-stempel { position:absolute; left:62px; top:-24px; width:110px; height:auto; opacity:.9; z-index:1; transform:rotate(-8deg); }
    .bps-cert .c-pejabat { font-size:15px; font-weight:800; color:#1a4a7a; }
    .bps-cert .c-nip { font-size:13px; color:#4b5563; margin-top:1px; }
    .bps-cert .is-empty { color:#a3b1c2 !important; }
</style>
@endonce

<div class="bps-cert" @if($id) id="{{ $id }}" @endif>
    <div class="c-line-navy"></div>
    <div class="c-line-orange"></div>

    {{-- Hiasan sudut empat warna BPS --}}
    @foreach([
        [14, 14, 'blue'], [39, 14, 'green'], [14, 39, 'orange'], [39, 39, 'navy'],
    ] as [$x, $y, $w])
        <span class="c-sq sq-{{ $w }}" style="left:{{ $x }}px;top:{{ $y }}px"></span>
    @endforeach
    @foreach([
        [14, 14, 'blue'], [39, 14, 'green'], [14, 39, 'orange'], [39, 39, 'navy'],
    ] as [$x, $y, $w])
        <span class="c-sq sq-{{ $w }}" style="right:{{ $x }}px;top:{{ $y }}px"></span>
    @endforeach
    @foreach([
        [14, 14, 'blue'], [39, 14, 'green'], [14, 39, 'orange'], [39, 39, 'navy'],
    ] as [$x, $y, $w])
        <span class="c-sq sq-{{ $w }}" style="left:{{ $x }}px;bottom:{{ $y }}px"></span>
    @endforeach
    @foreach([
        [14, 14, 'blue'], [39, 14, 'green'], [14, 39, 'orange'], [39, 39, 'navy'],
    ] as [$x, $y, $w])
        <span class="c-sq sq-{{ $w }}" style="right:{{ $x }}px;bottom:{{ $y }}px"></span>
    @endforeach

    <div class="c-body">
        <img class="c-logo" src="{{ asset('images/logo-bps.png') }}" alt="Logo BPS">
        <div class="c-instansi" data-cert="instansi">{{ $d['instansi'] }}</div>

        <div class="c-title-row"><i></i><div class="c-title">SERTIFIKAT</div><i></i></div>
        <div class="c-banner">PENYELESAIAN MAGANG</div>
        <div class="c-nomor">Nomor: <span data-cert="nomor" data-ph="[Nomor Sertifikat]" class="{{ blank($d['nomor']) ? 'is-empty' : '' }}">{{ $kosong($d['nomor'], '[Nomor Sertifikat]') }}</span></div>

        <div class="c-intro">Dengan bangga diberikan kepada</div>
        <div class="c-nama {{ blank($d['nama']) ? 'is-empty' : '' }}" data-cert="nama" data-ph="Nama Mahasiswa">{{ $kosong($d['nama'], 'Nama Mahasiswa') }}</div>
        <div class="c-rule"></div>
        <div class="c-akademik">
            <span data-cert="nim" data-ph="[NIM]" class="{{ blank($d['nim']) ? 'is-empty' : '' }}">{{ $kosong($d['nim'], '[NIM]') }}</span>
            &middot;
            <span data-cert="kampus" data-ph="[Perguruan Tinggi / Jurusan]" class="{{ blank($d['kampus']) ? 'is-empty' : '' }}">{{ $kosong($d['kampus'], '[Perguruan Tinggi / Jurusan]') }}</span>
        </div>

        <div class="c-teks">
            Atas partisipasi dan penyelesaian kegiatan magang<br>
            di <span data-cert="instansi-teks">{{ $d['instansi'] }}</span>
        </div>
        <div class="c-periode">
            Periode <span data-cert="mulai" data-ph="[Tanggal Mulai]" class="{{ blank($d['mulai']) ? 'is-empty' : '' }}">{{ $kosong($d['mulai'], '[Tanggal Mulai]') }}</span>
            sampai dengan <span data-cert="selesai" data-ph="[Tanggal Selesai]" class="{{ blank($d['selesai']) ? 'is-empty' : '' }}">{{ $kosong($d['selesai'], '[Tanggal Selesai]') }}</span>
        </div>

        <div class="c-ttd">
            <span data-cert="kota">{{ $d['kota'] }}</span>, <span data-cert="terbit" data-ph="[Tanggal Terbit]" class="{{ blank($d['terbit']) ? 'is-empty' : '' }}">{{ $kosong($d['terbit'], '[Tanggal Terbit]') }}</span>
            <div class="c-jabatan {{ blank($d['jabatan']) ? 'is-empty' : '' }}" data-cert="jabatan" data-ph="[Jabatan Pejabat]">{{ $kosong($d['jabatan'], '[Jabatan Pejabat]') }}</div>
        </div>
        <div class="c-ttd-space">
            @if($stempel)<img class="c-stempel" src="{{ $stempel }}" alt="">@endif
            @if($ttd)<img class="c-ttd-img" src="{{ $ttd }}" alt="">@endif
        </div>
        <div class="c-pejabat {{ blank($d['pejabat']) ? 'is-empty' : '' }}" data-cert="pejabat" data-ph="[Nama Pejabat]">{{ $kosong($d['pejabat'], '[Nama Pejabat]') }}</div>
        <div class="c-nip">NIP. <span data-cert="nip" data-ph="[NIP Pejabat]" class="{{ blank($d['nip']) ? 'is-empty' : '' }}">{{ $kosong($d['nip'], '[NIP Pejabat]') }}</span></div>
    </div>
</div>
