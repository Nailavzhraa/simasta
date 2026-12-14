<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Logbook;
use App\Models\Pengajuan;
use App\Services\PresensiService;
use App\Support\Tautan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LogbookController extends Controller
{
    /** Rentang terpanjang satu entri logbook (kegiatan multi-hari). */
    public const MAKS_HARI_RENTANG = 31;

    /** Warna bar kegiatan (palet BPS biru, hijau, oranye + tosca, ungu). */
    public const WARNA_ENTRI = ['biru', 'hijau', 'oranye', 'tosca', 'ungu'];

    /** Batas kegiatan aktif (tidak ditolak) pada satu tanggal. */
    public const MAKS_PER_HARI = 5;

    public function __construct(private PresensiService $presensi)
    {
    }

    /**
     * Kalender bulanan dan riwayat logbook mahasiswa.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $pengajuan = $user->pengajuanDiterima() ?? abort(404);
        $pengajuan->loadMissing(['timKerja', 'divisi', 'pembimbingRef']);

        $bulan = (string) $request->query('bulan', now()->format('Y-m'));

        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
            $bulan = now()->format('Y-m');
        }

        $awalBulan = Carbon::createFromFormat('!Y-m-d', $bulan . '-01');
        [$awalGrid, $akhirGrid] = self::batasGrid($awalBulan);

        $entri = Logbook::query()
            ->where('user_id', $user->id)
            ->where('pengajuan_id', $pengajuan->id)
            ->dalamRentang($awalGrid->toDateString(), $akhirGrid->toDateString())
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $rekap = $this->presensi->rekap([$user->id], $awalGrid->toDateString(), $akhirGrid->toDateString());
        $presensiTersedia = $rekap !== null;

        $kalender = self::susunKalender(
            $pengajuan,
            $awalBulan,
            $entri,
            $rekap[$user->id] ?? [],
            $presensiTersedia,
            $this->presensi->hariLibur($awalGrid->toDateString(), $akhirGrid->toDateString())
        );

        // Kegiatan yang belum selesai: bisa dipilih untuk dilanjutkan tanpa mengetik ulang.
        $kegiatanBerjalan = Logbook::query()
            ->where('user_id', $user->id)
            ->where('pengajuan_id', $pengajuan->id)
            ->where('berlanjut', true)
            ->where('status', '!=', Logbook::DITOLAK)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Logbook $l) => [
                'id' => $l->id,
                'kegiatan' => $l->kegiatan,
                'link_bukti' => $l->link_bukti,
                'akhir' => $l->tanggal_akhir->toDateString(),
                'rentang' => $l->rentang_label,
            ]);

        $logbooks = Logbook::query()
            ->where('user_id', $user->id)
            ->where('pengajuan_id', $pengajuan->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $counts = Logbook::query()
            ->where('user_id', $user->id)
            ->where('pengajuan_id', $pengajuan->id)
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) AS ditolak")
            ->first();

        $total = (int) ($counts->total ?? 0);
        $ditolak = (int) ($counts->ditolak ?? 0);

        $hariHadirBulanIni = collect($rekap[$user->id] ?? [])
            ->filter(fn ($info, $tgl) => $info['status'] === 'hadir' && str_starts_with($tgl, $bulan))
            ->count();

        $statistik = [
            'total' => $total,
            'disetujui' => $total - $ditolak,
            'ditolak' => $ditolak,
            'hadir' => $presensiTersedia ? $hariHadirBulanIni : null,
        ];

        return view('mahasiswa.logbook', [
            'pengajuan' => $pengajuan,
            'logbooks' => $logbooks,
            'kegiatanBerjalan' => $kegiatanBerjalan,
            'statistik' => $statistik,
            'kalender' => $kalender,
            'awalBulan' => $awalBulan,
            'presensiTersedia' => $presensiTersedia,
            'wajibAbsen' => PresensiService::wajibAbsen(),
        ]);
    }

    /**
     * Laporan logbook: ?format=docx mengunduh berkas Word; selain itu data JSON
     * yang dipakai halaman logbook untuk membuat PDF di browser.
     */
    public function laporan(Request $request)
    {
        $user = auth()->user();
        $pengajuan = $user->pengajuanDiterima() ?? abort(404);
        $data = \App\Support\LaporanLogbook::data($user, $pengajuan);

        if ($request->query('format') === 'docx') {
            return response()->download(\App\Support\LaporanLogbook::docx($data), $data['nama_file'] . '.docx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ])->deleteFileAfterSend();
        }

        return response()->json($data);
    }

    /**
     * Simpan aktivitas dari popup kalender (satu hari atau rentang beberapa hari).
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        $pengajuan = $user->pengajuanDiterima() ?? abort(404);

        if ($pengajuan->status_pelaksanaan === 'belum_mulai') {
            return back()->withErrors([
                'tanggal' => 'Logbook dapat diisi setelah Admin menandai magang kamu sudah dimulai.',
            ]);
        }

        [$batasAwal, $batasAkhir] = self::periode($pengajuan);

        $aturanTanggal = ['required', 'date_format:Y-m-d', 'before_or_equal:today'];
        $aturanSelesai = ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal', 'before_or_equal:today'];

        if ($batasAwal) {
            $aturanTanggal[] = 'after_or_equal:' . $batasAwal;
        }

        if ($batasAkhir) {
            $aturanTanggal[] = 'before_or_equal:' . $batasAkhir;
            $aturanSelesai[] = 'before_or_equal:' . $batasAkhir;
        }

        $data = $request->validate([
            'tanggal' => $aturanTanggal,
            'tanggal_selesai' => $aturanSelesai,
            'kegiatan' => ['required', 'string', 'min:5', 'max:5000'],
            'capaian' => ['required', 'string', 'min:5', 'max:3000'],
            'ganti_id' => ['nullable', 'integer'],
            'lanjutan_dari' => ['nullable', 'integer'],
            'berlanjut' => ['nullable', 'boolean'],
            'link_bukti' => ['required', 'string', 'max:2048', Tautan::aturan('Tautan bukti kegiatan harus berupa alamat web yang valid (diawali http:// atau https://).')],
        ], [
            'tanggal.required' => 'Tanggal kegiatan wajib dipilih.',
            'tanggal.date_format' => 'Format tanggal tidak valid.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh melewati hari ini atau akhir masa magang.',
            'tanggal.after_or_equal' => 'Tanggal tidak boleh sebelum masa magang dimulai.',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.date_format' => 'Format tanggal selesai tidak valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'tanggal_selesai.before_or_equal' => 'Tanggal selesai tidak boleh melewati hari ini atau akhir masa magang.',
            'kegiatan.required' => 'Deskripsi aktivitas wajib diisi.',
            'kegiatan.min' => 'Deskripsi aktivitas minimal 5 karakter.',
            'kegiatan.max' => 'Deskripsi aktivitas maksimal 5000 karakter.',
            'capaian.required' => 'Capaian wajib diisi.',
            'capaian.min' => 'Capaian minimal 5 karakter.',
            'capaian.max' => 'Capaian maksimal 3000 karakter.',
            'link_bukti.required' => 'Tautan bukti kegiatan wajib diisi.',
            'link_bukti.max' => 'Tautan bukti kegiatan terlalu panjang.',
        ]);

        $mulai = $data['tanggal'];
        $selesai = $data['tanggal_selesai'] ?? null;

        if ($selesai === $mulai) {
            $selesai = null;
        }

        $akhirRentang = $selesai ?? $mulai;

        if (Carbon::parse($mulai)->diffInDays(Carbon::parse($akhirRentang)) + 1 > self::MAKS_HARI_RENTANG) {
            throw ValidationException::withMessages([
                'tanggal_selesai' => 'Satu kegiatan paling lama mencakup ' . self::MAKS_HARI_RENTANG . ' hari.',
            ]);
        }

        // Cek presensi di luar transaksi: kegagalan query pada PostgreSQL
        // membatalkan seluruh transaksi yang sedang berjalan.
        $this->pastikanSudahAbsen($user->id, $mulai, $akhirRentang);

        $diganti = DB::transaction(function () use ($user, $pengajuan, $data, $mulai, $selesai, $akhirRentang) {
            // Kunci baris akun agar dua kiriman bersamaan tidak lolos cek bentrok.
            DB::table('users')->where('id', $user->id)->lockForUpdate()->firstOrFail();

            // Satu hari boleh berisi beberapa kegiatan, dibatasi agar tidak asal-asalan.
            $aktif = Logbook::query()
                ->where('user_id', $user->id)
                ->where('pengajuan_id', $pengajuan->id)
                ->where('status', '!=', Logbook::DITOLAK)
                ->dalamRentang($mulai, $akhirRentang)
                ->get();

            for ($tgl = Carbon::parse($mulai); $tgl->lte(Carbon::parse($akhirRentang)); $tgl->addDay()) {
                $iso = $tgl->toDateString();
                $jumlah = $aktif->filter(fn (Logbook $l) => in_array($iso, $l->daftarTanggal(), true))->count();

                if ($jumlah >= self::MAKS_PER_HARI) {
                    throw ValidationException::withMessages([
                        'tanggal' => 'Tanggal ' . $tgl->translatedFormat('d M Y') . ' sudah berisi '
                            . self::MAKS_PER_HARI . ' kegiatan. Gabungkan kegiatan atau pilih tanggal lain.',
                    ]);
                }
            }

            // "Isi ulang" logbook yang ditolak Admin: entri lama diganti isian baru.
            $diganti = 0;
            $rangkaianLama = null;

            if (!empty($data['ganti_id'])) {
                $lama = Logbook::query()
                    ->whereKey($data['ganti_id'])
                    ->where('user_id', $user->id)
                    ->where('pengajuan_id', $pengajuan->id)
                    ->where('status', Logbook::DITOLAK)
                    ->first();

                if ($lama) {
                    // Isian ulang tetap bagian dari rangkaian kegiatan yang sama.
                    $rangkaianLama = $lama->lanjutan_dari;
                    $diganti = (int) $lama->delete();
                }
            }

            // Melanjutkan kegiatan yang belum selesai dari hari sebelumnya.
            $rangkaian = $rangkaianLama;

            if (!empty($data['lanjutan_dari'])) {
                $induk = Logbook::query()
                    ->whereKey($data['lanjutan_dari'])
                    ->where('user_id', $user->id)
                    ->where('pengajuan_id', $pengajuan->id)
                    ->where('berlanjut', true)
                    ->where('status', '!=', Logbook::DITOLAK)
                    ->lockForUpdate()
                    ->first();

                if (!$induk || $induk->tanggal_akhir->toDateString() >= $mulai) {
                    throw ValidationException::withMessages([
                        'lanjutan_dari' => 'Kegiatan yang dipilih tidak dapat dilanjutkan pada tanggal ini. Pilih kegiatan lain atau isi sebagai kegiatan baru.',
                    ]);
                }

                $rangkaian = $induk->rangkaian_id;
                // Hanya isian terakhir yang tampil di daftar "belum selesai".
                $induk->update(['berlanjut' => false]);
            }

            Logbook::create([
                'user_id' => $user->id,
                'pengajuan_id' => $pengajuan->id,
                'tanggal' => $mulai,
                'tanggal_selesai' => $selesai,
                'kegiatan' => trim($data['kegiatan']),
                'capaian' => trim($data['capaian']),
                'link_bukti' => $data['link_bukti'],
                'berlanjut' => (bool) ($data['berlanjut'] ?? false),
                'lanjutan_dari' => $rangkaian,
                'pembelajaran' => null,
                'kendala' => null,
                'status' => Logbook::DISETUJUI,
                'catatan_admin' => null,
                'ditinjau_at' => null,
            ]);

            return $diganti;
        }, 3);

        $label = Carbon::parse($mulai)->translatedFormat('d F Y')
            . ($selesai ? ' – ' . Carbon::parse($selesai)->translatedFormat('d F Y') : '');

        return redirect()
            ->route('mahasiswa.logbook', ['bulan' => Carbon::parse($mulai)->format('Y-m')])
            ->with('tanggal_tersimpan', $mulai)
            ->with('success', 'Logbook ' . $label . ' berhasil disimpan.'
                . ($diganti ? ' Logbook yang sebelumnya ditolak sudah diganti.' : ''));
    }

    /**
     * Logbook hanya dapat diisi untuk hari ketika mahasiswa absen masuk.
     * Pada rentang multi-hari, setiap hari kerja (Senin–Jumat) harus hadir;
     * Sabtu/Minggu dan tanggal merah di tengah rentang boleh tanpa absen.
     */
    private function pastikanSudahAbsen(int $userId, string $mulai, string $akhir): void
    {
        if (!PresensiService::wajibAbsen()) {
            return;
        }

        $rekap = $this->presensi->rekap([$userId], $mulai, $akhir);

        if ($rekap === null) {
            throw ValidationException::withMessages([
                'tanggal' => 'Data presensi tidak dapat dibaca saat ini sehingga logbook belum bisa disimpan. Coba lagi nanti atau hubungi Admin.',
            ]);
        }

        $hariUser = $rekap[$userId] ?? [];
        $libur = $this->presensi->hariLibur($mulai, $akhir);
        $tanpaAbsen = [];

        for ($tgl = Carbon::parse($mulai); $tgl->lte(Carbon::parse($akhir)); $tgl->addDay()) {
            $iso = $tgl->toDateString();
            $hadir = ($hariUser[$iso]['status'] ?? null) === 'hadir';
            $wajib = $iso === $mulai || !($tgl->isWeekend() || isset($libur[$iso]));

            if ($wajib && !$hadir) {
                $tanpaAbsen[] = $tgl->translatedFormat('d M');
            }
        }

        if ($tanpaAbsen) {
            throw ValidationException::withMessages([
                'tanggal' => 'Logbook terbuka setelah kamu absen masuk di aplikasi Presensi. '
                    . 'Belum ada absen masuk pada: ' . implode(', ', $tanpaAbsen) . '.',
            ]);
        }
    }

    /**
     * @return array{0:?string, 1:?string} tanggal awal dan akhir magang (Y-m-d)
     */
    public static function periode(Pengajuan $pengajuan): array
    {
        $awal = $pengajuan->tanggal_mulai_aktual ?: $pengajuan->periode_mulai;
        $akhir = $pengajuan->tanggal_selesai_aktual ?: $pengajuan->periode_selesai;

        return [
            $awal ? Carbon::parse($awal)->toDateString() : null,
            $akhir ? Carbon::parse($akhir)->toDateString() : null,
        ];
    }

    /**
     * @return array{0:Carbon, 1:Carbon} Minggu pertama dan Sabtu terakhir yang tampil di grid bulan
     */
    public static function batasGrid(Carbon $awalBulan): array
    {
        return [
            $awalBulan->copy()->startOfWeek(Carbon::SUNDAY),
            $awalBulan->copy()->endOfMonth()->endOfWeek(Carbon::SATURDAY),
        ];
    }

    /**
     * Bar kegiatan per minggu, seperti kalender: satu kegiatan beberapa hari menjadi
     * satu bar memanjang. Bar yang bertumpuk ditempatkan pada jalur (baris) berbeda.
     *
     * @param  array<int, array<int, array>>  $kalender  hasil susunKalender()
     * @return array<int, array{bar: array<int, array>, jalur: int}>
     */
    public static function barMingguan(array $kalender): array
    {
        $hasil = [];

        foreach ($kalender as $m => $hari) {
            $segmen = [];

            foreach ($hari as $kolom => $h) {
                foreach ($h['logbooks'] as $lb) {
                    if (isset($segmen[$lb['id']])) {
                        $segmen[$lb['id']]['lebar']++;
                        continue;
                    }

                    $segmen[$lb['id']] = [
                        'logbook' => $lb,
                        'kolom' => $kolom + 1,
                        'lebar' => 1,
                        'tanggal' => $h['tanggal'],
                        // Ujung bulat hanya pada hari pertama/terakhir kegiatan.
                        'awal' => $h['tanggal'] === $lb['tanggal'],
                        'judul' => true,
                    ];
                }
            }

            // Kegiatan yang dilanjutkan: bar disambung, termasuk melewati Sabtu/Minggu.
            foreach ($segmen as &$sg) {
                $lb = $sg['logbook'];
                $akhirKolom = $sg['kolom'] + $sg['lebar'] - 1;

                if (($lb['sambung_ke'] ?? false) && $hari[$akhirKolom - 1]['tanggal'] === ($lb['tanggal_selesai'] ?? $lb['tanggal'])) {
                    while ($akhirKolom < 7 && ($hari[$akhirKolom]['akhir_pekan'] || $hari[$akhirKolom]['libur'])) {
                        $akhirKolom++;
                        $sg['lebar']++;
                    }
                    $sg['sambung_kanan'] = true;
                }

                if (($lb['sambung_dari'] ?? false) && $sg['awal']) {
                    while ($sg['kolom'] > 1 && ($hari[$sg['kolom'] - 2]['akhir_pekan'] || $hari[$sg['kolom'] - 2]['libur'])) {
                        $sg['kolom']--;
                        $sg['lebar']++;
                    }
                    $sg['awal'] = false;
                    // Judul cukup sekali; di awal minggu baru ditulis lagi.
                    $sg['judul'] = $sg['kolom'] === 1;
                    $sg['sambung_kiri'] = $sg['kolom'] > 1;
                }
            }
            unset($sg);

            // Kegiatan lebih panjang dulu, lalu urut tanggal: susunan lebih rapi.
            $segmen = array_values($segmen);
            // Lanjutan diproses lebih dulu pada kolom yang sama agar mendapat jalur sambungannya.
            usort($segmen, fn ($a, $b) => [$a['kolom'], empty($a['sambung_kiri']) ? 1 : 0, -$a['lebar']]
                <=> [$b['kolom'], empty($b['sambung_kiri']) ? 1 : 0, -$b['lebar']]);

            $jalurAkhir = [];
            $jalurRangkaian = []; // rangkaian => [jalur, kolom akhir]

            foreach ($segmen as &$sg) {
                $akhirSegmen = $sg['kolom'] + $sg['lebar'] - 1;
                $sg['akhir'] = empty($sg['sambung_kanan'])
                    && $hari[$akhirSegmen - 1]['tanggal'] === ($sg['logbook']['tanggal_selesai'] ?? $sg['logbook']['tanggal']);
                $kunci = $sg['logbook']['rangkaian'] ?? null;

                $jalur = null;
                if (!empty($sg['sambung_kiri']) && isset($jalurRangkaian[$kunci])
                    && $jalurRangkaian[$kunci][1] === $sg['kolom'] - 1
                    && ($jalurAkhir[$jalurRangkaian[$kunci][0]] ?? 0) < $sg['kolom']) {
                    $jalur = $jalurRangkaian[$kunci][0];
                }

                if ($jalur === null) {
                    $jalur = 0;
                    while (isset($jalurAkhir[$jalur]) && $jalurAkhir[$jalur] >= $sg['kolom']) {
                        $jalur++;
                    }
                    // Bar lanjutan yang tidak sejalur ditampilkan biasa (berujung bulat).
                    if (!empty($sg['sambung_kiri'])) {
                        $sg['sambung_kiri'] = false;
                        $sg['awal'] = true;
                        $sg['judul'] = true;
                    }
                }

                $jalurAkhir[$jalur] = $akhirSegmen;
                $jalurRangkaian[$kunci] = [$jalur, $akhirSegmen];
                $sg['jalur'] = $jalur + 1;
            }
            unset($sg);

            $hasil[$m] = ['bar' => $segmen, 'jalur' => count($jalurAkhir)];
        }

        return $hasil;
    }

    /**
     * Pasangan isian berurutan dalam satu rangkaian kegiatan (kegiatan yang dilanjutkan)
     * yang hanya dipisah Sabtu/Minggu/tanggal merah atau tanpa jeda: di kalender barnya disambung.
     *
     * @return array{dari: array<int, true>, ke: array<int, true>}
     */
    private static function sambunganRangkaian(Collection $entri, array $libur = []): array
    {
        $hasil = ['dari' => [], 'ke' => []];

        $rangkaian = $entri
            ->reject(fn (Logbook $l) => $l->status === Logbook::DITOLAK)
            ->groupBy(fn (Logbook $l) => $l->rangkaian_id)
            ->filter(fn ($grup) => $grup->count() > 1);

        foreach ($rangkaian as $grup) {
            $urut = $grup->sortBy(fn (Logbook $l) => [$l->tanggal->toDateString(), $l->id])->values();

            for ($i = 1; $i < $urut->count(); $i++) {
                $a = $urut[$i - 1];
                $b = $urut[$i];
                $tgl = $a->tanggal_akhir->copy()->addDay();

                if ($b->tanggal->lte($a->tanggal_akhir)) {
                    continue;
                }

                // Hari di antara keduanya hanya Sabtu/Minggu/tanggal merah?
                while ($tgl->lt($b->tanggal) && ($tgl->isWeekend() || isset($libur[$tgl->toDateString()]))) {
                    $tgl->addDay();
                }

                if ($tgl->isSameDay($b->tanggal)) {
                    $hasil['ke'][$a->id] = true;
                    $hasil['dari'][$b->id] = true;
                }
            }
        }

        return $hasil;
    }

    /**
     * Susun grid kalender (minggu × 7 hari) beserta status presensi dan entri logbook.
     *
     * @param  Collection<int, Logbook>  $entri
     * @param  array<string, array>  $presensiHari  rekap presensi mahasiswa per tanggal
     * @param  array<string, string>  $libur  tanggal merah: tanggal => keterangan
     * @return array<int, array<int, array>>
     */
    public static function susunKalender(
        Pengajuan $pengajuan,
        Carbon $awalBulan,
        Collection $entri,
        array $presensiHari,
        bool $presensiTersedia,
        array $libur = []
    ): array {
        [$batasAwal, $batasAkhir] = self::periode($pengajuan);
        [$awalGrid, $akhirGrid] = self::batasGrid($awalBulan);
        $hariIni = today()->toDateString();
        $belumMulai = $pengajuan->status_pelaksanaan === 'belum_mulai';
        $wajibAbsen = PresensiService::wajibAbsen();

        // Petakan setiap tanggal ke entri yang mencakupnya.
        $perTanggal = [];

        $sambung = self::sambunganRangkaian($entri, $libur);

        foreach ($entri->values() as $urutan => $logbook) {
            $data = $logbook->untukKalender() + [
                'sambung_dari' => isset($sambung['dari'][$logbook->id]),
                'sambung_ke' => isset($sambung['ke'][$logbook->id]),
            ];
            $daftar = $logbook->daftarTanggal();
            $data['warna'] = $logbook->status === Logbook::DITOLAK
                ? 'ditolak'
                : self::WARNA_ENTRI[$logbook->rangkaian_id % count(self::WARNA_ENTRI)];
            $data['jumlah_hari'] = count($daftar);

            foreach ($daftar as $ke => $tgl) {
                $perTanggal[$tgl][] = $data + ['hari_ke' => $ke + 1];
            }
        }

        $minggu = [];
        $indeks = 0;

        for ($tgl = $awalGrid->copy(); $tgl->lte($akhirGrid); $tgl->addDay()) {
            $iso = $tgl->toDateString();
            $diBulan = $tgl->month === $awalBulan->month && $tgl->year === $awalBulan->year;
            $diPeriode = (!$batasAwal || $iso >= $batasAwal) && (!$batasAkhir || $iso <= $batasAkhir);
            $info = $presensiHari[$iso] ?? null;
            $status = PresensiService::klasifikasi($info, $iso, $hariIni, $diPeriode, $presensiTersedia, $libur[$iso] ?? null);
            $daftarLogbook = $perTanggal[$iso] ?? [];
            $jumlahAktif = count(array_filter($daftarLogbook, fn ($l) => $l['status'] !== Logbook::DITOLAK));

            $kunci = null;

            if ($belumMulai) {
                $kunci = 'Logbook dapat diisi setelah Admin menandai magang kamu sudah dimulai.';
            } elseif (!$diBulan) {
                $kunci = 'Buka bulan tersebut untuk mengisi tanggal ini.';
            } elseif (!$diPeriode) {
                $kunci = 'Tanggal ini di luar masa magang.';
            } elseif ($iso > $hariIni) {
                $kunci = 'Logbook belum bisa diisi untuk tanggal mendatang.';
            } elseif ($wajibAbsen && !$presensiTersedia) {
                $kunci = 'Data presensi tidak dapat dibaca saat ini. Coba lagi nanti atau hubungi Admin.';
            } elseif ($wajibAbsen && ($info['status'] ?? null) !== 'hadir') {
                $kunci = match ($status['kode']) {
                    'belum_absen' => 'Kamu belum absen masuk hari ini. Absen dulu di aplikasi Presensi, lalu muat ulang halaman ini.',
                    'izin' => 'Kamu tercatat izin pada tanggal ini, jadi tidak ada logbook.',
                    'sakit' => 'Kamu tercatat sakit pada tanggal ini, jadi tidak ada logbook.',
                    'libur' => isset($libur[$iso])
                        ? 'Libur: ' . $libur[$iso] . '. Tanggal ini tidak perlu diisi logbook.'
                        : 'Sabtu/Minggu tanpa absen masuk tidak perlu diisi logbook.',
                    default => 'Tidak ada absen masuk pada tanggal ini, jadi logbook tidak dapat diisi.',
                };
            }

            $minggu[intdiv($indeks++, 7)][] = [
                'tanggal' => $iso,
                'angka' => $tgl->day,
                'label' => $tgl->translatedFormat('l, d F Y'),
                'di_bulan' => $diBulan,
                'di_periode' => $diPeriode,
                'hari_ini' => $iso === $hariIni,
                'akhir_pekan' => $tgl->isWeekend(),
                'libur' => $libur[$iso] ?? null,
                'presensi' => $status + [
                    'jam_masuk' => $info['jam_masuk'] ?? null,
                    'jam_pulang' => $info['jam_pulang'] ?? null,
                    'keterangan' => $info['keterangan'] ?? null,
                ],
                // Satu tanggal boleh berisi beberapa kegiatan (bar bertumpuk).
                'logbooks' => $daftarLogbook,
                'logbook' => $daftarLogbook[0] ?? null,
                'bisa_isi' => $kunci === null && $jumlahAktif < self::MAKS_PER_HARI,
                'kunci' => $kunci,
            ];
        }

        return $minggu;
    }
}
