<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Membaca data kehadiran dari aplikasi presensi (schema `presensi` di db_magang).
 *
 * Hanya-baca. Tabel yang dipakai:
 *   presensi.users   (id uuid, simasta_user_id → simasta.users.id)
 *   presensi.absensi (user_id, tanggal, jam_masuk, jam_pulang, ...)
 *   presensi.izin    (user_id, tanggal_mulai, tanggal_selesai, jenis izin|sakit,
 *                     keterangan, status_persetujuan)
 *   presensi.hari_libur (tanggal, keterangan): tanggal merah dan cuti bersama
 *
 * WFH yang disetujui Admin ditulis presensi sebagai absensi 'hadir' dengan mode 'wfh'.
 *
 * Jika schema presensi tidak dapat dibaca (mis. pengembangan lokal atau izin
 * database belum diberikan), method mengembalikan null dan halaman tetap berjalan.
 */
class PresensiService
{
    private ?bool $tersedia = null;

    /**
     * Rekap kehadiran per akun SIMASTA per tanggal.
     *
     * @param  int[]  $userIds  id akun SIMASTA (simasta.users.id)
     * @return array<int, array<string, array{status:string, jam_masuk:?string, jam_pulang:?string, terlambat:bool, keterangan:?string, wfh?:bool}>>|null
     */
    public function rekap(array $userIds, string $mulai, string $akhir): ?array
    {
        $userIds = array_values(array_unique(array_map('intval', array_filter($userIds))));

        if ($userIds === []) {
            return [];
        }

        try {
            $hasil = [];

            // Izin/sakit yang disetujui lebih dulu; absensi pada hari yang sama menimpanya.
            foreach ($this->ambilIzin($userIds, $mulai, $akhir) as $izin) {
                $uid = (int) $izin->simasta_user_id;
                $jenis = strtolower((string) ($izin->jenis ?? 'izin')) === 'sakit' ? 'sakit' : 'izin';
                $dari = Carbon::parse(max(substr((string) $izin->tanggal_mulai, 0, 10), $mulai));
                $sampai = Carbon::parse(min(substr((string) ($izin->tanggal_selesai ?: $izin->tanggal_mulai), 0, 10), $akhir));

                for ($tgl = $dari->copy(); $tgl->lte($sampai); $tgl->addDay()) {
                    $hasil[$uid][$tgl->toDateString()] = [
                        'status' => $jenis,
                        'jam_masuk' => null,
                        'jam_pulang' => null,
                        'terlambat' => false,
                        'keterangan' => $izin->keterangan ?? null,
                    ];
                }
            }

            foreach ($this->ambilAbsensi($userIds, $mulai, $akhir) as $absen) {
                $uid = (int) $absen->simasta_user_id;
                $tanggal = substr((string) $absen->tanggal, 0, 10);
                $statusBaris = strtolower((string) ($absen->status ?? ''));

                if (in_array($statusBaris, ['izin', 'sakit'], true)) {
                    $hasil[$uid][$tanggal] ??= [
                        'status' => $statusBaris, 'jam_masuk' => null, 'jam_pulang' => null,
                        'terlambat' => false, 'keterangan' => $absen->keterangan ?? null,
                    ];
                    continue;
                }

                if (in_array($statusBaris, ['alpa', 'alpha', 'tidak_hadir'], true)) {
                    continue;
                }

                $hasil[$uid][$tanggal] = [
                    'status' => 'hadir',
                    'jam_masuk' => $this->jam($absen->jam_masuk ?? null),
                    'jam_pulang' => $this->jam($absen->jam_pulang ?? null),
                    'terlambat' => $statusBaris === 'terlambat' || (bool) ($absen->terlambat ?? false),
                    'keterangan' => null,
                    'wfh' => ($absen->mode ?? null) === 'wfh',
                ];
            }

            $this->tersedia = true;

            return $hasil;
        } catch (\Throwable $e) {
            if ($this->tersedia !== false) {
                Log::warning('Data presensi tidak dapat dibaca oleh SIMASTA.', ['pesan' => $e->getMessage()]);
            }

            $this->tersedia = false;

            return null;
        }
    }

    /**
     * Data kehadiran satu akun pada satu tanggal; null jika tidak ada catatan.
     * Lempar pengecualian tidak pernah terjadi; cek tersedia() untuk membedakan
     * "tidak absen" dari "data presensi tidak dapat dibaca".
     */
    public function hari(int $userId, string $tanggal): ?array
    {
        return $this->rekap([$userId], $tanggal, $tanggal)[$userId][$tanggal] ?? null;
    }

    public function tersedia(): bool
    {
        if ($this->tersedia === null) {
            $this->rekap([0 => -1], today()->toDateString(), today()->toDateString());
        }

        return (bool) $this->tersedia;
    }

