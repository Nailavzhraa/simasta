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
        $tahunAwal = 2025; // SIMASTA mulai dipakai tahun 2025.

        $tahun = filter_var(
            $request->query('tahun', $tahunSekarang),
            FILTER_VALIDATE_INT
        );

        if (
            $tahun === false
            || $tahun < $tahunAwal
            || $tahun > max($tahunSekarang, $tahunAwal)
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

        $statMahasiswa = MahasiswaController::hitungStatistik();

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
        $pengajuanTahun = Pengajuan::query()
            ->whereYear('created_at', $tahun)
            ->get(['created_at', 'status']);

        $perBulan = $pengajuanTahun->countBy(fn ($p) => $p->created_at->month);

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

        // Pilihan bulan (opsional): grafik berganti menjadi jumlah pengajuan per tanggal.
        $bulanDipilih = (int) $request->integer('bulan');
        $bulanDipilih = $bulanDipilih >= 1 && $bulanDipilih <= 12 ? $bulanDipilih : null;

        if ($bulanDipilih) {
            $jumlahHari = \Illuminate\Support\Carbon::create($tahun, $bulanDipilih, 1)->daysInMonth;
            $perHari = $pengajuanTahun
                ->filter(fn ($p) => $p->created_at->month === $bulanDipilih)
                ->countBy(fn ($p) => $p->created_at->day);
            $grafikData = array_map(fn ($h) => (int) $perHari->get($h, 0), range(1, $jumlahHari));
            $grafikLabel = array_map(fn ($h) => (string) $h, range(1, $jumlahHari));
            $grafikSorot = $tahun === $tahunSekarang && $bulanDipilih === now()->month ? now()->day - 1 : null;
        } else {
            $grafikData = $dataBulan;
            $grafikLabel = $namaBulan;
            $grafikSorot = $tahun === $tahunSekarang ? now()->month - 1 : null;
        }

        /*
        |--------------------------------------------------------------------------
        | DAFTAR TAHUN TERSEDIA
        |--------------------------------------------------------------------------
        */

        // Pilihan tahun dimulai 2025 sampai tahun berjalan, urut dari yang terlama.
        $daftarTahun = collect(range($tahunAwal, max($tahunSekarang, $tahunAwal)));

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
            'grafikData',
            'grafikLabel',
            'grafikSorot',
            'bulanDipilih',
            'statusLabels',
            'statMahasiswa'
        ));
    }
}
