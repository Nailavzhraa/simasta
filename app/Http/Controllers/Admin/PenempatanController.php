<?php

namespace App\Http\Controllers\Admin;

use App\Support\Notif;
use App\Http\Controllers\Controller;
use App\Models\Pembimbing;
use App\Models\Pengajuan;
use App\Models\TimKerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenempatanController extends Controller
{
    // =========================================
    // DAFTAR PENEMPATAN MAGANG
    // =========================================

    public function index(Request $request)
    {
        $filter = $request->validate([
            'q' => 'nullable|string|max:150',
            'status' => 'nullable|in:sudah,belum',
            'pelaksanaan' => 'nullable|in:belum_mulai,berlangsung,selesai',
            'tim_kerja_id' => 'nullable|integer|exists:tim_kerjas,id',
        ]);

        $query = Pengajuan::query()
            ->with([
                'user.mahasiswa',
                'timKerja',
                'pembimbingRef.timKerja',
            ])
            ->where('status', 'diterima')
            ->latest('updated_at')
            ->orderByDesc('id');

        // =========================================
        // PENCARIAN MAHASISWA
        // =========================================

        if ($request->filled('q')) {
            $keyword = trim($filter['q']);

            $query->where(function ($q) use ($keyword) {

                $q->whereHas('user', function ($user) use ($keyword) {
                    $user->whereLike('name', "%{$keyword}%")
                        ->orWhereLike('email', "%{$keyword}%");
                })
                ->orWhereHas('user.mahasiswa', function ($mhs) use ($keyword) {
                    $mhs->whereLike('nama', "%{$keyword}%")
                        ->orWhereLike('nim', "%{$keyword}%")
                        ->orWhereLike('perguruan_tinggi', "%{$keyword}%");
                })
                ->orWhereHas('timKerja', function ($tim) use ($keyword) {
                    $tim->whereLike('nama', "%{$keyword}%");
                })
                ->orWhereHas('pembimbingRef', function ($pb) use ($keyword) {
                    $pb->whereLike('nama', "%{$keyword}%");
                })
                ->orWhereLike('instansi', "%{$keyword}%");

            });
        }

        // =========================================
        // FILTER KELENGKAPAN PENEMPATAN
        // =========================================

        if (($filter['status'] ?? null) === 'sudah') {

            $query->whereHas('timKerja')
                ->whereHas('pembimbingRef')
                ->whereNotNull('jobdesk')
                ->whereRaw('TRIM(jobdesk) != ?', ['']);

        } elseif (($filter['status'] ?? null) === 'belum') {

            $query->where(function ($q) {

                $q->whereDoesntHave('timKerja')
                    ->orWhereDoesntHave('pembimbingRef')
                    ->orWhereNull('jobdesk')
                    ->orWhereRaw('TRIM(jobdesk) = ?', ['']);

            });
        }

        // =========================================
        // FILTER STATUS PELAKSANAAN
        // =========================================

        if ($request->filled('pelaksanaan')) {
            $query->where(
                'status_pelaksanaan',
                $filter['pelaksanaan']
            );
        }

        // =========================================
        // FILTER TIM KERJA
        // =========================================

        if ($request->filled('tim_kerja_id')) {
            $query->where(
                'tim_kerja_id',
                $filter['tim_kerja_id']
            );
        }

        // =========================================
        // STATISTIK PENEMPATAN
        // =========================================

        $total = Pengajuan::where('status', 'diterima')
            ->count();

        $sudah = Pengajuan::where('status', 'diterima')
            ->whereHas('timKerja')
            ->whereHas('pembimbingRef')
            ->whereNotNull('jobdesk')
            ->whereRaw('TRIM(jobdesk) != ?', [''])
            ->count();

        $belum = $total - $sudah;

        $belumMulai = Pengajuan::where('status', 'diterima')
            ->where('status_pelaksanaan', 'belum_mulai')
            ->count();

        $berlangsung = Pengajuan::where('status', 'diterima')
            ->where('status_pelaksanaan', 'berlangsung')
            ->count();

        $selesai = Pengajuan::where('status', 'diterima')
            ->where('status_pelaksanaan', 'selesai')
            ->count();

        $timKerjaTerisi = Pengajuan::where('status', 'diterima')
            ->whereHas('timKerja')
            ->whereHas('pembimbingRef')
            ->whereNotNull('jobdesk')
            ->whereRaw('TRIM(jobdesk) != ?', [''])
            ->distinct()
            ->count('tim_kerja_id');

        $statistik = [
            'total' => $total,
            'sudah' => $sudah,
            'belum' => $belum,
            'belum_mulai' => $belumMulai,
            'berlangsung' => $berlangsung,
            'selesai' => $selesai,
            'tim_kerja' => $timKerjaTerisi,
        ];

        // =========================================
        // PAGINATION
        // =========================================

        $penempatans = $query
            ->paginate(10)
            ->withQueryString();

        // =========================================
        // HAK AKSI SETIAP MAHASISWA
        // =========================================

        foreach ($penempatans as $p) {

            $p->penempatan_lengkap =
                $p->timKerja !== null
                && $p->pembimbingRef !== null
                && filled($p->jobdesk);

            $p->boleh_diedit =
                $p->status_pelaksanaan === 'belum_mulai';

            $p->boleh_dimulai =
                $p->boleh_diedit
                && $p->penempatan_lengkap;

            $p->boleh_diselesaikan =
                $p->status_pelaksanaan === 'berlangsung'
                && $p->tanggal_mulai_aktual !== null;
        }

        // =========================================
        // TAMPILKAN HALAMAN
        // =========================================

        return view('admin.penempatan.index', [

            'penempatans' => $penempatans,

            'timKerjas' => TimKerja::orderBy('nama')
                ->get(),

            'pembimbings' => Pembimbing::with('timKerja')
                ->orderBy('nama')
                ->get(),

            'statistik' => $statistik,

        ]);
    }

    // =========================================
    // SIMPAN PENEMPATAN MAHASISWA
    // =========================================

    public function simpan(
        Request $request,
        Pengajuan $pengajuan
    ) {

        if (is_string($request->input('jobdesk'))) {
            $request->merge([
                'jobdesk' => trim($request->input('jobdesk')),
            ]);
        }

        $data = $request->validate([

            'tim_kerja_id' => [
                'required',
                'integer',
                'exists:tim_kerjas,id',
            ],

            'pembimbing_id' => [
                'required',
                'integer',
                'exists:pembimbings,id',
            ],

            'jobdesk' => [
                'required',
                'string',
                'max:2000',
            ],

        ], [

            'tim_kerja_id.required' =>
                'Tim Kerja wajib dipilih.',

            'tim_kerja_id.integer' =>
                'Pilihan Tim Kerja tidak valid.',

            'tim_kerja_id.exists' =>
                'Tim Kerja yang dipilih tidak tersedia.',

            'pembimbing_id.required' =>
                'Pembimbing lapangan wajib dipilih.',

            'pembimbing_id.integer' =>
                'Pilihan pembimbing tidak valid.',

            'pembimbing_id.exists' =>
                'Pembimbing yang dipilih tidak tersedia.',

            'jobdesk.required' =>
                'Jobdesk mahasiswa wajib diisi.',

            'jobdesk.string' =>
                'Jobdesk harus berupa teks.',

            'jobdesk.max' =>
                'Jobdesk maksimal 2000 karakter.',

        ]);

        DB::transaction(function () use ($data, $pengajuan) {

            $pengajuanAktual = Pengajuan::query()
                ->lockForUpdate()
                ->findOrFail($pengajuan->id);

            // Hanya mahasiswa diterima yang dapat ditempatkan.

            if ($pengajuanAktual->status !== 'diterima') {

                throw ValidationException::withMessages([
                    'penempatan' =>
                        'Hanya mahasiswa yang telah diterima yang dapat ditempatkan.',
                ]);
            }

            // Penempatan terkunci setelah magang dimulai.

            if (
                $pengajuanAktual->status_pelaksanaan
                !== 'belum_mulai'
            ) {

                throw ValidationException::withMessages([
                    'penempatan' =>
                        'Penempatan tidak dapat diubah setelah magang dimulai.',
                ]);
            }

            $pembimbing = Pembimbing::query()
                ->lockForUpdate()
                ->find($data['pembimbing_id']);

            $timKerja = TimKerja::query()
                ->lockForUpdate()
                ->find($data['tim_kerja_id']);

            if (!$timKerja) {

                throw ValidationException::withMessages([
                    'tim_kerja_id' =>
                        'Tim Kerja sudah tidak tersedia.',
                ]);
            }

            if (!$pembimbing) {

                throw ValidationException::withMessages([
                    'pembimbing_id' =>
                        'Pembimbing sudah tidak tersedia.',
                ]);
            }

            // Pembimbing lintas Tim Kerja diperbolehkan.
            // Tim asal pembimbing tidak ikut diubah.

            $pengajuanAktual->update([

                'tim_kerja_id' => $timKerja->id,

                'pembimbing_id' => $pembimbing->id,

                'jobdesk' => $data['jobdesk'],

                // Kompatibilitas struktur lama.

                'divisi_id' => $timKerja->divisi_id,

                'bidang' => $timKerja->nama,

                'pembimbing' => $pembimbing->nama,

            ]);

        }, 3);

        $pengajuan->refresh()->loadMissing(['timKerja', 'pembimbingRef']);
        Notif::mahasiswa(
            $pengajuan->user_id,
            'Penempatan Magang Ditetapkan',
            'Kamu ditempatkan di Tim Kerja ' . ($pengajuan->timKerja?->nama ?: '-')
                . ' dengan pembimbing lapangan ' . ($pengajuan->pembimbingRef?->nama ?: '-')
                . '. Jobdesk dapat dilihat di menu Profil > Penempatan Posisi Magang.',
            Notif::rute('mahasiswa.profil'),
            'info'
        );

        return back()->with(
            'success',
            'Penempatan mahasiswa berhasil disimpan.'
        );
    }

    // =========================================
    // KONFIRMASI MULAI MAGANG
    // =========================================

    public function mulai(Pengajuan $pengajuan)
    {
        DB::transaction(function () use ($pengajuan) {

            $pengajuanAktual = Pengajuan::query()
                ->lockForUpdate()
                ->findOrFail($pengajuan->id);

            if ($pengajuanAktual->status !== 'diterima') {

                throw ValidationException::withMessages([
                    'pelaksanaan' =>
                        'Mahasiswa belum diterima magang.',
                ]);
            }

            if (
                $pengajuanAktual->status_pelaksanaan
                !== 'belum_mulai'
            ) {

                throw ValidationException::withMessages([
                    'pelaksanaan' =>
                        'Magang sudah dimulai atau telah selesai.',
                ]);
            }

            // Pastikan penempatan sudah lengkap.

            if (
                !$pengajuanAktual->tim_kerja_id
                || !$pengajuanAktual->pembimbing_id
                || blank($pengajuanAktual->jobdesk)
            ) {

                throw ValidationException::withMessages([
                    'penempatan' =>
                        'Lengkapi Tim Kerja, pembimbing, dan jobdesk sebelum memulai magang.',
                ]);
            }

            $pembimbing = Pembimbing::query()
                ->lockForUpdate()
                ->find($pengajuanAktual->pembimbing_id);

            $timKerja = TimKerja::query()
                ->lockForUpdate()
                ->find($pengajuanAktual->tim_kerja_id);

            if (!$pembimbing) {

                throw ValidationException::withMessages([
                    'pembimbing_id' =>
                        'Pembimbing lapangan sudah tidak tersedia.',
                ]);
            }

            if (!$timKerja) {

                throw ValidationException::withMessages([
                    'tim_kerja_id' =>
                        'Tim Kerja mahasiswa sudah tidak tersedia.',
                ]);
            }

            $pengajuanAktual->update([

                'status_pelaksanaan' => 'berlangsung',

                // Tidak diisi Admin: mengikuti rencana, atau hari ini
                // bila magang dimulai lebih awal. Dipakai logbook & sertifikat.
                'tanggal_mulai_aktual' =>
                    $this->tanggalOtomatis($pengajuanAktual->periode_mulai),

                'tanggal_selesai_aktual' => null,

            ]);

        }, 3);

        Notif::mahasiswa(
            $pengajuan->user_id,
            'Magang Dimulai',
            'Pelaksanaan magangmu sudah dimulai. Jangan lupa absen di aplikasi Presensi dan isi logbook setiap hari kerja.',
            Notif::rute('mahasiswa.logbook'),
            'success'
        );

        return back()->with(
            'success',
            'Pelaksanaan magang berhasil dimulai.'
        );
    }

    // =========================================
    // KONFIRMASI SELESAI MAGANG
    // =========================================

    public function selesai(Pengajuan $pengajuan)
    {
        DB::transaction(function () use ($pengajuan) {

            $pengajuanAktual = Pengajuan::query()
                ->lockForUpdate()
                ->findOrFail($pengajuan->id);

            if (
                $pengajuanAktual->status !== 'diterima'
                || $pengajuanAktual->status_pelaksanaan
                    !== 'berlangsung'
            ) {

                throw ValidationException::withMessages([
                    'pelaksanaan' =>
                        'Hanya mahasiswa yang sedang magang yang dapat diselesaikan.',
                ]);
            }

            $mulai = ($pengajuanAktual->tanggal_mulai_aktual
                ?: $this->tanggalOtomatis($pengajuanAktual->periode_mulai));

            // Mengikuti rencana selesai, atau hari ini bila selesai lebih awal.
            $selesai = $this->tanggalOtomatis($pengajuanAktual->periode_selesai);

            $pengajuanAktual->update([

                'status_pelaksanaan' => 'selesai',

                'tanggal_mulai_aktual' => $mulai,

                'tanggal_selesai_aktual' =>
                    $selesai->lt($mulai) ? $mulai : $selesai,

            ]);

        }, 3);

        Notif::mahasiswa(
            $pengajuan->user_id,
            'Magang Selesai',
            'Masa magangmu di BPS Kota Batu telah ditandai selesai. Silakan kirim laporan akhir dan dokumen penilaian kampus.',
            Notif::rute('mahasiswa.penilaian'),
            'success'
        );

        return back()->with(
            'success',
            'Pelaksanaan magang berhasil diselesaikan. Administrasi akhir dapat dilanjutkan.'
        );
    }

    /**
     * Tanggal rencana bila sudah tiba, selain itu hari ini.
     */
    private function tanggalOtomatis(?\Carbon\CarbonInterface $rencana): \Carbon\CarbonInterface
    {
        return $rencana && $rencana->lte(today()) ? $rencana->copy() : today();
    }
}