    /**
     * Tanggal merah dan cuti bersama, sama dengan kalender aplikasi presensi.
     * Kosong jika tabel tidak dapat dibaca; data kehadiran tetap berjalan.
     *
     * @return array<string, string>  tanggal (Y-m-d) => keterangan
     */
    public function hariLibur(string $mulai, string $akhir): array
    {
        try {
            $hasil = [];

            foreach ($this->ambilHariLibur($mulai, $akhir) as $libur) {
                // Awalan penanda sinkronisasi otomatis tidak perlu ditampilkan.
                $hasil[substr((string) $libur->tanggal, 0, 10)] = trim(str_replace('[Kalender Indonesia]', '', (string) $libur->keterangan));
            }

            return $hasil;
        } catch (\Throwable $e) {
            Log::warning('Hari libur presensi tidak dapat dibaca oleh SIMASTA.', ['pesan' => $e->getMessage()]);

            return [];
        }
    }

    public static function wajibAbsen(): bool
    {
        return (bool) config('services.presensi.wajib_absen', true);
    }

    /**
     * Status tampilan satu tanggal untuk kalender mahasiswa dan monitoring admin.
     *
     * @return array{kode:string, label:string}
     */
    public static function klasifikasi(?array $info, string $tanggal, string $hariIni, bool $diPeriode, bool $dataTersedia, ?string $libur = null): array
    {
        // Pada tanggal merah, hanya kehadiran nyata yang mengalahkan status libur.
        if ($info && (!$libur || $info['status'] === 'hadir')) {
            return match ($info['status']) {
                'sakit' => ['kode' => 'sakit', 'label' => 'Sakit'],
                'izin' => ['kode' => 'izin', 'label' => 'Izin'],
                default => ['kode' => 'hadir', 'label' => match (true) {
                    $info['wfh'] ?? false => 'Hadir (WFH)',
                    $info['terlambat'] => 'Hadir (terlambat)',
                    default => 'Hadir',
                }],
            };
        }

        if ($libur) {
            return ['kode' => 'libur', 'label' => $libur];
        }

        if (Carbon::parse($tanggal)->isWeekend()) {
            return ['kode' => 'libur', 'label' => 'Sabtu / Minggu'];
        }

        if (!$diPeriode) {
            return ['kode' => 'luar', 'label' => 'Di luar masa magang'];
        }

        if ($tanggal > $hariIni) {
            return ['kode' => 'mendatang', 'label' => 'Tanggal mendatang'];
        }

        if (!$dataTersedia) {
            return ['kode' => 'tidak_diketahui', 'label' => 'Data presensi tidak tersedia'];
        }

        if ($tanggal === $hariIni) {
            return ['kode' => 'belum_absen', 'label' => 'Belum absen hari ini'];
        }

        return ['kode' => 'tidak_hadir', 'label' => 'Tidak masuk (tanpa izin/sakit)'];
    }

    /*
    |--------------------------------------------------------------------------
    | Query mentah (dipisah agar mudah diganti saat pengujian)
    |--------------------------------------------------------------------------
    */

    protected function ambilAbsensi(array $userIds, string $mulai, string $akhir): iterable
    {
        $s = $this->schema();

        return $this->db()->table("{$s}.absensi as a")
            ->join("{$s}.users as u", 'u.id', '=', 'a.user_id')
            ->whereIn('u.simasta_user_id', $userIds)
            ->whereBetween('a.tanggal', [$mulai, $akhir])
            ->select('a.*', 'u.simasta_user_id as simasta_user_id')
            ->get();
    }

    protected function ambilIzin(array $userIds, string $mulai, string $akhir): iterable
    {
        $s = $this->schema();

        return $this->db()->table("{$s}.izin as i")
            ->join("{$s}.users as u", 'u.id', '=', 'i.user_id')
            ->whereIn('u.simasta_user_id', $userIds)
            ->where('i.status_persetujuan', 'disetujui')
            ->where('i.tanggal_mulai', '<=', $akhir)
            ->where('i.tanggal_selesai', '>=', $mulai)
            ->select('i.*', 'u.simasta_user_id as simasta_user_id')
            ->get();
    }

    protected function ambilHariLibur(string $mulai, string $akhir): iterable
    {
        return $this->db()->table($this->schema() . '.hari_libur')
            ->whereBetween('tanggal', [$mulai, $akhir])
            ->get(['tanggal', 'keterangan']);
    }

    private function db()
    {
        return DB::connection(config('services.presensi.db_connection'));
    }

    private function schema(): string
    {
        $schema = (string) config('services.presensi.db_schema', 'presensi');

        if (!preg_match('/^[a-z_][a-z0-9_]*$/', $schema)) {
            throw new \InvalidArgumentException('Nama schema presensi tidak valid.');
        }

        return $schema;
    }

    private function jam(mixed $nilai): ?string
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        $nilai = (string) $nilai;

        if (preg_match('/^\d{1,2}:\d{2}/', $nilai)) {
            return substr($nilai, 0, 5);
        }

        try {
            return Carbon::parse($nilai)->timezone(config('app.timezone'))->format('H:i');
        } catch (\Throwable) {
            return null;
        }
    }
}
