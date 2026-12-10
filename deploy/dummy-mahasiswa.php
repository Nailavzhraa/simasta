<?php

/**
 * Data contoh mahasiswa untuk SETIAP status, masing-masing lengkap dengan foto profil:
 *
 *   Dimas      belum mengajukan (profil lengkap, belum ada pengajuan)
 *   Salsabila  pengajuan diproses (menunggu verifikasi)
 *   Rizky      pengajuan diverifikasi
 *   Nadia      pengajuan ditolak (dengan catatan Admin)
 *   Fajar      diterima, magang belum mulai (LOA masih draft)
 *   Intan      diterima, magang berlangsung (beberapa logbook)
 *   Bayu       magang selesai, laporan ditinjau, menunggu penilaian
 *   Citra      magang selesai lengkap: laporan disetujui, nilai, sertifikat & surat terbit
 *
 * (Aiska — diterima & berlangsung dengan contoh kalender — dibuat oleh dummy-aiska.php.)
 *
 * Mahasiswa yang diterima otomatis bisa login di Presensi dengan email & password yang
 * sama (identitas bersama). Aman dijalankan berulang: data diperbarui, tidak digandakan.
 *
 * Pemakaian (di server, dari folder aplikasi):
 *   php deploy/dummy-mahasiswa.php
 * Password default 123456; bisa diganti dengan DUMMY_PASSWORD='...'.
 */

use App\Models\LaporanMagang;
use App\Models\Logbook;
use App\Models\Pembimbing;
use App\Models\Pengajuan;
use App\Models\PenilaianBerkas;
use App\Models\Sertifikat;
use App\Models\SuratKeterangan;
use App\Models\TimKerja;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

// Password default akun contoh: 123456 (bisa diganti lewat DUMMY_PASSWORD).
$password = (string) (getenv('DUMMY_PASSWORD') ?: '123456');


$domain = 'mahasiswa.test'; // domain contoh, bukan alamat email sungguhan
$hariIni = today();
$bulanIni = $hariIni->copy()->startOfMonth();

$tim = TimKerja::query()->orderBy('id')->get()->values();
$pembimbing = Pembimbing::query()->orderBy('id')->get()->values();
$admin = User::query()->where('role', 'admin')->orderBy('id')->first();

$penempatan = function (int $urutan) use ($tim, $pembimbing): array {
    $t = $tim->isNotEmpty() ? $tim[$urutan % $tim->count()] : null;
    $p = ($t ? $pembimbing->firstWhere('tim_kerja_id', $t->id) : null)
        ?? ($pembimbing->isNotEmpty() ? $pembimbing[$urutan % $pembimbing->count()] : null);

    return [
        'tim_kerja_id' => $t?->id,
        'divisi_id' => $t?->divisi_id,
        'pembimbing_id' => $p?->id,
        'pembimbing_nama' => $p?->nama,
    ];
};

/** Avatar SVG sederhana (inisial di lingkaran berwarna), tanpa skrip. */
$avatar = function (string $slug, string $nama, string $warna): string {
    $inisial = collect(preg_split('/\s+/', trim($nama)))->take(2)
        ->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
    $path = "foto-profil/dummy-{$slug}.svg";
    Storage::disk('public')->put($path, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120">'
        . '<rect width="120" height="120" rx="60" fill="' . $warna . '"/>'
        . '<text x="60" y="60" dy=".35em" text-anchor="middle" font-family="Arial, sans-serif" font-size="44" font-weight="700" fill="#fff">'
        . htmlspecialchars($inisial, ENT_XML1) . '</text></svg>');

    return $path;
};

