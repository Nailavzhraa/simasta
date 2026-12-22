{{-- Gaya bersama surat dinas BPS Kota Batu (LoA & Surat Selesai Magang), ukuran desain 794 x 1123 px. --}}
@once
<style>
    .bps-surat-frame { position:relative; width:100%; aspect-ratio:794/1123; overflow:hidden; border-radius:6px; box-shadow:0 10px 30px rgba(15,40,80,.16); background:#fff; }
    .bps-surat-frame > .bps-surat { position:absolute; top:0; left:0; transform-origin:top left; }

    .bps-surat { width:794px; height:1123px; position:relative; background:#fff; color:#111; font-family:Arial,Helvetica,sans-serif; font-size:15.5px; line-height:1.55; box-sizing:border-box; padding:46px 76px 0 104px; overflow:hidden; }
    .bps-surat *, .bps-surat *::before, .bps-surat *::after { box-sizing:border-box; }
    .bps-surat .s-kop { display:flex; align-items:center; gap:10px; padding-bottom:9px; border-bottom:2.5px solid #111; margin-left:-2px; }
    .bps-surat .s-kop img { width:116px; height:auto; display:block; }
    .bps-surat .s-kop-teks { color:#0b3f8a; font-style:italic; line-height:1.05; }
    .bps-surat .s-kop-1 { font-size:27px; font-weight:800; letter-spacing:-.2px; }
    .bps-surat .s-kop-2 { font-size:21px; font-weight:800; margin-top:1px; }
    .bps-surat .s-kop-3 { font-style:normal; color:#111; font-size:10.5px; line-height:1.35; margin-top:4px; }
    .bps-surat .s-tempat { text-align:right; margin-top:34px; }
    .bps-surat .s-meta { margin-top:20px; border-collapse:collapse; }
    .bps-surat .s-meta td { padding:4px 0; vertical-align:top; border:0 !important; background:none !important; font-size:15.5px; color:#111; }
    .bps-surat .s-meta td:first-child { width:96px; }
    .bps-surat .s-meta td:nth-child(2) { width:14px; }
    .bps-surat .s-yth { margin-top:30px; }
    .bps-surat .s-yth-sub { padding-left:42px; margin-top:6px; }
    .bps-surat .s-par { margin-top:24px; text-align:justify; text-indent:44px; line-height:1.95; }
    .bps-surat .s-par + .s-par { margin-top:10px; }
    .bps-surat b { font-weight:700; }
    .bps-surat .s-ttd { margin-top:18px; margin-left:auto; width:340px; }
    .bps-surat .s-ttd-ruang { position:relative; height:118px; }
    .bps-surat .s-ttd-ruang .s-img-ttd { position:absolute; left:46px; top:8px; height:96px; width:auto; z-index:2; }
    .bps-surat .s-ttd-ruang .s-img-stempel { position:absolute; left:-30px; top:-4px; width:120px; height:auto; opacity:.9; z-index:1; transform:rotate(-8deg); }
    .bps-surat .s-garis-bawah { position:absolute; left:42px; right:42px; bottom:26px; border-top:1px solid #111; }
    /* Surat Keterangan (Surat Selesai Magang) */
    .bps-surat .s-judul { margin-top:30px; text-align:center; }
    .bps-surat .s-judul h1 { margin:0; font-size:17px; font-weight:800; letter-spacing:.06em; text-decoration:underline; text-underline-offset:3px; }
    .bps-surat .s-judul div { margin-top:4px; }
    .bps-surat .s-teks { margin-top:22px; text-align:justify; line-height:1.85; }
    .bps-surat .s-data { margin:8px 0 0 44px; border-collapse:collapse; }
    .bps-surat .s-data td { padding:2px 0; vertical-align:top; border:0 !important; background:none !important; font-size:15.5px; color:#111; line-height:1.6; }
    .bps-surat .s-data td:first-child { width:150px; }
    .bps-surat .s-data td:nth-child(2) { width:16px; }
    .bps-surat .s-ttd .s-tempat-ttd { margin-bottom:2px; }
    .bps-surat .is-empty { color:#b45309; background:#fff7e6; border-radius:3px; }
</style>
@endonce
