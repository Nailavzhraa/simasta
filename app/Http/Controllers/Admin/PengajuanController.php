<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Tautan;
use App\Models\Pembimbing;
use App\Models\Pengajuan;
use App\Models\TimKerja;
use App\Notifications\StatusPengajuanNotification;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PengajuanController extends Controller
{
    private const STATUS_LABELS = [
        'diproses' => 'Menunggu Verifikasi',
        'diverifikasi' => 'Diverifikasi',
        'diterima' => 'Diterima',
        'ditolak' => 'Ditolak',
    ];

    private const DOKUMEN = [
        'cv' => [
            'judul' => 'Curriculum Vitae (CV)',
            'link' => 'link_cv',
            'file' => 'file_cv',
            'icon' => 'bi-person-vcard',
        ],

        'surat' => [
            'judul' => 'Surat Pengantar Magang',
            'link' => 'link_surat',
            'file' => 'file_surat',
            'icon' => 'bi-file-earmark-text',
        ],

        'proposal' => [
            'judul' => 'Proposal Magang',
            'link' => 'link_proposal',
            'file' => 'file_proposal',
            'icon' => 'bi-file-earmark-check',
        ],
    ];

    /*
    |--------------------------------------------------------------------------
    | DAFTAR PENGAJUAN
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $filter = $request->validate([
            'q' => 'nullable|string|max:150',
            'status' => 'nullable|in:diproses,diverifikasi,diterima,ditolak',
        ]);

        $query = Pengajuan::query()
            ->with([
                'user.mahasiswa',
                'timKerja',
                'pembimbingRef',
            ])
            ->latest('created_at')
            ->orderByDesc('id');

        if ($request->filled('status')) {
            // Tahap verifikasi terpisah sudah tidak dipakai: pengajuan lama yang
            // berstatus "diverifikasi" tetap menunggu keputusan Terima/Tolak.
            $filter['status'] === 'diproses'
                ? $query->whereIn('status', ['diproses', 'diverifikasi'])
                : $query->where('status', $filter['status']);
        }

        if ($request->filled('q')) {
            $q = trim($filter['q']);

            $query->where(function ($builder) use ($q) {

                $builder->whereHas('user', function ($user) use ($q) {

                    $user->whereLike('name', "%{$q}%")
                        ->orWhereLike('email', "%{$q}%")
                        ->orWhereHas('mahasiswa', function ($mhs) use ($q) {

                            $mhs->whereLike('nama', "%{$q}%")
                                ->orWhereLike('nim', "%{$q}%")
                                ->orWhereLike('perguruan_tinggi', "%{$q}%")
                                ->orWhereLike('program_studi', "%{$q}%");

                        });

                });

            });
        }

        $daftar = $query
            ->paginate(10)
            ->withQueryString();

        $jumlahStatus = Pengajuan::query()
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $hitung = [
            'semua' => (int) $jumlahStatus->sum(),
            'diproses' => (int) $jumlahStatus->get('diproses', 0) + (int) $jumlahStatus->get('diverifikasi', 0),
            'diverifikasi' => (int) $jumlahStatus->get('diverifikasi', 0),
            'diterima' => (int) $jumlahStatus->get('diterima', 0),
            'ditolak' => (int) $jumlahStatus->get('ditolak', 0),
        ];

        $dokumenMap = $daftar->getCollection()
            ->mapWithKeys(fn ($p) => [
                $p->id => $this->getDokumen($p),
            ]);

        return view('admin.pengajuan.index', [
            'daftar' => $daftar,
            'hitung' => $hitung,
            'dokumenMap' => $dokumenMap,
            'statusLabels' => self::STATUS_LABELS,
            'timKerjas' => TimKerja::orderBy('nama')->get(),
            'pembimbings' => Pembimbing::orderBy('nama')->get(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL PENGAJUAN
    |--------------------------------------------------------------------------
    */

    public function show(Pengajuan $pengajuan)
    {
        $pengajuan->load([
            'user.mahasiswa',
            'timKerja',
            'pembimbingRef',
        ]);

        return view('admin.pengajuan.show', [
            'pengajuan' => $pengajuan,
            'dokumen' => $this->getDokumen($pengajuan),
            'statusLabels' => self::STATUS_LABELS,
            'timKerjas' => TimKerja::orderBy('nama')->get(),
            'pembimbings' => Pembimbing::orderBy('nama')->get(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI GOOGLE DRIVE
    |--------------------------------------------------------------------------
    */

    private function isValidGoogleDocumentUrl(string $url): bool
    {
        // Tidak lagi dibatasi Google Drive; cukup URL http/https yang aman.
        return Tautan::valid($url);
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI PATH PDF LAMA
    |--------------------------------------------------------------------------
    */

    private function isValidArchivePath(
        Pengajuan $pengajuan,
        $path
    ): bool {
        if (!is_string($path) || $path === '') {
            return false;
        }

        $prefix = 'dokumen-magang/'
            . $pengajuan->user_id
            . '/';

        if (
            !str_starts_with($path, $prefix)
            || strlen($path) <= strlen($prefix)
            || str_contains($path, '\\')
            || str_contains($path, "\0")
        ) {
            return false;
        }

        return !in_array(
            '..',
            explode('/', $path),
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SUMBER DATA DOKUMEN
    |--------------------------------------------------------------------------
    */

    private function getDokumen(Pengajuan $pengajuan): Collection
    {
        return collect(self::DOKUMEN)
            ->map(function ($item, $jenis) use ($pengajuan) {

                $link = trim(
                    (string) ($pengajuan->{$item['link']} ?? '')
                );

                $path = $pengajuan->{$item['file']};

                $drive = $this->isValidGoogleDocumentUrl($link);

                $pdf = false;

                if (
                    $link === ''
                    && $this->isValidArchivePath($pengajuan, $path)
                ) {
                    try {
                        $pdf = Storage::disk('local')
                            ->exists($path);
                    } catch (\Throwable $e) {
                        report($e);
                    }
                }

                return [
                    'jenis' => $jenis,
                    'judul' => $item['judul'],
                    'label' => $item['judul'],
                    'icon' => $item['icon'],

                    'link' => $drive ? $link : null,

                    'drive' => $drive,
                    'pdf' => $pdf,
                    'tersedia' => $drive || $pdf,

                    'status' => match (true) {
                        $drive => 'Tautan dokumen tersedia',
                        $pdf => 'Dokumen arsip PDF tersedia',
                        $link !== '' => 'Tautan dokumen tidak valid',
                        default => 'Dokumen belum tersedia',
                    },

                    'informasi' => match (true) {
                        $drive => $link,
                        $pdf => 'Dokumen tersimpan di arsip SIMASTA',
                        $link !== '' => 'Tautan dokumen tidak valid',
                        default => 'Belum ada tautan dokumen',
                    },
                ];

            })
            ->values();
    }

    /*
    |--------------------------------------------------------------------------
    | WAJIB LENGKAP SEBELUM VERIFIKASI DAN PENERIMAAN
    |--------------------------------------------------------------------------
    */

    private function pastikanDokumenLengkap(
        Pengajuan $pengajuan
    ): void {
        $belumLengkap = $this->getDokumen($pengajuan)
            ->where('tersedia', false)
            ->pluck('judul');

        if ($belumLengkap->isNotEmpty()) {

            throw ValidationException::withMessages([
                'dokumen' => 'Pengajuan belum dapat diproses. '
                    . 'Dokumen belum lengkap atau tidak valid: '
                    . $belumLengkap->implode(', ')
                    . '.',
            ]);

        }
    }

    /*
    |--------------------------------------------------------------------------
    | BUKA DOKUMEN
    |--------------------------------------------------------------------------
    */

    public function dokumen(
        Request $request,
        Pengajuan $pengajuan,
        string $jenis
    ) {
        $kolom = self::DOKUMEN[$jenis] ?? null;

        abort_unless($kolom !== null, 404);

        $link = trim(
            (string) ($pengajuan->{$kolom['link']} ?? '')
        );

        if ($link !== '') {

            abort_unless(
                $this->isValidGoogleDocumentUrl($link),
                403,
                'Tautan dokumen tidak valid.'
            );

            return redirect()->away($link);
        }

        $path = $pengajuan->{$kolom['file']};

        abort_unless(
            is_string($path) && $path !== '',
            404,
            'Dokumen belum tersedia.'
        );

        abort_unless(
            $this->isValidArchivePath($pengajuan, $path),
            403,
            'Lokasi dokumen tidak diizinkan.'
        );

        $disk = Storage::disk('local');

        abort_unless(
            $disk->exists($path),
            404,
            'Dokumen tidak ditemukan.'
        );

        $filename = $jenis
            . '-pengajuan-'
            . $pengajuan->id
            . '.pdf';

        $headers = [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ];

        if ($request->boolean('download')) {
            return $disk->download(
                $path,
                $filename,
                $headers
            );
        }

        return response()->file(
            $disk->path($path),
            array_merge($headers, [
                'Content-Disposition' =>
                    'inline; filename="' . $filename . '"',
            ])
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VERIFIKASI PENGAJUAN
    |--------------------------------------------------------------------------
    */

    public function verifikasi(Pengajuan $pengajuan)
    {
        DB::transaction(function () use ($pengajuan) {

            $data = Pengajuan::query()
                ->lockForUpdate()
                ->findOrFail($pengajuan->id);

            if ($data->status !== 'diproses') {

                throw ValidationException::withMessages([
                    'status' => 'Pengajuan tidak dapat diverifikasi '
                        . 'karena statusnya sudah berubah.',
                ]);

            }

            $this->pastikanDokumenLengkap($data);

            $data->update([
                'status' => 'diverifikasi',
            ]);

            $data->loadMissing([
                'divisi',
                'timKerja',
                'pembimbingRef',
            ]);

            if ($data->user) {

                $data->user->notify(
                    new StatusPengajuanNotification(
                        $data,
                        'diverifikasi'
                    )
                );

            }

        }, 3);

        return back()->with(
            'success',
            'Berkas mahasiswa berhasil diverifikasi.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | TERIMA PENGAJUAN
    |--------------------------------------------------------------------------
    */

    public function terima(
        Request $request,
        Pengajuan $pengajuan
    ) {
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
                'Tim kerja penempatan wajib dipilih.',

            'tim_kerja_id.integer' =>
                'Pilihan tim kerja tidak valid.',

            'tim_kerja_id.exists' =>
                'Tim kerja tidak ditemukan.',

            'pembimbing_id.required' =>
                'Pembimbing lapangan wajib dipilih.',

            'pembimbing_id.integer' =>
                'Pilihan pembimbing tidak valid.',

            'pembimbing_id.exists' =>
                'Pembimbing tidak ditemukan.',

            'jobdesk.required' =>
                'Jobdesk mahasiswa wajib diisi.',

            'jobdesk.string' =>
                'Jobdesk harus berupa teks.',

            'jobdesk.max' =>
                'Jobdesk maksimal 2000 karakter.',
        ]);

        DB::transaction(function () use ($pengajuan, $data) {

            $p = Pengajuan::query()
                ->lockForUpdate()
                ->findOrFail($pengajuan->id);

            // Admin dapat langsung menerima pengajuan yang menunggu
            // (diproses) maupun yang sudah diverifikasi sebelumnya.
            if (!in_array($p->status, ['diproses', 'diverifikasi'], true)) {

                throw ValidationException::withMessages([
                    'status' => 'Pengajuan sudah diputuskan '
                        . 'atau statusnya telah berubah.',
                ]);

            }

            $this->pastikanDokumenLengkap($p);

            $pembimbing = Pembimbing::query()
                ->lockForUpdate()
                ->find($data['pembimbing_id']);

            $timKerja = TimKerja::query()
                ->lockForUpdate()
                ->find($data['tim_kerja_id']);

            if (!$timKerja) {

                throw ValidationException::withMessages([
                    'tim_kerja_id' =>
                        'Tim kerja sudah tidak tersedia.',
                ]);

            }

            if (!$pembimbing) {

                throw ValidationException::withMessages([
                    'pembimbing_id' =>
                        'Pembimbing sudah tidak tersedia.',
                ]);

            }

            // Pembimbing diperbolehkan lintas tim.
            // Keanggotaan asli pembimbing tidak diubah.

            $p->update([
                'tim_kerja_id' => $timKerja->id,
                'pembimbing_id' => $pembimbing->id,
                'jobdesk' => trim($data['jobdesk']),

                // Kompatibilitas modul lama.
                'divisi_id' => $timKerja->divisi_id,
                'bidang' => $timKerja->nama,
                'pembimbing' => $pembimbing->nama,

                'status' => 'diterima',
                'catatan_admin' => null,

                'status_pelaksanaan' => 'belum_mulai',
                'tanggal_mulai_aktual' => null,
                'tanggal_selesai_aktual' => null,
            ]);

            $p->load([
                'divisi',
                'timKerja',
                'pembimbingRef',
            ]);

            if ($p->user) {

                $p->user->notify(
                    new StatusPengajuanNotification(
                        $p,
                        'diterima'
                    )
                );

            }

        }, 3);

        // Setelah transaksi berhasil: kabari mahasiswa lewat n8n.
        WhatsApp::pengajuanDiterima(
            $pengajuan->fresh(['user.mahasiswa', 'timKerja', 'pembimbingRef'])
        );

        $nama = $pengajuan->user?->name
            ?? 'Mahasiswa';

        return redirect()
            ->route('admin.pengajuan.index')
            ->with(
                'success',
                "Pengajuan {$nama} berhasil diterima "
                . 'dan data penempatan telah disimpan.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | TOLAK PENGAJUAN
    |--------------------------------------------------------------------------
    */

    public function tolak(
        Request $request,
        Pengajuan $pengajuan
    ) {
        $data = $request->validate([
            'catatan_admin' => [
                'required',
                'string',
                'min:5',
                'max:1000',
            ],
        ], [
            'catatan_admin.required' =>
                'Alasan penolakan wajib diisi.',

            'catatan_admin.string' =>
                'Alasan penolakan harus berupa teks.',

            'catatan_admin.min' =>
                'Alasan penolakan minimal 5 karakter.',

            'catatan_admin.max' =>
                'Alasan penolakan maksimal 1000 karakter.',
        ]);

        DB::transaction(function () use ($pengajuan, $data) {

            $p = Pengajuan::query()
                ->lockForUpdate()
                ->findOrFail($pengajuan->id);

            if (
                !in_array(
                    $p->status,
                    ['diproses', 'diverifikasi'],
                    true
                )
            ) {

                throw ValidationException::withMessages([
                    'status' => 'Pengajuan tidak dapat ditolak '
                        . 'karena statusnya sudah berubah.',
                ]);

            }

            $p->update([
                'status' => 'ditolak',
                'catatan_admin' => trim($data['catatan_admin']),
            ]);

            if ($p->user) {

                $p->user->notify(
                    new StatusPengajuanNotification(
                        $p,
                        'ditolak'
                    )
                );

            }

        }, 3);

        // Setelah transaksi berhasil: kabari mahasiswa lewat n8n.
        WhatsApp::pengajuanDitolak(
            $pengajuan->fresh(['user.mahasiswa'])
        );

        $nama = $pengajuan->user?->name
            ?? 'Mahasiswa';

        return redirect()
            ->route('admin.pengajuan.index')
            ->with(
                'success',
                "Pengajuan {$nama} berhasil ditolak."
            );
    }
}