$daftar = [
    ['slug' => 'dimas', 'nama' => 'Dimas Pratama', 'jk' => 'Laki-laki', 'kampus' => 'Universitas Negeri Malang', 'prodi' => 'Matematika', 'warna' => '#64748b',
        'status' => null],
    ['slug' => 'salsabila', 'nama' => 'Salsabila Putri', 'jk' => 'Perempuan', 'kampus' => 'Universitas Muhammadiyah Malang', 'prodi' => 'Informatika', 'warna' => '#f59e0b',
        'status' => 'diproses', 'mulai' => $bulanIni->copy()->addMonths(1), 'catatan' => null],
    ['slug' => 'rizky', 'nama' => 'Rizky Ramadhan', 'jk' => 'Laki-laki', 'kampus' => 'Politeknik Negeri Malang', 'prodi' => 'Sistem Informasi Bisnis', 'warna' => '#0ea5e9',
        'status' => 'diverifikasi', 'mulai' => $bulanIni->copy()->addMonths(1), 'catatan' => 'Berkas lengkap dan sesuai. Menunggu penempatan tim kerja.'],
    ['slug' => 'nadia', 'nama' => 'Nadia Kusuma', 'jk' => 'Perempuan', 'kampus' => 'Universitas Islam Malang', 'prodi' => 'Akuntansi', 'warna' => '#ef4444',
        'status' => 'ditolak', 'mulai' => $bulanIni->copy()->addMonths(1), 'catatan' => 'Kuota magang pada periode yang diminta sudah penuh. Silakan ajukan kembali untuk periode berikutnya.'],
    ['slug' => 'fajar', 'nama' => 'Fajar Nugroho', 'jk' => 'Laki-laki', 'kampus' => 'Universitas Brawijaya', 'prodi' => 'Ilmu Komputer', 'warna' => '#8b5cf6',
        'status' => 'diterima', 'pelaksanaan' => 'belum_mulai', 'mulai' => $hariIni->copy()->next(Carbon::MONDAY)->addWeek(), 'catatan' => 'Diterima. Magang dimulai sesuai jadwal.'],
    ['slug' => 'intan', 'nama' => 'Intan Permatasari', 'jk' => 'Perempuan', 'kampus' => 'Universitas Negeri Malang', 'prodi' => 'Statistika', 'warna' => '#10b981',
        'status' => 'diterima', 'pelaksanaan' => 'berlangsung', 'mulai' => $bulanIni->copy()->subMonth(), 'catatan' => 'Diterima.'],
    ['slug' => 'bayu', 'nama' => 'Bayu Saputra', 'jk' => 'Laki-laki', 'kampus' => 'Universitas Merdeka Malang', 'prodi' => 'Ekonomi Pembangunan', 'warna' => '#2563eb',
        'status' => 'diterima', 'pelaksanaan' => 'selesai', 'mulai' => $bulanIni->copy()->subMonths(4), 'catatan' => 'Diterima.'],
    ['slug' => 'citra', 'nama' => 'Citra Lestari', 'jk' => 'Perempuan', 'kampus' => 'Universitas Brawijaya', 'prodi' => 'Statistika', 'warna' => '#db2777',
        'status' => 'diterima', 'pelaksanaan' => 'selesai', 'mulai' => $bulanIni->copy()->subMonths(5), 'catatan' => 'Diterima.'],
];

$ringkasan = [];

