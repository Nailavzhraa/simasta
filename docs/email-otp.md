# Email OTP SIMASTA melalui Gmail

Pengirim: `kaitourae@gmail.com`, nama `SIMASTA - BPS Kota Batu`.
Alamat ini sementara untuk pengujian. Saat beralih ke
`aplikasibpskotabatu@gmail.com`, ubah `MAIL_USERNAME` dan `MAIL_FROM_ADDRESS`
serta gunakan App Password dari akun pengirim yang baru. Sesuaikan juga
`SENDER` pada script aktivasi jika script tersebut digunakan ulang.
OTP tetap dibuat acak di server SIMASTA dan disimpan sebagai hash. Gmail hanya
mengirim email. Masa berlaku 5 menit, maksimal 5 percobaan, dan kirim ulang
memiliki jeda 60 detik. Konfigurasi pengirim juga digunakan email reset sandi.

## Konfigurasi Gmail

1. Masuk ke akun Gmail pengirim dan aktifkan Verifikasi 2 Langkah.
2. Buat App Password di https://myaccount.google.com/apppasswords dengan nama SIMASTA.
3. Masukkan App Password langsung di `.env`, tanpa spasi. Jangan gunakan kata
   sandi login Gmail, Client Secret Google OAuth, atau mengirim kredensial di chat.

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.gmail.com
MAIL_PORT=465
MAIL_USERNAME=kaitourae@gmail.com
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=kaitourae@gmail.com
MAIL_FROM_NAME="SIMASTA - BPS Kota Batu"
```

Isi `MAIL_PASSWORD` sebelum mencoba pengiriman. Pastikan `MAIL_URL` tidak
menggantikan pengaturan SMTP di atas. Gunakan koneksi TLS dengan sertifikat
terverifikasi; jangan menonaktifkan verifikasi sertifikat.

## Lokal dan produksi

Untuk aktivasi produksi otomatis, upload `deploy/configure-gmail.py` ke folder
`deploy` pada aplikasi server yang sudah ada, kemudian jalankan:

```bash
sudo python3 /var/www/simasta.bpskotabatu.com/deploy/configure-gmail.py --test-to EMAIL_PENERIMA_UJI
```

Ganti `EMAIL_PENERIMA_UJI` dengan kotak email milik Anda. Script meminta App
Password lewat input tersembunyi, memeriksa autentikasi Gmail, memperbarui hanya
konfigurasi email pada `.env`, dan membangun cache memakai PHP runtime serta user
layanan SIMASTA. Database tidak disentuh. Email uji dikirim melalui Laravel;
penerimaan di inbox/spam tetap harus diperiksa penerima. Script ini bisa dijalankan
sendiri tanpa menjalankan ulang installer aplikasi atau menerapkan perubahan source
controller lokal terlebih dahulu: alur OTP server sudah memakai Laravel Mail.

Perubahan `.env` lokal tidak mengubah server. Untuk produksi, edit `.env` di
`/var/www/simasta.bpskotabatu.com/.env` langsung pada server, lalu jalankan dari
direktori aplikasi dengan akun layanan yang biasa dipakai deployment:

```bash
php artisan config:cache
```

Untuk lokal:

```bash
php artisan config:clear
```

Jangan menjalankan ulang installer database atau merge identitas untuk mengatur
email. Installer awal `prepare-production.py` masih memakai mailer log sampai
kredensial diatur secara privat; panduan ini menggantikan status SMTP ditunda
untuk instalasi yang sudah dikonfigurasi Gmail.

## Percobaan

Daftarkan akun mahasiswa dengan email yang dapat Anda buka, atau login memakai
akun mahasiswa yang belum terverifikasi. Periksa pengirim email, masukkan OTP,
dan pastikan akun terverifikasi. Coba kirim ulang setelah jeda 60 detik dan
gunakan kode terbaru. Periksa folder spam bila email belum terlihat.

Jika autentikasi SMTP gagal, periksa App Password dan status Verifikasi 2
Langkah. Jika koneksi timeout, periksa akses keluar TCP 465 dari komputer/server.
`MAIL_MAILER=log` tidak mengirim email sungguhan. Hasil tes dengan mail fake/array
juga tidak membuktikan email sudah diterima di Gmail.

Referensi: https://support.google.com/accounts/answer/185833
