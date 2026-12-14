<?php

/**
 * Sinkron SATU ARAH: database kantor (PostgreSQL, schema simasta) -> database lokal (MySQL).
 *
 * Isi tabel lokal DIGANTI dengan data kantor, sehingga akun, pengajuan, logbook, dst.
 * sama persis (password juga sama karena hash ikut tersalin). Data kantor TIDAK diubah:
 * di server hanya dijalankan SELECT.
 *
 * Data aplikasi Presensi (absensi, izin, dll.) ikut disalin ke database MySQL lokal `presensi`,
 * tanpa hash password akun Presensi.
 *
 * Sebelum mengganti, database lokal di-backup ke storage/app/backup-lokal/.
 * Tabel internal (sesi, cache, antrean, token reset, OTP, migrations) tidak disalin.
 *
 * Pemakaian (dari folder proyek, laptop harus tersambung ke jaringan kantor):
 *   php scripts/sinkron-dari-kantor.php
 *
 * Pengaturan di .env lokal (tidak ikut ke git):
 *   SINKRON_SSH=user@alamat-server        (wajib, mis. user@alamat-server)
 *   SINKRON_DB=db_magang                  (opsional)
 *   SINKRON_DB_USER=magang                (opsional; password dibaca dari ~/.pgpass di server)
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$ssh = env('SINKRON_SSH');
$dbKantor = env('SINKRON_DB', 'db_magang');
$userKantor = env('SINKRON_DB_USER', 'magang');

if (!$ssh) {
    fwrite(STDERR, "Isi SINKRON_SSH di .env, contoh: SINKRON_SSH=user@alamat-server\n");
    exit(1);
}

if (DB::getDriverName() !== 'mysql') {
    fwrite(STDERR, "Script ini untuk database lokal MySQL (Laragon). Koneksi sekarang: " . DB::getDriverName() . "\n");
    exit(1);
}

$lewati = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
    'password_reset_tokens', 'email_otps'];

/** Jalankan SQL di server lewat SSH (hanya baca), kembalikan keluaran mentah. */
$psql = function (string $sql) use ($ssh, $dbKantor, $userKantor): string {
    $perintah = sprintf('psql -h 127.0.0.1 -U %s -d %s -X -w -At -F %s -v ON_ERROR_STOP=1',
        escapeshellarg($userKantor), escapeshellarg($dbKantor), escapeshellarg("\t"));
    $proses = proc_open(['ssh', '-o', 'BatchMode=yes', '-o', 'ConnectTimeout=10', $ssh, $perintah],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipa);
    if (!is_resource($proses)) {
        throw new RuntimeException('Tidak dapat menjalankan ssh.');
    }
    fwrite($pipa[0], "BEGIN READ ONLY;\n" . $sql . "\nCOMMIT;\n");
    fclose($pipa[0]);
    $keluaran = stream_get_contents($pipa[1]);
    $galat = stream_get_contents($pipa[2]);
    $kode = proc_close($proses);
    if ($kode !== 0) {
        throw new RuntimeException("Gagal membaca database kantor (kode {$kode}):\n" . trim($galat)
            . "\nPastikan laptop tersambung ke jaringan kantor.");
    }

    return $keluaran;
};

// 1. Tabel yang ada di kedua sisi.
echo "Membaca daftar tabel kantor...\n";
$tabelKantor = array_filter(array_map('trim', explode("\n", $psql(
    "SELECT table_name FROM information_schema.tables WHERE table_schema='simasta' AND table_type='BASE TABLE' ORDER BY 1;"
))), fn ($t) => $t !== '' && !in_array($t, ['BEGIN', 'COMMIT'], true));

$tabelLokal = array_map(fn ($r) => $r->t, DB::select(
    'SELECT table_name AS t FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = ?', ['BASE TABLE']
));

$tabel = array_values(array_diff(array_intersect($tabelKantor, $tabelLokal), $lewati));
$hanyaKantor = array_diff($tabelKantor, $tabelLokal, $lewati);

if ($hanyaKantor) {
    echo "PERINGATAN: tabel ini ada di kantor tetapi belum ada di laptop (jalankan php artisan migrate): "
        . implode(', ', $hanyaKantor) . "\n";
}

