<?php

namespace App\Support;

use App\Http\Controllers\Mahasiswa\LogbookController;
use App\Models\User;
use App\Notifications\ProsesMagangNotification;
use App\Services\PresensiService;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Pengingat absen harian untuk mahasiswa yang sedang magang:
 * pita kecil di setiap halaman + satu notifikasi lonceng per hari.
 */
class PengingatAbsen
{
    public function __construct(private PresensiService $presensi)
    {
    }

    /**
     * @return array{status:string, rentang:string, tutup:string}|null
     *         null bila hari ini tidak perlu diingatkan (sudah absen, izin/sakit, libur, dll).
     */
    public function cek(User $user): ?array
    {
        if ($user->role !== 'mahasiswa' || !PresensiService::wajibAbsen()) {
            return null;
        }

        $hariIni = now()->toDateString();

        // Data presensi dibaca paling sering sekali per 5 menit per mahasiswa.
        $hasil = Cache::remember("pengingat-absen:{$user->id}:{$hariIni}", now()->addMinutes(5), function () use ($user, $hariIni) {
            $pengajuan = $user->pengajuanDiterima();

            if (!$pengajuan || $pengajuan->status_pelaksanaan !== 'berlangsung' || now()->isWeekend()) {
                return ['perlu' => false];
            }

            [$awal, $akhir] = LogbookController::periode($pengajuan);

            if (($awal && $hariIni < $awal) || ($akhir && $hariIni > $akhir)) {
                return ['perlu' => false];
            }

            if ($this->presensi->hariLibur($hariIni, $hariIni)) {
                return ['perlu' => false];
            }

            $rekap = $this->presensi->rekap([$user->id], $hariIni, $hariIni);

            // Data presensi tidak terbaca: jangan menakut-nakuti dengan pengingat yang salah.
            if ($rekap === null) {
                return ['perlu' => false];
            }

            // Sudah ada catatan hari ini (hadir, izin, atau sakit).
            return ['perlu' => empty($rekap[$user->id][$hariIni])];
        });

        if (!$hasil['perlu']) {
            return null;
        }

        $status = JamAbsen::status();
        $data = [
            'status' => $status,
            'rentang' => JamAbsen::rentang(now()),
            'tutup' => str_replace(':', '.', JamAbsen::tutup(now())),
        ];

        if ($status === 'buka') {
            $this->kirimLonceng($user, $hariIni, $data);
        }

        return $data;
    }

    private function kirimLonceng(User $user, string $hariIni, array $data): void
    {
        $kunci = "pengingat_absen:{$hariIni}";

        try {
            if (!Cache::add("lonceng-{$kunci}:{$user->id}", true, now()->endOfDay())) {
                return;
            }

            if ($user->notifications()->where('data', 'like', '%' . $kunci . '%')->exists()) {
                return;
            }

            $user->notify(new ProsesMagangNotification(
                'Jangan lupa absen hari ini',
                "Absen masuk dibuka {$data['rentang']}. Logbook hari ini baru bisa diisi setelah absen. "
                    . "Lewat pukul {$data['tutup']} tanpa absen, tanggal ini terkunci.",
                route('mahasiswa.logbook'),
                'warning',
                ['kunci' => $kunci],
            ));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
