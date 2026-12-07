<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Divisi;
use App\Models\Logbook;
use App\Models\Pengajuan;
use App\Models\TimKerja;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LogbookController extends Controller
{
    // ==========================================
    // MONITORING LOGBOOK ADMIN
    // ==========================================

    public function index(Request $request)
    {
        $filter = $request->validate([
            'q' => 'nullable|string|max:150',
            'bulan' => 'nullable|integer|min:1|max:12',
            'tahun' => 'nullable|integer|min:2000|max:2100',
            'tim_kerja_id' => 'nullable|integer|exists:tim_kerjas,id',
            'divisi_id' => 'nullable|integer|exists:divisis,id',
            'pengisian' => 'nullable|in:sudah,belum',
            'pelaksanaan' => 'nullable|in:belum_mulai,berlangsung,selesai',
        ]);

        // ==========================================
        // PERIODE KALENDER
        // ==========================================

        $bulan = (int) ($filter['bulan'] ?? now()->month);
        $tahun = (int) ($filter['tahun'] ?? now()->year);

        $awalBulan = Carbon::create(
            $tahun,
            $bulan,
            1
        )->startOfDay();

        $akhirBulan = $awalBulan
            ->copy()
            ->endOfMonth();

        $hariIni = now()->toDateString();

        $jumlahHari = $awalBulan->daysInMonth;

        $tanggalKalender = [];

        for ($hari = 1; $hari <= $jumlahHari; $hari++) {

            $tanggal = $awalBulan
                ->copy()
                ->day($hari);

            $tanggalKalender[] = [
                'tanggal' => $tanggal->toDateString(),
                'angka' => $hari,
                'hari' => $tanggal->locale('id')->translatedFormat('D'),
                'libur' => $tanggal->isWeekend(),
                'hari_ini' => $tanggal->toDateString() === $hariIni,
                'mendatang' => $tanggal->toDateString() > $hariIni,
            ];
        }

        $tanggalAwal = $awalBulan->toDateString();
        $tanggalAkhir = $akhirBulan->toDateString();

        // ==========================================
        // DATA MAHASISWA MAGANG
        // ==========================================

        $query = Pengajuan::query()
            ->with([
                'user.mahasiswa',
                'divisi',
                'timKerja',
                'pembimbingRef',
            ])
            ->where('status', 'diterima')
            ->whereHas('user')
            ->latest('id');

        // ==========================================
        // PENCARIAN MAHASISWA
        // ==========================================

        if ($request->filled('q')) {

            $keyword = trim($filter['q']);

            $query->where(function ($builder) use ($keyword) {

                $builder->whereHas('user', function ($user) use ($keyword) {

                    $user->where(function ($u) use ($keyword) {

                        $u->where('name', 'like', "%{$keyword}%")
                            ->orWhere('email', 'like', "%{$keyword}%")
                            ->orWhereHas('mahasiswa', function ($mhs) use ($keyword) {

                                $mhs->where('nama', 'like', "%{$keyword}%")
                                    ->orWhere('nim', 'like', "%{$keyword}%")
                                    ->orWhere('perguruan_tinggi', 'like', "%{$keyword}%")
                                    ->orWhere('program_studi', 'like', "%{$keyword}%");

                            });
                    });

                })
                ->orWhereHas('timKerja', function ($tim) use ($keyword) {
                    $tim->where('nama', 'like', "%{$keyword}%");
                })
                ->orWhereHas('pembimbingRef', function ($pb) use ($keyword) {
                    $pb->where('nama', 'like', "%{$keyword}%");
                });

            });
        }

        // ==========================================
        // FILTER TIM KERJA
        // ==========================================

        if ($request->filled('tim_kerja_id')) {

            $query->where(
                'tim_kerja_id',
                $filter['tim_kerja_id']
            );

        }

        // Kompatibilitas dengan tampilan lama.

        if ($request->filled('divisi_id')) {

            $query->where(
                'divisi_id',
                $filter['divisi_id']
            );

        }

        // ==========================================
        // FILTER STATUS PELAKSANAAN
        // ==========================================

        if ($request->filled('pelaksanaan')) {

            $query->where(
                'status_pelaksanaan',
                $filter['pelaksanaan']
            );

        }

        // ==========================================
        // FILTER PENGISIAN BULAN TERPILIH
        // ==========================================

        $pengisian = $filter['pengisian'] ?? null;

        if ($pengisian === 'sudah') {

            $query->whereHas('logbooks', function ($logbook) use (
                $tanggalAwal,
                $tanggalAkhir
            ) {

                $logbook->whereBetween('tanggal', [
                    $tanggalAwal,
                    $tanggalAkhir,
                ]);

            });

        } elseif ($pengisian === 'belum') {

            $query->whereDoesntHave('logbooks', function ($logbook) use (
                $tanggalAwal,
                $tanggalAkhir
            ) {

                $logbook->whereBetween('tanggal', [
                    $tanggalAwal,
                    $tanggalAkhir,
                ]);

            });

        }

        // ==========================================
        // PAGINATION
        // ==========================================

        $daftar = $query
            ->paginate(10)
            ->withQueryString();

        $pengajuanIds = $daftar
            ->getCollection()
            ->pluck('id')
            ->all();

        // ==========================================
        // DATA LOGBOOK BULAN TERPILIH
        // ==========================================

        $logbookBulanan = Logbook::query()
            ->whereIn('pengajuan_id', $pengajuanIds)
            ->whereBetween('tanggal', [
                $tanggalAwal,
                $tanggalAkhir,
            ])
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        // ==========================================
        // KELOMPOKKAN LOGBOOK BERDASARKAN MAHASISWA
        // DAN TANGGAL
        // ==========================================

        $kalenderLogbooks = [];

        foreach ($logbookBulanan as $logbook) {

            if (!$logbook->tanggal) {
                continue;
            }

            $tanggal = $logbook->tanggal->toDateString();

            $kalenderLogbooks[$logbook->pengajuan_id][$tanggal] = [
                'id' => $logbook->id,
                'tanggal' => $tanggal,
                'kegiatan' => $logbook->kegiatan,
                'capaian' => $logbook->capaian,
                'link_bukti' => $logbook->link_bukti,
                'status' => $logbook->status,
                'catatan_admin' => $logbook->catatan_admin,
                'ditinjau_at' => $logbook->ditinjau_at
                    ? $logbook->ditinjau_at->format('d/m/Y H:i')
                    : null,
            ];

        }

        // ==========================================
        // JUMLAH LOGBOOK PER MAHASISWA
        // ==========================================

        $jumlahLogbook = Logbook::query()
            ->select('pengajuan_id')
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw(
                "SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) AS menunggu"
            )
            ->selectRaw(
                "SUM(CASE WHEN status = 'ditinjau' THEN 1 ELSE 0 END) AS ditinjau"
            )
            ->whereIn('pengajuan_id', $pengajuanIds)
            ->whereBetween('tanggal', [
                $tanggalAwal,
                $tanggalAkhir,
            ])
            ->groupBy('pengajuan_id')
            ->get()
            ->keyBy('pengajuan_id');

        // ==========================================
        // STATISTIK MAHASISWA
        // ==========================================

        $totalMahasiswa = Pengajuan::query()
            ->where('status', 'diterima')
            ->whereHas('user')
            ->distinct()
            ->count('user_id');

        $mahasiswaAktif = Pengajuan::query()
            ->where('status', 'diterima')
            ->where('status_pelaksanaan', 'berlangsung')
            ->whereHas('user')
            ->distinct()
            ->count('user_id');

        // ==========================================
        // STATISTIK LOGBOOK
        // ==========================================

        $statistikLogbook = Logbook::query()
            ->whereHas('pengajuan', function ($q) {
                $q->where('status', 'diterima');
            })
            ->whereBetween('tanggal', [
                $tanggalAwal,
                $tanggalAkhir,
            ])
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw(
                "SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) AS menunggu"
            )
            ->selectRaw(
                "SUM(CASE WHEN status = 'ditinjau' THEN 1 ELSE 0 END) AS ditinjau"
            )
            ->first();

        $statistik = [

            'mahasiswa' => $totalMahasiswa,

            'mahasiswa_aktif' => $mahasiswaAktif,

            'total' => (int) ($statistikLogbook->total ?? 0),

            'menunggu' => (int) ($statistikLogbook->menunggu ?? 0),

            'ditinjau' => (int) ($statistikLogbook->ditinjau ?? 0),

        ];

        // ==========================================
        // DAFTAR BULAN
        // ==========================================

        $daftarBulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        // ==========================================
        // TAMPILKAN MONITORING LOGBOOK
        // ==========================================

        return view('admin.logbook.index', [

            'daftar' => $daftar,

            'jumlahLogbook' => $jumlahLogbook,

            'statistik' => $statistik,

            'timKerjas' => TimKerja::orderBy('nama')->get(),

            'divisis' => Divisi::orderBy('nama')->get(),

            'bulan' => $bulan,

            'tahun' => $tahun,

            'daftarBulan' => $daftarBulan,

            'awalBulan' => $awalBulan,

            'akhirBulan' => $akhirBulan,

            'jumlahHari' => $jumlahHari,

            'tanggalKalender' => $tanggalKalender,

            'kalenderLogbooks' => $kalenderLogbooks,

            'hariIni' => $hariIni,

            // Integrasi Presensi masih ditunda.

            'presensiTerintegrasi' => false,

        ]);

    }

    // ==========================================
    // DETAIL LOGBOOK MAHASISWA
    // ==========================================

    public function show(Request $request, User $user)
    {
        $filter = $request->validate([
            'status' => 'nullable|in:menunggu,ditinjau',
            'tanggal' => 'nullable|date_format:Y-m-d',
            'bulan' => 'nullable|integer|min:1|max:12',
            'tahun' => 'nullable|integer|min:2000|max:2100',
            'pengajuan_id' => 'nullable|integer|exists:pengajuans,id',
        ]);

        $user->loadMissing('mahasiswa');

        // ==========================================
        // DATA PENGAJUAN MAGANG
        // ==========================================

        $pengajuanQuery = Pengajuan::query()
            ->with([
                'divisi',
                'timKerja',
                'pembimbingRef',
            ])
            ->where('user_id', $user->id)
            ->where('status', 'diterima');

        if ($request->filled('pengajuan_id')) {

            $pengajuanQuery->whereKey(
                $filter['pengajuan_id']
            );

        }

        $pengajuan = $pengajuanQuery
            ->latest('id')
            ->firstOrFail();

        // ==========================================
        // PERIODE LOGBOOK
        // ==========================================

        $bulan = (int) ($filter['bulan'] ?? now()->month);
        $tahun = (int) ($filter['tahun'] ?? now()->year);

        $awalBulan = Carbon::create(
            $tahun,
            $bulan,
            1
        )->startOfDay();

        $akhirBulan = $awalBulan
            ->copy()
            ->endOfMonth();

        // ==========================================
        // DAFTAR LOGBOOK
        // ==========================================

        $query = Logbook::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('user_id', $user->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id');

        if ($request->filled('status')) {

            $query->where(
                'status',
                $filter['status']
            );

        }

        if ($request->filled('tanggal')) {

            $query->whereDate(
                'tanggal',
                $filter['tanggal']
            );

        } elseif (
            $request->filled('bulan')
            || $request->filled('tahun')
        ) {

            $query->whereBetween('tanggal', [
                $awalBulan->toDateString(),
                $akhirBulan->toDateString(),
            ]);

        }

        $logbooks = $query
            ->paginate(10)
            ->withQueryString();

        // ==========================================
        // STATISTIK LOGBOOK MAHASISWA
        // ==========================================

        $total = Logbook::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('user_id', $user->id)
            ->count();

        $menunggu = Logbook::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('user_id', $user->id)
            ->where('status', 'menunggu')
            ->count();

        $ditinjau = Logbook::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('user_id', $user->id)
            ->where('status', 'ditinjau')
            ->count();

        // ==========================================
        // TAMPILKAN DETAIL MAHASISWA
        // ==========================================

        return view('admin.logbook.show', [

            'mahasiswa' => $user,

            'pengajuan' => $pengajuan,

            'logbooks' => $logbooks,

            'total' => $total,

            'menunggu' => $menunggu,

            'ditinjau' => $ditinjau,

            'bulan' => $bulan,

            'tahun' => $tahun,

            'tanggalDipilih' => $filter['tanggal'] ?? null,

            'awalBulan' => $awalBulan,

            'akhirBulan' => $akhirBulan,

            'presensiTerintegrasi' => false,

        ]);

    }

    // ==========================================
    // TINJAU LOGBOOK MAHASISWA
    // ==========================================

    public function tinjau(
        Request $request,
        Logbook $logbook
    ) {

        $data = $request->validate([

            'catatan_admin' => [
                'nullable',
                'string',
                'max:2000',
            ],

        ], [

            'catatan_admin.max' =>
                'Catatan Admin maksimal 2000 karakter.',

        ]);

        DB::transaction(function () use (
            $logbook,
            $data
        ) {

            $logbookAktual = Logbook::query()
                ->whereKey($logbook->id)
                ->lockForUpdate()
                ->firstOrFail();

            $pengajuan = Pengajuan::query()
                ->whereKey($logbookAktual->pengajuan_id)
                ->firstOrFail();

            // Validasi kepemilikan Logbook.

            abort_unless(

                $pengajuan->user_id !== null
                && $logbookAktual->user_id !== null
                && (int) $pengajuan->user_id ===
                    (int) $logbookAktual->user_id,

                403,

                'Logbook tidak sesuai dengan pemilik pengajuan.'

            );

            // Validasi status pengajuan.

            abort_unless(

                $pengajuan->status === 'diterima',

                403,

                'Pengajuan magang belum diterima.'

            );

            // Mekanisme tinjauan lama dipertahankan
            // sampai integrasi Approved dan Reject.

            $logbookAktual->update([

                'status' => 'ditinjau',

                'catatan_admin' =>
                    $data['catatan_admin'] ?? null,

                'ditinjau_at' => now(),

            ]);

        }, 3);

        return back()->with(

            'success',

            'Logbook mahasiswa berhasil ditinjau.'

        );

    }
}