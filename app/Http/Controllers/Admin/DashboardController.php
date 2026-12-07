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
        | STATUS PELAKSANAAN MAGANG
        |--------------------------------------------------------------------------
        */

        $pelaksanaan = Pengajuan::query()
            ->where('status', 'diterima')
            ->selectRaw('status_pelaksanaan, COUNT(*) as total')
            ->groupBy('status_pelaksanaan')
            ->pluck('total', 'status_pelaksanaan');

        $belumMulai = (int) $pelaksanaan->get(
            'belum_mulai',
            0
        );

        $berlangsung = (int) $pelaksanaan->get(
            'berlangsung',
            0
        );

        $selesai = (int) $pelaksanaan->get(
            'selesai',
            0
        );

        $pelaksanaanLainnya = max(
            0,
            $diterima
                - $belumMulai
                - $berlangsung
                - $selesai
        );

        /*
        |--------------------------------------------------------------------------
        | PENEMPATAN MAHASISWA
        |--------------------------------------------------------------------------
        */

        $sudahDitempatkan = Pengajuan::query()
            ->where('status', 'diterima')
            ->whereNotNull('tim_kerja_id')
            ->whereNotNull('pembimbing_id')
            ->count();

        $belumDitempatkan = max(
            0,
            $diterima - $sudahDitempatkan
        );

        /*
        |--------------------------------------------------------------------------
        | GRAFIK PENGAJUAN PER BULAN
        |--------------------------------------------------------------------------
        */

        $perBulan = Pengajuan::query()
            ->whereYear('created_at', $tahun)
            ->selectRaw('MONTH(created_at) as bulan, COUNT(*) as total')
            ->groupByRaw('MONTH(created_at)')
            ->pluck('total', 'bulan');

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

        $daftarTahun = Pengajuan::query()
            ->whereNotNull('created_at')
            ->selectRaw('YEAR(created_at) as tahun')
            ->distinct()
            ->pluck('tahun')
            ->map(fn ($nilai) => (int) $nilai)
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
        | DISTRIBUSI PERGURUAN TINGGI
        |--------------------------------------------------------------------------
        */

        $distribusiKampus = Mahasiswa::query()
            ->selectRaw('perguruan_tinggi, COUNT(*) as total')
            ->whereNotNull('perguruan_tinggi')
            ->whereRaw("TRIM(perguruan_tinggi) <> ''")
            ->groupBy('perguruan_tinggi')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $maksKampus = max(
            1,
            (int) $distribusiKampus->max('total')
        );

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
            'belumMulai',
            'berlangsung',
            'selesai',
            'pelaksanaanLainnya',
            'sudahDitempatkan',
            'belumDitempatkan',
            'namaBulan',
            'dataBulan',
            'totalTahunan',
            'maksGrafik',
            'terbaru',
            'distribusiKampus',
            'maksKampus',
            'statusLabels'
        ));
    }
}