// 2. Ambil semua data dalam satu koneksi (format JSON agar tipe data aman).
echo 'Mengambil data ' . count($tabel) . " tabel dari kantor...\n";
$sql = '';
foreach ($tabel as $t) {
    $sql .= "SELECT '{$t}', coalesce((SELECT jsonb_agg(x) FROM simasta.\"{$t}\" x), '[]'::jsonb)::text;\n";
}
$data = [];
foreach (explode("\n", $psql($sql)) as $baris) {
    if (!str_contains($baris, "\t")) {
        continue;
    }
    [$nama, $json] = explode("\t", $baris, 2);
    $data[$nama] = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
}

if (count($data) !== count($tabel) || empty($data['users'])) {
    throw new RuntimeException('Data kantor tidak lengkap; database lokal tidak diubah.');
}

// 3. Backup database lokal.
$folder = storage_path('app/backup-lokal');
@mkdir($folder, 0777, true);
$fileBackup = $folder . '/simasta-' . now()->format('Ymd-His') . '.sql';
$mysqldump = env('MYSQLDUMP') ?: (glob('C:/laragon/bin/mysql/*/bin/mysqldump.exe')[0] ?? 'mysqldump');
$cfg = config('database.connections.mysql');
$perintahBackup = sprintf('%s --host=%s --port=%s --user=%s %s --single-transaction --skip-lock-tables %s > %s',
    escapeshellarg($mysqldump), escapeshellarg($cfg['host']), escapeshellarg((string) $cfg['port']),
    escapeshellarg($cfg['username']), $cfg['password'] !== '' && $cfg['password'] !== null ? '--password=' . escapeshellarg($cfg['password']) : '',
    escapeshellarg($cfg['database']), escapeshellarg($fileBackup));
exec($perintahBackup . ' 2>&1', $out, $kodeBackup);
if ($kodeBackup !== 0 || !is_file($fileBackup) || filesize($fileBackup) < 100) {
    throw new RuntimeException("Backup lokal gagal; database lokal tidak diubah.\n" . implode("\n", $out));
}
echo "Backup lokal : {$fileBackup}\n";

// 4. Ganti isi tabel lokal.
$ubahNilai = function ($v) {
    if (is_bool($v)) {
        return $v ? 1 : 0;
    }
    if (is_array($v)) {
        return json_encode($v, JSON_UNESCAPED_UNICODE);
    }
    // Waktu dari PostgreSQL: 2026-12-08T08:18:00.123+00:00 -> 2026-12-08 08:18:00
    if (is_string($v) && preg_match('/^(\d{4}-\d\d-\d\d)T(\d\d:\d\d:\d\d)/', $v, $m)) {
        return $m[1] . ' ' . $m[2];
    }

    return $v;
};

DB::statement('SET FOREIGN_KEY_CHECKS=0');
try {
    foreach ($tabel as $t) {
        $kolom = array_flip(Schema::getColumnListing($t));
        DB::table($t)->truncate();
        $baris = array_map(function ($r) use ($kolom, $ubahNilai) {
            return array_map($ubahNilai, array_intersect_key($r, $kolom));
        }, $data[$t]);
        foreach (array_chunk($baris, 200) as $potong) {
            DB::table($t)->insert($potong);
        }
        printf("  %-24s %5d baris\n", $t, count($baris));
    }
} finally {
    DB::statement('SET FOREIGN_KEY_CHECKS=1');
}

// Sesi lama di laptop tidak berlaku lagi (id akun bisa berbeda).
if (Schema::hasTable('sessions')) {
    DB::table('sessions')->truncate();
}

// 5. Data aplikasi Presensi (schema presensi) -> database MySQL lokal `presensi`.
//    SIMASTA membaca absensi, izin, dan users dari sini untuk kalender & monitoring logbook.
//    Hash password akun Presensi sengaja tidak disalin.
$schemaPresensi = (string) config('services.presensi.db_schema', 'presensi');
if (!preg_match('/^[a-z_][a-z0-9_]*$/', $schemaPresensi)) {
    throw new RuntimeException('Nama schema presensi tidak valid.');
}
$tabelPresensi = ['users', 'profiles', 'absensi', 'izin', 'hari_libur', 'absen_susulan', 'pembatalan_pulang'];
$kolomRahasia = ['users' => ['password_hash']];

