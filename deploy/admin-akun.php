<?php

/**
 * Buat atau atur ulang akun Admin. Akun Admin SIMASTA otomatis menjadi Admin di
 * aplikasi Presensi (trigger simasta.sync_presensi_identity + view
 * simasta.presensi_accounts), jadi email & password-nya sama di kedua aplikasi.
 *
 * Aman dijalankan berulang. Admin lain yang sudah ada tidak diubah.
 *
 * Pemakaian (di server, dari folder aplikasi):
 *   ADMIN_PASSWORD='...' php deploy/admin-akun.php
 * Wajib: ADMIN_PASSWORD (tidak disimpan di repositori karena repo publik).
 * Opsional: ADMIN_EMAIL (default admin@bpskotabatu.com), ADMIN_NAMA.
 */

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$email = strtolower(trim(getenv('ADMIN_EMAIL') ?: 'admin@bpskotabatu.com'));
$password = (string) getenv('ADMIN_PASSWORD');
$nama = getenv('ADMIN_NAMA') ?: 'Admin BPS Kota Batu';

if ($password === '') {
    fwrite(STDERR, "Isi ADMIN_PASSWORD, contoh: ADMIN_PASSWORD='rahasia' php deploy/admin-akun.php\n");
    exit(1);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "ADMIN_EMAIL tidak valid: {$email}\n");
    exit(1);
}

$user = DB::transaction(function () use ($email, $password, $nama) {
    $user = User::query()->whereRaw('lower(email) = ?', [$email])->lockForUpdate()->first() ?? new User();

    if ($user->exists && $user->role !== 'admin') {
        throw new RuntimeException("Email {$email} sudah dipakai akun {$user->role}; tidak diubah menjadi Admin.");
    }

    $user->forceFill([
        'name' => $user->name ?: $nama,
        'email' => $email,
        'password' => Hash::make($password),
        'role' => 'admin',
        'is_active' => true,
        'email_verified_at' => $user->email_verified_at ?? now(),
    ])->save();

    return $user;
});

echo "Akun Admin siap:\n";
echo "  Email    : {$user->email}\n";
echo "  Password : (sesuai ADMIN_PASSWORD; sama untuk SIMASTA dan Presensi)\n";
echo "  Akun id  : {$user->id}\n";
echo "  Admin terdaftar: " . User::query()->where('role', 'admin')->orderBy('id')->pluck('email')->implode(', ') . "\n";
