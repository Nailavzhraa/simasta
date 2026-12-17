<?php

/*
|--------------------------------------------------------------------------
| Penandatangan Sertifikat Magang
|--------------------------------------------------------------------------
| Instansi dan pejabat penandatangan dikunci di sini (tidak bisa diubah dari
| editor admin). Bila pejabat berganti, ubah lewat .env server lalu jalankan
| `php artisan optimize`.
|
| Gambar tanda tangan dan stempel TIDAK disimpan di repositori (repo publik).
| Letakkan sebagai PNG transparan di storage/app/private/penandatangan/
| (folder storage tidak disentuh oleh skrip update server).
*/

return [
    'instansi' => env('SERTIFIKAT_INSTANSI', 'Badan Pusat Statistik Kota Batu'),
    'jabatan' => env('SERTIFIKAT_JABATAN', 'Kepala Badan Pusat Statistik Kota Batu'),
    'pejabat' => env('SERTIFIKAT_PEJABAT', 'Herlina Prasetyowati Sambodo, SST., M.Si'),
    'nip' => env('SERTIFIKAT_NIP', '19810410 200212 2 003'),

    'gambar' => [
        'ttd' => storage_path('app/private/penandatangan/ttd.png'),
        'stempel' => storage_path('app/private/penandatangan/stempel.png'),
    ],
];