foreach ($daftar as $urutan => $d) {
    $ringkasan[] = DB::transaction(function () use ($d, $urutan, $domain, $password, $hariIni, $avatar, $penempatan, $admin) {
        $email = "{$d['slug']}.dummy@{$domain}";
        $user = User::query()->whereRaw('lower(email) = ?', [$email])->first() ?? new User();

        if ($user->exists && $user->role !== 'mahasiswa') {
            throw new RuntimeException("Email {$email} sudah dipakai akun {$user->role}; dilewati.");
        }

        $user->forceFill([
            'name' => $d['nama'],
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'mahasiswa',
            'is_active' => true,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $nimLama = $user->mahasiswa()->value('nim');
        $mhs = $user->mahasiswa()->updateOrCreate(['user_id' => $user->id], [
            'nama' => $d['nama'],
            'email' => $email,
            'nim' => $nimLama ?: 'DUMMY-' . str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
            'no_telepon' => '0812' . str_pad((string) (3400000 + $user->id), 8, '0', STR_PAD_LEFT),
            'no_wa' => '0812' . str_pad((string) (3400000 + $user->id), 8, '0', STR_PAD_LEFT),
            'perguruan_tinggi' => $d['kampus'],
            'program_studi' => $d['prodi'],
            'semester' => 6,
            'tahun_angkatan' => (int) now()->format('Y') - 3,
            'jenis_kelamin' => $d['jk'],
            'alamat_kampus' => 'Kota Malang, Jawa Timur',
            'dosen_pembimbing' => 'Dr. Dosen Pembimbing',
            'foto' => $avatar($d['slug'], $d['nama'], $d['warna']),
        ]);

        $label = $d['status'] ? $d['status'] . (isset($d['pelaksanaan']) ? ' / ' . $d['pelaksanaan'] : '') : 'belum mengajukan';

        if (!$d['status']) {
            return [$email, $label];
        }

        /** @var Carbon $mulai */
        $mulai = $d['mulai'];
        $selesai = $mulai->copy()->addMonths(3)->subDay();
        $tempat = $d['status'] === 'diterima' ? $penempatan($urutan) : ['tim_kerja_id' => null, 'divisi_id' => null, 'pembimbing_id' => null, 'pembimbing_nama' => null];

        $pengajuan = Pengajuan::query()->where('user_id', $user->id)->latest('id')->first()
            ?? new Pengajuan(['user_id' => $user->id]);
        $pengajuan->fill([
            'user_id' => $user->id,
            'instansi' => $d['kampus'],
            'bidang_diminati' => 'Pengolahan Data',
            'periode_mulai' => $mulai,
            'periode_selesai' => $selesai,
            'durasi_bulan' => 3,
            'jenis_pendaftaran' => 'reguler',
            'link_cv' => "https://drive.google.com/file/d/dummy-cv-{$d['slug']}/view",
            'link_surat' => "https://drive.google.com/file/d/dummy-surat-{$d['slug']}/view",
            'link_proposal' => "https://drive.google.com/file/d/dummy-proposal-{$d['slug']}/view",
            'tujuan_magang' => 'Belajar pengolahan, analisis, dan publikasi data statistik di BPS Kota Batu.',
            'keterangan_tambahan' => 'Data contoh (dummy).',
            'tim_kerja_id' => $tempat['tim_kerja_id'],
            'divisi_id' => $tempat['divisi_id'],
            'pembimbing_id' => $tempat['pembimbing_id'],
            'status' => $d['status'],
            'catatan_admin' => $d['catatan'],
            'status_pelaksanaan' => $d['pelaksanaan'] ?? 'belum_mulai',
            'tanggal_mulai_aktual' => in_array($d['pelaksanaan'] ?? null, ['berlangsung', 'selesai'], true) ? $mulai : null,
            'tanggal_selesai_aktual' => ($d['pelaksanaan'] ?? null) === 'selesai' ? $selesai : null,
        ])->save();

        $kunci = ['pengajuan_id' => $pengajuan->id, 'user_id' => $user->id];
        $surat = fn (string $jenis, string $status, ?string $nomor) => SuratKeterangan::query()->updateOrCreate(
            ['pengajuan_id' => $pengajuan->id, 'jenis_surat' => $jenis],
            [
                'user_id' => $user->id,
                'nomor_surat' => $nomor,
                'tanggal_surat' => $status === 'terbit' ? $hariIni : null,
                'nama_mahasiswa' => $d['nama'],
                'nim' => $mhs->nim,
                'nama_kampus' => $d['kampus'],
                'program_studi' => $d['prodi'],
                'tanggal_mulai' => $mulai,
                'tanggal_selesai' => $selesai,
                'nama_pembimbing' => $tempat['pembimbing_nama'],
                'file_url' => $status === 'terbit' ? "https://drive.google.com/file/d/dummy-{$jenis}-{$d['slug']}/view" : null,
                'status' => $status,
                'diterbitkan_at' => $status === 'terbit' ? now() : null,
            ]
        );

        // Diterima belum mulai: LOA masih disiapkan Admin.
        if (($d['pelaksanaan'] ?? null) === 'belum_mulai') {
            $surat('loa', 'draft', null);
        }

        // Sedang magang: beberapa logbook pada hari kerja terakhir.
        if (($d['pelaksanaan'] ?? null) === 'berlangsung') {
            $surat('loa', 'terbit', 'B-' . (100 + $user->id) . '/35790/HM.340/' . $hariIni->format('Y'));
            $kegiatan = [
                ['Mengolah data hasil Survei Angkatan Kerja Nasional Kota Batu', 'Tabel tenaga kerja per kecamatan'],
                ['Membantu layanan perpustakaan dan konsultasi statistik', 'Melayani 4 pengunjung dan mencatat kebutuhan data'],
                ['Menyusun bahan tayang rapat bulanan tim', 'Slide presentasi 12 halaman'],
            ];
            $t = $hariIni->copy()->subDay();
            foreach ($kegiatan as $i => [$isi, $capaian]) {
                while ($t->isWeekend()) {
                    $t->subDay();
                }
                // Dikenali dari isinya (bukan tanggal) agar dijalankan di hari lain tidak menggandakan.
                $sama = Logbook::query()->where('user_id', $user->id)->where('pengajuan_id', $pengajuan->id)
                    ->where('kegiatan', $isi)->orderBy('id')->pluck('id');
                if ($sama->count() > 1) {
                    Logbook::query()->whereIn('id', $sama->slice(1))->delete();
                }
                if ($sama->isEmpty()) {
                    Logbook::query()->create([
                        'user_id' => $user->id, 'pengajuan_id' => $pengajuan->id, 'tanggal' => $t->toDateString(), 'kegiatan' => $isi,
                        'capaian' => $capaian, 'link_bukti' => "https://drive.google.com/file/d/dummy-logbook-{$d['slug']}-" . ($i + 1) . '/view',
                        'status' => Logbook::DISETUJUI,
                    ]);
                }
                $t->subDay();
            }
        }

        if (($d['pelaksanaan'] ?? null) === 'selesai') {
            $lengkap = $d['slug'] === 'citra';
            $surat('loa', 'terbit', 'B-' . (100 + $user->id) . '/35790/HM.340/' . $mulai->format('Y'));

            LaporanMagang::query()->updateOrCreate($kunci, [
                'judul' => 'Laporan Akhir Magang: Analisis Data Statistik Kota Batu',
                'deskripsi' => 'Laporan kegiatan selama magang di BPS Kota Batu.',
                'file_url' => "https://drive.google.com/file/d/dummy-laporan-{$d['slug']}/view",
                'status' => $lengkap ? 'disetujui' : 'ditinjau',
                'catatan_admin' => $lengkap ? 'Laporan sudah sesuai.' : null,
                'reviewed_by' => $admin?->id,
                'dikirim_at' => $selesai->copy()->subDays(3),
                'ditinjau_at' => now(),
                'disetujui_at' => $lengkap ? now() : null,
            ]);

            PenilaianBerkas::query()->updateOrCreate($kunci, [
                'template_nama' => 'Form Penilaian Magang BPS Kota Batu',
                'template_url' => 'https://drive.google.com/file/d/dummy-template-penilaian/view',
                'template_dikirim_at' => now()->subDays(2),
                'hasil_nama' => $lengkap ? 'Hasil Penilaian ' . $d['nama'] : null,
                'hasil_url' => $lengkap ? "https://drive.google.com/file/d/dummy-nilai-{$d['slug']}/view" : null,
                'hasil_dikirim_at' => $lengkap ? now()->subDay() : null,
                'status' => $lengkap ? 'selesai' : 'menunggu_penilaian',
            ]);

            if ($lengkap) {
                Sertifikat::query()->updateOrCreate($kunci, [
                    'nomor_sertifikat' => 'DUMMY/SERT/' . str_pad((string) $pengajuan->id, 4, '0', STR_PAD_LEFT) . '/' . $hariIni->format('Y'),
                    'nama_penerima' => $d['nama'],
                    'nama_instansi' => $d['kampus'],
                    'tanggal_mulai' => $mulai,
                    'tanggal_selesai' => $selesai,
                    'nama_pembimbing' => $tempat['pembimbing_nama'],
                    'file_url' => "https://drive.google.com/file/d/dummy-sertifikat-{$d['slug']}/view",
                    'status' => 'terbit',
                    'tanggal_terbit' => $hariIni,
                    'diterbitkan_at' => now(),
                ]);
                $surat('selesai_magang', 'terbit', 'B-' . (200 + $user->id) . '/35790/HM.340/' . $hariIni->format('Y'));
            }
        }

        return [$email, $label];
    });
}

echo "Data contoh mahasiswa siap (password sama untuk semua: " . (getenv('DUMMY_PASSWORD') ? 'sesuai DUMMY_PASSWORD' : '123456') . "):\n";
foreach ($ringkasan as [$email, $label]) {
    printf("  %-30s %s\n", $email, $label);
}
echo "Yang berstatus diterima juga bisa login di Presensi dengan email & password yang sama.\n";
