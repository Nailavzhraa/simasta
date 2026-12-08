<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\Pembimbing;
use App\Models\TimKerja;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | FILTER TAHUN
        |--------------------------------------------------------------------------
        */

        $tahunSekarang = now()->year;

        $tahun = filter_var(
            $request->query('tahun', $tahunSekarang),
            FILTER_VALIDATE_INT
        );

        if (
            $tahun === false
            || $tahun < 2000
            || $tahun > $tahunSekarang
        ) {
            $tahun = $tahunSekarang;
        }

        /*
        |--------------------------------------------------------------------------
        | STATISTIK MASTER DATA
        |--------------------------------------------------------------------------
        */

        $totalMahasiswa = Mahasiswa::count();

        $totalPengajuan = Pengajuan::count();

        $totalPembimbing = Pembimbing::count();

        $totalTimKerja = TimKerja::count();

        /*
        |--------------------------------------------------------------------------
        | STATISTIK STATUS PENGAJUAN
        |--------------------------------------------------------------------------
        */

        $statusPengajuan = Pengajuan::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $menunggu = (int) $statusPengajuan->get('diproses', 0);

        $diverifikasi = (int) $statusPengajuan->get(
            'diverifikasi',
            0
        );

        $perluRevisi = (int) $statusPengajuan->get(
            'perlu_revisi',
            0
        );

        $diterima = (int) $statusPengajuan->get(
            'diterima',
            0
        );

        $ditolak = (int) $statusPengajuan->get(
            'ditolak',
            0
        );

        $statusLainnya = max(
            0,
            $totalPengajuan
                - $menunggu
                - $diverifikasi
                - $perluRevisi
                - $diterima
                - $ditolak
        );

        /*
        |--------------------------------------------------------------------------
        | GRAFIK PENGAJUAN PER BULAN
        |--------------------------------------------------------------------------
        */

        // Dikelompokkan di PHP agar sama di MySQL, PostgreSQL, dan SQLite
        // (MONTH()/YEAR() hanya ada di MySQL).
        $perBulan = Pengajuan::query()
            ->whereYear('created_at', $tahun)
            ->pluck('created_at')
            ->countBy(fn ($tanggal) => $tanggal->month);

        $namaBulan = [
            'Jan',
            'Feb',
            'Mar',
            'Apr',
            'Mei',
            'Jun',
            'Jul',
            'Agu',
            'Sep',
            'Okt',
            'Nov',
            'Des',
        ];

        $dataBulan = [];

        foreach (range(1, 12) as $bulan) {
            $dataBulan[] = (int) $perBulan->get($bulan, 0);
        }

        $totalTahunan = array_sum($dataBulan);

        $maksGrafik = max(max($dataBulan), 1);

        /*
        |--------------------------------------------------------------------------
        | DAFTAR TAHUN TERSEDIA
        |--------------------------------------------------------------------------
        */

        $tahunPertama = Pengajuan::query()->min('created_at');
        $tahunPertama = $tahunPertama
            ? \Illuminate\Support\Carbon::parse($tahunPertama)->year
            : $tahunSekarang;

        $daftarTahun = collect(range(max(2000, $tahunPertama), $tahunSekarang))
            ->push($tahunSekarang)
            ->push($tahun)
            ->filter(fn ($nilai) =>
                $nilai >= 2000
                && $nilai <= $tahunSekarang
            )
            ->unique()
            ->sortDesc()
            ->values();

        /*
        |--------------------------------------------------------------------------
        | PENGAJUAN TERBARU
        |--------------------------------------------------------------------------
        */

        $terbaru = Pengajuan::query()
            ->with([
                'user.mahasiswa',
                'timKerja',
                'pembimbingRef',
            ])
            ->latest('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | LABEL STATUS
        |--------------------------------------------------------------------------
        */

        $statusLabels = [
            'diproses' => 'Menunggu Verifikasi',
            'diverifikasi' => 'Diverifikasi',
            'perlu_revisi' => 'Perlu Revisi',
            'diterima' => 'Diterima',
            'ditolak' => 'Ditolak',
        ];

        /*
        |--------------------------------------------------------------------------
        | KIRIM DATA KE DASHBOARD
        |--------------------------------------------------------------------------
        */

        return view('admin.dashboard', compact(
            'tahun',
            'tahunSekarang',
            'daftarTahun',
            'totalMahasiswa',
            'totalPengajuan',
            'totalPembimbing',
            'totalTimKerja',
            'menunggu',
            'diverifikasi',
            'perluRevisi',
            'diterima',
            'ditolak',
            'statusLainnya',
            'namaBulan',
            'dataBulan',
            'totalTahunan',
            'maksGrafik',
            'terbaru',
            'statusLabels'
        ));
    }
}
