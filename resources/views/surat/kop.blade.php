{{-- Kop surat BPS Kota Batu. Logo ditanam sebagai data URI agar selalu ikut tercetak di PDF buatan browser. --}}
@php
    $logoSurat = is_file(public_path('images/logo-bps.png'))
        ? 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('images/logo-bps.png')))
        : asset('images/logo-bps.png');
@endphp
<div class="s-kop">
    <img src="{{ $logoSurat }}" alt="Logo BPS">
    <div class="s-kop-teks">
        <div class="s-kop-1">BADAN PUSAT STATISTIK</div>
        <div class="s-kop-2">KOTA BATU</div>
        <div class="s-kop-3">Jalan Melati No.1 Songgokerto Batu 65312,<br>Telp. (0341) 512575 E-mail: bps3579@bps.go.id | Website: batukota.bps.go.id</div>
    </div>
</div>
