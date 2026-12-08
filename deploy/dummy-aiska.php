<?php

/**
 * Akun uji "Aiska": mahasiswa dengan profil & dokumen lengkap, pengajuan DITERIMA,
 * magang berlangsung. Karena akun SIMASTA dan Presensi memakai identitas yang sama
 * (trigger simasta.sync_presensi_identity), akun ini otomatis bisa login di
 * Presensi dengan email & password yang sama.
 *
 * Aman dijalankan berulang (memperbarui data yang sudah ada, tidak menggandakan).
 *
 * Pemakaian (di server, dari folder aplikasi):
 *   php deploy/dummy-aiska.php
 * Wajib: DUMMY_PASSWORD (tidak disimpan di repositori karena repo publik).
 * Opsional: DUMMY_EMAIL, DUMMY_NAMA.
 */

use App\Models\Pembimbing;
use App\Models\Pengajuan;
use App\Models\TimKerja;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$email = strtolower(trim(getenv('DUMMY_EMAIL') ?: 'aiskan@gmail.com'));
$password = (string) getenv('DUMMY_PASSWORD');

if ($password === '') {
    fwrite(STDERR, "Isi DUMMY_PASSWORD, contoh: DUMMY_PASSWORD='rahasia' php deploy/dummy-aiska.php
");
    exit(1);
}
$nama = getenv('DUMMY_NAMA') ?: 'Aiska Nur Azizah';

$hasil = DB::transaction(function () use ($email, $password, $nama) {
    $user = User::query()->whereRaw('lower(email) = ?', [$email])->first() ?? new User();

    if ($user->exists && $user->role !== 'mahasiswa') {
        throw new RuntimeException("Email {$email} sudah dipakai akun {$user->role}; tidak diubah.");
    }

    $user->forceFill([
        'name' => $nama,
        'email' => $email,
        'password' => Hash::make($password),
        'role' => 'mahasiswa',
        'is_active' => true,
        'email_verified_at' => $user->email_verified_at ?? now(),
    ])->save();

    // Foto profil (wajib untuk profil lengkap): avatar SVG sederhana tanpa skrip.
    $foto = 'foto-profil/dummy-aiska.svg';
    Storage::disk('public')->put($foto, <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120"><rect width="120" height="120" rx="60" fill="#dbeafe"/><circle cx="60" cy="46" r="22" fill="#2563eb"/><path d="M20 104c6-22 22-32 40-32s34 10 40 32" fill="#2563eb"/></svg>
SVG);

    $nim = 'DUMMY-' . str_pad((string) $user->id, 4, '0', STR_PAD_LEFT);

    $user->mahasiswa()->updateOrCreate(['user_id' => $user->id], [
        'nama' => $nama,
        'email' => $email,
        'nim' => $user->mahasiswa?->nim ?: $nim,
        'no_telepon' => '081234567890',
        'no_wa' => '081234567890',
        'perguruan_tinggi' => 'Universitas Brawijaya',
        'program_studi' => 'Statistika',
        'semester' => 6,
        'tahun_angkatan' => (int) now()->format('Y') - 3,
        'jenis_kelamin' => 'Perempuan',
        'alamat_kampus' => 'Jl. Veteran, Malang',
        'dosen_pembimbing' => 'Dr. Dosen Pembimbing',
        'foto' => $foto,
    ]);

    $timKerja = TimKerja::query()->orderBy('id')->first();
    $pembimbing = $timKerja
        ? (Pembimbing::query()->where('tim_kerja_id', $timKerja->id)->orderBy('id')->first() ?? Pembimbing::query()->orderBy('id')->first())
        : Pembimbing::query()->orderBy('id')->first();

    $mulai = today()->startOfMonth();

    // Pengajuan TERAKHIR menentukan akses (SIMASTA & Presensi), jadi perbarui yang terakhir.
    $pengajuan = Pengajuan::query()->where('user_id', $user->id)->latest('id')->first() ?? new Pengajuan(['user_id' => $user->id]);
    $pengajuan->fill([
        'user_id' => $user->id,
        'instansi' => 'Universitas Brawijaya',
        'bidang_diminati' => 'Pengolahan Data',
        'periode_mulai' => $mulai,
        'periode_selesai' => $mulai->copy()->addMonths(3)->subDay(),
        'durasi_bulan' => 3,
        'jenis_pendaftaran' => 'reguler',
        'link_cv' => 'https://drive.google.com/file/d/dummy-cv-aiska/view',
        'link_surat' => 'https://drive.google.com/file/d/dummy-surat-aiska/view',
        'link_proposal' => 'https://drive.google.com/file/d/dummy-proposal-aiska/view',
        'tujuan_magang' => 'Belajar pengolahan dan publikasi data statistik di BPS Kota Batu.',
        'keterangan_tambahan' => 'Akun uji (dummy).',
        'tim_kerja_id' => $timKerja?->id,
        'divisi_id' => $timKerja?->divisi_id,
        'pembimbing_id' => $pembimbing?->id,
        'status' => 'diterima',
        'catatan_admin' => 'Akun uji: dokumen lengkap dan diterima.',
        'status_pelaksanaan' => 'berlangsung',
        'tanggal_mulai_aktual' => $mulai,
    ])->save();

    return [$user->fresh(), $pengajuan, $timKerja, $pembimbing];
});

[$user, $pengajuan, $timKerja, $pembimbing] = $hasil;

echo "Akun uji siap:\n";
echo "  Email      : {$user->email}\n";
echo "  Password   : (sesuai yang diminta)\n";
echo "  Akun id    : {$user->id}\n";
echo "  Pengajuan  : #{$pengajuan->id} status={$pengajuan->status}, pelaksanaan={$pengajuan->status_pelaksanaan}\n";
echo '  Tim kerja  : ' . ($timKerja?->nama ?? '(belum ada data tim kerja)') . "\n";
echo '  Pembimbing : ' . ($pembimbing?->nama ?? '(belum ada data pembimbing)') . "\n";
