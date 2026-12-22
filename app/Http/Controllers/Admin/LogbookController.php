<?php

namespace App\Http\Controllers\Admin;

use App\Support\Notif;
use App\Http\Controllers\Controller;
use App\Models\Divisi;
use App\Models\Logbook;
use App\Models\Pengajuan;
use App\Models\TimKerja;
use App\Models\User;
use App\Services\PresensiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Monitoring Logbook.
 *
 * Logbook tidak memerlukan persetujuan: setiap kiriman mahasiswa langsung
 * berstatus "disetujui". Admin dapat menolak (wajib alasan), menyetujui kembali,
 * atau menghapus kegiatan yang tidak sesuai. Kehadiran dibaca dari aplikasi
 * Presensi sehingga hari tanpa logbook tetap terlihat sebagai hadir, izin,
 * sakit, atau tidak masuk.
 */
class LogbookController extends Controller
{
    public const DAFTAR_BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function __construct(private PresensiService $presensi)
    {
    }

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
            'tampilan' => 'nullable|in:logbook,presensi',
        ]);

        // Tab Presensi dihapus: rekap H/I/S/A kini tampil di kolom akhir tampilan Logbook.
        $tampilan = 'logbook';
        $bulan = (int) ($filter['bulan'] ?? now()->month);
        $tahun = (int) ($filter['tahun'] ?? now()->year);
        $awalBulan = Carbon::create($tahun, $bulan, 1)->startOfDay();
        $akhirBulan = $awalBulan->copy()->endOfMonth();
        $tanggalAwal = $awalBulan->toDateString();
        $tanggalAkhir = $akhirBulan->toDateString();
        $hariIni = now()->toDateString();

        $tanggalKalender = [];
        $libur = $this->presensi->hariLibur($tanggalAwal, $tanggalAkhir);

        for ($tgl = $awalBulan->copy(); $tgl->lte($akhirBulan); $tgl->addDay()) {
            $tanggalKalender[] = [
                'tanggal' => $tgl->toDateString(),
                'angka' => $tgl->day,
                'hari' => $tgl->locale('id')->translatedFormat('D'),
                'libur' => $tgl->isWeekend() || isset($libur[$tgl->toDateString()]),
                'nama_libur' => $libur[$tgl->toDateString()] ?? null,
                'hari_ini' => $tgl->toDateString() === $hariIni,
                'mendatang' => $tgl->toDateString() > $hariIni,
                'label' => $tgl->locale('id')->translatedFormat('l, d F Y'),
            ];
        }

        $query = Pengajuan::query()
            ->with(['user.mahasiswa', 'divisi', 'timKerja', 'pembimbingRef'])
            ->where('status', 'diterima')
            ->whereHas('user')
            ->latest('id');

        if ($request->filled('q')) {
            $keyword = trim($filter['q']);

            $query->where(function ($builder) use ($keyword) {
                $builder->whereHas('user', function ($user) use ($keyword) {
                    $user->where(function ($u) use ($keyword) {
                        $u->whereLike('name', "%{$keyword}%")
                            ->orWhereLike('email', "%{$keyword}%")
                            ->orWhereHas('mahasiswa', function ($mhs) use ($keyword) {
                                $mhs->whereLike('nama', "%{$keyword}%")
                                    ->orWhereLike('nim', "%{$keyword}%")
                                    ->orWhereLike('perguruan_tinggi', "%{$keyword}%")
                                    ->orWhereLike('program_studi', "%{$keyword}%");
                            });
                    });
                })
                    ->orWhereHas('timKerja', fn ($tim) => $tim->whereLike('nama', "%{$keyword}%"))
                    ->orWhereHas('pembimbingRef', fn ($pb) => $pb->whereLike('nama', "%{$keyword}%"));
            });
        }

        if ($request->filled('tim_kerja_id')) {
            $query->where('tim_kerja_id', $filter['tim_kerja_id']);
        }

        if ($request->filled('divisi_id')) {
            $query->where('divisi_id', $filter['divisi_id']);
        }

        if ($request->filled('pelaksanaan')) {
            $query->where('status_pelaksanaan', $filter['pelaksanaan']);
        }

        $pengisian = $filter['pengisian'] ?? null;
        $adaLogbookBulanIni = fn ($logbook) => $logbook->dalamRentang($tanggalAwal, $tanggalAkhir);

        if ($pengisian === 'sudah') {
            $query->whereHas('logbooks', $adaLogbookBulanIni);
        } elseif ($pengisian === 'belum') {
            $query->whereDoesntHave('logbooks', $adaLogbookBulanIni);
        }

        $daftar = $query->paginate(10)->withQueryString();
        $halaman = $daftar->getCollection();

        // Logbook bulan ini, dipetakan ke setiap tanggal yang dicakupnya.
        $logbookBulanan = Logbook::query()
            ->whereIn('pengajuan_id', $halaman->pluck('id'))
            ->dalamRentang($tanggalAwal, $tanggalAkhir)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $logbookPerTanggal = [];

        foreach ($logbookBulanan as $logbook) {
            $data = $logbook->untukKalender() + [
                'url_setujui' => route('admin.logbook.setujui', $logbook),
                'url_tolak' => route('admin.logbook.tolak', $logbook),
                'url_hapus' => route('admin.logbook.hapus', $logbook),
            ];
            $daftarTanggal = $logbook->daftarTanggal();
            $data['jumlah_hari'] = count($daftarTanggal);

            foreach ($daftarTanggal as $ke => $tanggal) {
                $logbookPerTanggal[$logbook->pengajuan_id][$tanggal][] = $data + ['hari_ke' => $ke + 1];
            }
        }

        // Rekap presensi seluruh mahasiswa di halaman ini dalam satu kueri.
        $rekap = $this->presensi->rekap($halaman->pluck('user_id')->all(), $tanggalAwal, $tanggalAkhir);
        $presensiTersedia = $rekap !== null;

        $matriks = [];
        $ringkasan = [];

        foreach ($halaman as $pengajuan) {
            [$batasAwal, $batasAkhir] = $this->periodeBerjalan($pengajuan);
            $hitung = ['logbook' => 0, 'ditolak' => 0, 'hadir' => 0, 'izin' => 0, 'sakit' => 0, 'tidak_hadir' => 0];
            $sudahDihitung = [];

            foreach ($tanggalKalender as $tgl) {
                $tanggal = $tgl['tanggal'];
                $diPeriode = $batasAwal && $tanggal >= $batasAwal && (!$batasAkhir || $tanggal <= $batasAkhir);
                $info = $rekap[$pengajuan->user_id][$tanggal] ?? null;
                $presensi = PresensiService::klasifikasi($info, $tanggal, $hariIni, $diPeriode, $presensiTersedia, $tgl['nama_libur']) + [
                    'jam_masuk' => $info['jam_masuk'] ?? null,
                    'jam_pulang' => $info['jam_pulang'] ?? null,
                    'keterangan' => $info['keterangan'] ?? null,
                ];
                // Satu tanggal bisa berisi beberapa kegiatan.
                $entries = $logbookPerTanggal[$pengajuan->id][$tanggal] ?? [];
                $aktif = array_values(array_filter($entries, fn ($e) => $e['status'] !== Logbook::DITOLAK));
                $entry = $aktif[0] ?? $entries[0] ?? null;

                if (isset($hitung[$presensi['kode']])) {
                    $hitung[$presensi['kode']]++;
                }

                foreach ($entries as $e) {
                    if (!isset($sudahDihitung[$e['id']])) {
                        $sudahDihitung[$e['id']] = true;
                        $hitung[$e['status'] === Logbook::DITOLAK ? 'ditolak' : 'logbook']++;
                    }
                }

                $matriks[$pengajuan->id][$tanggal] = [
                    'presensi' => $presensi,
                    'entry' => $entry,
                    'entries' => $entries,
                ] + $this->selLogbook($entry, $presensi, $tgl, $diPeriode);
            }

            $ringkasan[$pengajuan->id] = $hitung;
        }

        $statistikLogbook = Logbook::query()
            ->whereHas('pengajuan', fn ($q) => $q->where('status', 'diterima'))
            ->dalamRentang($tanggalAwal, $tanggalAkhir)
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) AS jumlah_ditolak")
            ->first();

        $total = (int) ($statistikLogbook->total ?? 0);
        $ditolak = (int) ($statistikLogbook->jumlah_ditolak ?? 0);

        $statistik = [
            'mahasiswa' => Pengajuan::query()->where('status', 'diterima')->whereHas('user')->distinct()->count('user_id'),
            'mahasiswa_aktif' => Pengajuan::query()->where('status', 'diterima')->where('status_pelaksanaan', 'berlangsung')->whereHas('user')->distinct()->count('user_id'),
            'total' => $total,
            'disetujui' => $total - $ditolak,
            'ditolak' => $ditolak,
        ];

        return view('admin.logbook.index', [
            'daftar' => $daftar,
            'statistik' => $statistik,
            'timKerjas' => TimKerja::orderBy('nama')->get(),
            'divisis' => Divisi::orderBy('nama')->get(),
            'bulan' => $bulan,
            'tahun' => $tahun,
            'daftarBulan' => self::DAFTAR_BULAN,
            'awalBulan' => $awalBulan,
            'akhirBulan' => $akhirBulan,
            'tanggalKalender' => $tanggalKalender,
            'matriks' => $matriks,
            'ringkasan' => $ringkasan,
            'hariIni' => $hariIni,
            'tampilan' => $tampilan,
            'presensiTersedia' => $presensiTersedia,
        ]);
    }

    public function show(Request $request, User $user)
    {
        $filter = $request->validate([
            'status' => 'nullable|in:disetujui,ditolak',
            'tanggal' => 'nullable|date_format:Y-m-d',
            'bulan' => 'nullable|integer|min:1|max:12',
            'tahun' => 'nullable|integer|min:2000|max:2100',
            'pengajuan_id' => 'nullable|integer|exists:pengajuans,id',
        ]);

        $user->loadMissing('mahasiswa');

        $pengajuan = Pengajuan::query()
            ->with(['divisi', 'timKerja', 'pembimbingRef'])
            ->where('user_id', $user->id)
            ->where('status', 'diterima')
            ->when($request->filled('pengajuan_id'), fn ($q) => $q->whereKey($filter['pengajuan_id']))
            ->latest('id')
            ->firstOrFail();

        $bulan = (int) ($filter['bulan'] ?? now()->month);
        $tahun = (int) ($filter['tahun'] ?? now()->year);
        $awalBulan = Carbon::create($tahun, $bulan, 1)->startOfDay();
        $akhirBulan = $awalBulan->copy()->endOfMonth();
        $hanyaBulan = $request->filled('bulan') || $request->filled('tahun');

        $query = Logbook::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('user_id', $user->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $filter['status']);
        }

        if ($request->filled('tanggal')) {
            $query->dalamRentang($filter['tanggal'], $filter['tanggal']);
        } elseif ($hanyaBulan) {
            $query->dalamRentang($awalBulan->toDateString(), $akhirBulan->toDateString());
        }

        $logbooks = $query->paginate(10)->withQueryString();

        // Kehadiran pada tanggal setiap logbook di halaman ini.
        $presensiLogbook = [];
        $halaman = $logbooks->getCollection();

        if ($halaman->isNotEmpty()) {
            $rekapEntri = $this->presensi->rekap(
                [$user->id],
                $halaman->min(fn ($l) => $l->tanggal->toDateString()),
                $halaman->max(fn ($l) => $l->tanggal_akhir->toDateString())
            );

            $liburEntri = $this->presensi->hariLibur(
                $halaman->min(fn ($l) => $l->tanggal->toDateString()),
                $halaman->max(fn ($l) => $l->tanggal_akhir->toDateString())
            );

            foreach ($halaman as $logbook) {
                $presensiLogbook[$logbook->id] = $rekapEntri === null
                    ? null
                    : collect($logbook->daftarTanggal())
                        ->map(fn ($t) => ['tanggal' => $t] + ($rekapEntri[$user->id][$t]
                            ?? ['status' => isset($liburEntri[$t]) || Carbon::parse($t)->isWeekend() ? 'libur' : 'tidak_hadir']))
                        ->all();
            }
        }

        // Ringkasan kehadiran bulan terpilih.
        [$batasAwal, $batasAkhir] = $this->periodeBerjalan($pengajuan);
        $rekapBulan = $this->presensi->rekap([$user->id], $awalBulan->toDateString(), $akhirBulan->toDateString());
        $kehadiran = null;

        if ($rekapBulan !== null) {
            $kehadiran = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'tidak_hadir' => 0];
            $hariIni = now()->toDateString();
            $libur = $this->presensi->hariLibur($awalBulan->toDateString(), $akhirBulan->toDateString());

            for ($tgl = $awalBulan->copy(); $tgl->lte($akhirBulan); $tgl->addDay()) {
                $t = $tgl->toDateString();
                $diPeriode = $batasAwal && $t >= $batasAwal && (!$batasAkhir || $t <= $batasAkhir);
                $kode = PresensiService::klasifikasi($rekapBulan[$user->id][$t] ?? null, $t, $hariIni, $diPeriode, true, $libur[$t] ?? null)['kode'];

                if (isset($kehadiran[$kode])) {
                    $kehadiran[$kode]++;
                }
            }
        }

        $hitung = Logbook::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('user_id', $user->id)
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) AS jumlah_ditolak")
            ->first();

        $total = (int) ($hitung->total ?? 0);
        $ditolak = (int) ($hitung->jumlah_ditolak ?? 0);

        return view('admin.logbook.show', [
            'mahasiswa' => $user,
            'pengajuan' => $pengajuan,
            'logbooks' => $logbooks,
            'total' => $total,
            'disetujui' => $total - $ditolak,
            'ditolak' => $ditolak,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'daftarBulan' => self::DAFTAR_BULAN,
            'tanggalDipilih' => $filter['tanggal'] ?? null,
            'awalBulan' => $awalBulan,
            'akhirBulan' => $akhirBulan,
            'presensiLogbook' => $presensiLogbook,
            'kehadiran' => $kehadiran,
        ]);
    }

    /**
     * Terima (kembali) logbook yang sebelumnya ditolak.
     */
    public function setujui(Logbook $logbook)
    {
        $this->ubahStatus($logbook, Logbook::DISETUJUI, null);
        Notif::mahasiswa(
            $logbook->user_id,
            'Logbook Diterima',
            'Logbook ' . $logbook->rentang_label . ' telah diterima oleh Admin.',
            Notif::rute('mahasiswa.logbook'),
            'success'
        );

        return back()->with('success', 'Logbook ' . $logbook->rentang_label . ' diterima.');
    }

    /**
     * Tolak logbook yang tidak sesuai. Alasan wajib agar mahasiswa tahu yang harus diperbaiki.
     */
    public function tolak(Request $request, Logbook $logbook)
    {
        $data = $request->validate([
            'catatan_admin' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'catatan_admin.required' => 'Tuliskan alasan penolakan untuk mahasiswa.',
            'catatan_admin.min' => 'Alasan penolakan minimal 5 karakter.',
            'catatan_admin.max' => 'Alasan penolakan maksimal 2000 karakter.',
        ]);

        $this->ubahStatus($logbook, Logbook::DITOLAK, trim($data['catatan_admin']));
        Notif::mahasiswa(
            $logbook->user_id,
            'Logbook Ditolak',
            'Logbook ' . $logbook->rentang_label . ' ditolak. Alasan: ' . trim($data['catatan_admin'])
                . ' Silakan isi ulang tanggal tersebut.',
            Notif::rute('mahasiswa.logbook'),
            'danger'
        );

        return back()->with('success', 'Logbook ' . $logbook->rentang_label . ' ditolak. Mahasiswa dapat mengisi ulang tanggal tersebut.');
    }

    /**
     * Hapus logbook palsu/asal-asalan sepenuhnya.
     */
    public function hapus(Logbook $logbook)
    {
        $label = $logbook->rentang_label;
        $this->pastikanMilikPengajuanDiterima($logbook);
        $logbook->delete();

        return back()->with('success', 'Logbook ' . $label . ' telah dihapus.');
    }

    private function ubahStatus(Logbook $logbook, string $status, ?string $catatan): void
    {
        DB::transaction(function () use ($logbook, $status, $catatan) {
            $aktual = Logbook::query()->whereKey($logbook->id)->lockForUpdate()->firstOrFail();
            $this->pastikanMilikPengajuanDiterima($aktual);

            $aktual->update([
                'status' => $status,
                'catatan_admin' => $catatan,
                'ditinjau_at' => now(),
            ]);
        }, 3);
    }

    private function pastikanMilikPengajuanDiterima(Logbook $logbook): void
    {
        $pengajuan = Pengajuan::query()->whereKey($logbook->pengajuan_id)->firstOrFail();

        abort_unless(
            $pengajuan->user_id !== null && (int) $pengajuan->user_id === (int) $logbook->user_id,
            403,
            'Logbook tidak sesuai dengan pemilik pengajuan.'
        );

        abort_unless($pengajuan->status === 'diterima', 403, 'Pengajuan magang belum diterima.');
    }

    /**
     * Masa magang yang sudah berjalan: dimulai dari tanggal mulai aktual (diisi Admin
     * saat menandai magang dimulai) sampai tanggal selesai aktual/rencana.
     *
     * @return array{0:?string, 1:?string}
     */
    private function periodeBerjalan(Pengajuan $pengajuan): array
    {
        $mulai = $pengajuan->tanggal_mulai_aktual;
        $selesai = $pengajuan->tanggal_selesai_aktual ?: $pengajuan->periode_selesai;

        return [
            $mulai ? Carbon::parse($mulai)->toDateString() : null,
            $selesai ? Carbon::parse($selesai)->toDateString() : null,
        ];
    }

    /**
     * Kelas dan ikon sel untuk tampilan Logbook (gabungan logbook + presensi).
     *
     * @return array{kelas:string, label:string, ikon:string, huruf:string}
     */
    private function selLogbook(?array $entry, array $presensi, array $tgl, bool $diPeriode): array
    {
        if ($entry) {
            return $entry['status'] === Logbook::DITOLAK
                ? ['kelas' => 'ml-rejected', 'label' => 'Logbook ditolak', 'ikon' => 'bi-x-lg', 'huruf' => '']
                : ['kelas' => 'ml-done', 'label' => 'Hadir · logbook disetujui', 'ikon' => '', 'huruf' => 'H'];
        }

        return match ($presensi['kode']) {
            'izin' => ['kelas' => 'ml-izin', 'label' => 'Izin', 'ikon' => '', 'huruf' => 'I'],
            'sakit' => ['kelas' => 'ml-sakit', 'label' => 'Sakit', 'ikon' => '', 'huruf' => 'S'],
            'tidak_hadir' => ['kelas' => 'ml-absent', 'label' => 'Tidak masuk (tanpa izin/sakit)', 'ikon' => '', 'huruf' => 'A'],
            'hadir' => ['kelas' => 'ml-present', 'label' => 'Hadir, belum mengisi logbook', 'ikon' => '', 'huruf' => 'H'],
            'belum_absen' => ['kelas' => 'ml-empty', 'label' => 'Belum absen hari ini', 'ikon' => 'bi-hourglass', 'huruf' => ''],
            'libur' => ['kelas' => 'ml-holiday', 'label' => $presensi['label'], 'ikon' => 'bi-dash', 'huruf' => ''],
            'mendatang' => ['kelas' => 'ml-future', 'label' => 'Tanggal mendatang', 'ikon' => 'bi-dash', 'huruf' => ''],
            'luar' => ['kelas' => 'ml-outside', 'label' => 'Di luar pelaksanaan', 'ikon' => 'bi-dash', 'huruf' => ''],
            default => ['kelas' => 'ml-empty', 'label' => 'Belum mengisi logbook', 'ikon' => 'bi-dash-lg', 'huruf' => ''],
        };
    }
}
