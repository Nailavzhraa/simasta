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
 * Password default 123456; bisa diganti dengan DUMMY_PASSWORD='...'.
 * Opsional: DUMMY_EMAIL, DUMMY_NAMA.
 */

use App\Models\Logbook;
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
// Password default akun contoh: 123456 (bisa diganti lewat DUMMY_PASSWORD).
$password = (string) (getenv('DUMMY_PASSWORD') ?: '123456');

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

    // Mulai bulan lalu agar ada riwayat beberapa minggu untuk contoh logbook.
    $mulai = today()->startOfMonth()->subMonth();

    // Pengajuan TERAKHIR menentukan akses (SIMASTA & Presensi), jadi perbarui yang terakhir.
    $pengajuan = Pengajuan::query()->where('user_id', $user->id)->latest('id')->first() ?? new Pengajuan(['user_id' => $user->id]);
    $pengajuan->fill([
        'user_id' => $user->id,
        'instansi' => 'Universitas Brawijaya',
        'bidang_diminati' => 'Pengolahan Data',
        'periode_mulai' => $mulai,
        'periode_selesai' => $mulai->copy()->addMonths(4)->subDay(),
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

    // Contoh logbook pada hari kerja terakhir sebelum hari ini. Satu hari bisa berisi
    // beberapa kegiatan; contoh yang sudah pernah dibuat tidak digandakan.
    $hariKerja = [];
    for ($t = today()->subDay(); count($hariKerja) < 6 && $t->gte($mulai); $t->subDay()) {
        if (!$t->isWeekend()) {
            $hariKerja[] = $t->copy();
        }
    }
    $hariKerja = array_reverse($hariKerja);
    $contoh = [];

    if (count($hariKerja) === 6) {
        $contoh = [
            [$hariKerja[0], null, 'Rapat koordinasi persiapan Sensus Ekonomi 2026 dan pembagian tugas tim pengolahan',
                'Notulen rapat dan daftar pembagian tugas tim', Logbook::DISETUJUI, null],
            [$hariKerja[1], $hariKerja[3], 'Melakukan perbaikan data Sensus Ekonomi 2026 wilayah Kecamatan Batu dan menyusun tabel rekapitulasi',
                'File Excel data terkoreksi dan tabel rekap per desa', Logbook::DISETUJUI, null],
            [$hariKerja[4], null, 'Monitoring press rilis BRS Inflasi Kota Batu bulan lalu',
                'Ringkasan rilis BRS untuk unggahan media sosial', Logbook::DITOLAK,
                'Tautan bukti belum menunjukkan hasil monitoring. Mohon lengkapi lalu isi ulang.'],
            // Masih belum selesai: muncul di pilihan "Lanjutkan kegiatan" pada formulir.
            [$hariKerja[5], null, 'Menyusun draf publikasi Kecamatan Dalam Angka 2026 bagian kependudukan',
                'Draf publikasi (Word) bab kependudukan', Logbook::DISETUJUI, null],
            // Beberapa kegiatan pada hari yang sama: bar bertumpuk di kalender.
            [$hariKerja[2], null, 'Mengikuti rapat evaluasi mingguan tim pengolahan',
                'Catatan hasil evaluasi dan target minggu depan', Logbook::DISETUJUI, null],
            [$hariKerja[2], null, 'Entri data Survei Harga Konsumen pasar Kota Batu',
                'Data harga 40 komoditas terinput di aplikasi', Logbook::DISETUJUI, null],
            // Kegiatan belum selesai yang dilanjutkan esok harinya (dipilih dari daftar).
            [$hariKerja[3], null, 'Entri data Survei Harga Konsumen pasar Kota Batu',
                'Lanjutan: 35 komoditas sisa terinput, entri selesai', Logbook::DISETUJUI, null],
            [$hariKerja[3], $hariKerja[4], 'Membuat infografis hasil Sensus Ekonomi 2026 untuk media sosial',
                'Dua desain infografis (PNG) siap unggah', Logbook::DISETUJUI, null],
            [$hariKerja[5], null, 'Pendampingan layanan konsultasi data di Pelayanan Statistik Terpadu (PST)',
                'Rekap 6 pengunjung PST dan data yang diminta', Logbook::DISETUJUI, null],
        ];
    }

    // Kegiatan yang masih berjalan: muncul di pilihan "Lanjutkan kegiatan" pada formulir.
    $belumSelesai = 'Menyusun draf publikasi Kecamatan Dalam Angka 2026 bagian kependudukan';

    $dibuat = 0;
    $sebelumnya = []; // kegiatan => logbook pertama dari rangkaian (kegiatan yang dilanjutkan)
    foreach ($contoh as $i => [$tgl, $selesai, $kegiatan, $capaian, $status, $catatan]) {
        // Contoh dikenali dari isinya (bukan tanggal): dijalankan di hari lain tidak menggandakan.
        $sama = Logbook::query()->where('user_id', $user->id)->where('pengajuan_id', $pengajuan->id)
            ->where('kegiatan', $kegiatan)->where('capaian', $capaian)->orderBy('id')->get();
        $ada = $sama->first();

        // Bersihkan duplikat dari versi script sebelumnya (simpan yang paling awal).
        if ($sama->count() > 1) {
            Logbook::query()->whereIn('id', $sama->slice(1)->pluck('id'))->delete();
        }

        if (!$ada) {
            $ada = Logbook::create([
                'user_id' => $user->id,
                'pengajuan_id' => $pengajuan->id,
                'tanggal' => $tgl->toDateString(),
                'tanggal_selesai' => $selesai?->toDateString(),
                'kegiatan' => $kegiatan,
                'capaian' => $capaian,
                'link_bukti' => 'https://drive.google.com/file/d/contoh-logbook-aiska-' . ($i + 1) . '/view',
                'berlanjut' => $kegiatan === $belumSelesai,
                'lanjutan_dari' => isset($sebelumnya[$kegiatan]) ? $sebelumnya[$kegiatan]->rangkaian_id : null,
                'status' => $status,
                'catatan_admin' => $catatan,
                'ditinjau_at' => $catatan ? now() : null,
            ]);
            $dibuat++;

            // Isian sebelumnya sudah dilanjutkan, jadi tidak lagi "belum selesai".
            if (isset($sebelumnya[$kegiatan])) {
                $sebelumnya[$kegiatan]->update(['berlanjut' => false]);
            }
        }

        // Contoh lama (dibuat sebelum fitur ini) tetap ditandai belum selesai.
        if ($kegiatan === $belumSelesai && !$ada->berlanjut
            && !Logbook::query()->where('lanjutan_dari', $ada->rangkaian_id)->exists()) {
            $ada->update(['berlanjut' => true]);
        }

        $sebelumnya[$kegiatan] = $ada;
    }

    return [$user->fresh(), $pengajuan, $timKerja, $pembimbing, $dibuat];
});

[$user, $pengajuan, $timKerja, $pembimbing, $dibuat] = $hasil;

echo "Akun uji siap:\n";
echo "  Email      : {$user->email}\n";
echo "  Password   : (sesuai yang diminta)\n";
echo "  Akun id    : {$user->id}\n";
echo "  Pengajuan  : #{$pengajuan->id} status={$pengajuan->status}, pelaksanaan={$pengajuan->status_pelaksanaan}\n";
echo '  Tim kerja  : ' . ($timKerja?->nama ?? '(belum ada data tim kerja)') . "\n";
echo '  Pembimbing : ' . ($pembimbing?->nama ?? '(belum ada data pembimbing)') . "\n";
echo "  Logbook    : {$dibuat} contoh baru ditambahkan\n";