echo "Mengambil data Presensi dari kantor...\n";
$daftar = "'" . implode("','", $tabelPresensi) . "'";
$strukturMentah = $psql("SELECT table_name, column_name, data_type, is_nullable FROM information_schema.columns "
    . "WHERE table_schema='{$schemaPresensi}' AND table_name IN ({$daftar}) ORDER BY table_name, ordinal_position;");
$struktur = [];
foreach (explode("\n", $strukturMentah) as $baris) {
    $bagian = explode("\t", $baris);
    if (count($bagian) === 4 && !in_array($bagian[1], $kolomRahasia[$bagian[0]] ?? [], true)) {
        $struktur[$bagian[0]][] = ['nama' => $bagian[1], 'tipe' => $bagian[2], 'null' => $bagian[3] === 'YES'];
    }
}
$tabelPresensi = array_values(array_filter($tabelPresensi, fn ($t) => isset($struktur[$t])));

$sqlPresensi = '';
foreach ($tabelPresensi as $t) {
    $sqlPresensi .= "SELECT '{$t}', coalesce((SELECT jsonb_agg(x) FROM {$schemaPresensi}.\"{$t}\" x), '[]'::jsonb)::text;\n";
}
$dataPresensi = [];
foreach (explode("\n", $psql($sqlPresensi)) as $baris) {
    if (str_contains($baris, "\t")) {
        [$nama, $json] = explode("\t", $baris, 2);
        $dataPresensi[$nama] = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }
}
if (count($dataPresensi) !== count($tabelPresensi)) {
    throw new RuntimeException('Data Presensi kantor tidak lengkap; data Presensi lokal tidak diubah.');
}

// Waktu bertimezone disimpan apa adanya (mis. 2026-12-08T00:21:00+00:00) agar jam tetap benar saat dibaca.
$tipeMysql = fn (string $pg) => match ($pg) {
    'uuid' => 'CHAR(36)',
    'date' => 'DATE',
    'time without time zone' => 'TIME',
    'timestamp with time zone', 'timestamp without time zone' => 'VARCHAR(40)',
    'double precision', 'real', 'numeric' => 'DOUBLE',
    'boolean' => 'TINYINT(1)',
    'bigint', 'integer', 'smallint' => 'BIGINT',
    default => 'TEXT',
};
$nilaiPresensi = fn ($v) => is_bool($v) ? (int) $v : (is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : $v);

DB::statement("CREATE DATABASE IF NOT EXISTS `{$schemaPresensi}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
foreach ($tabelPresensi as $t) {
    $kolom = array_map(function ($k) use ($tipeMysql) {
        return '`' . $k['nama'] . '` ' . $tipeMysql($k['tipe']) . ($k['null'] ? ' NULL' : ' NOT NULL');
    }, $struktur[$t]);
    $adaId = in_array('id', array_column($struktur[$t], 'nama'), true);
    DB::statement("DROP TABLE IF EXISTS `{$schemaPresensi}`.`{$t}`");
    DB::statement("CREATE TABLE `{$schemaPresensi}`.`{$t}` (" . implode(', ', $kolom)
        . ($adaId ? ', PRIMARY KEY (`id`)' : '') . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    $nama = array_column($struktur[$t], 'nama');
    $baris = array_map(function ($r) use ($nama, $nilaiPresensi) {
        $isi = [];
        foreach ($nama as $k) {
            $isi[$k] = $nilaiPresensi($r[$k] ?? null);
        }

        return $isi;
    }, $dataPresensi[$t]);
    foreach (array_chunk($baris, 200) as $potong) {
        DB::table("{$schemaPresensi}.{$t}")->insert($potong);
    }
    printf("  %-24s %5d baris\n", "{$schemaPresensi}.{$t}", count($baris));
}

echo "Selesai. Database laptop sekarang sama dengan kantor. Silakan login ulang.\n";
