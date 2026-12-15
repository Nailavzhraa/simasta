<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Divisi;
use App\Models\TimKerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DivisiController extends Controller
{
    /**
     * Halaman utama Tim Kerja.
     */
    public function index()
    {
        $timKerjas = TimKerja::query()
            ->with([
                'referensiTerbaru',

                'divisi' => fn ($query) => $query
                    ->withCount([
                        'timKerjas',
                        'pembimbings',
                        'pengajuans',
                    ]),

                'pembimbings' => fn ($query) => $query
                    ->orderBy('nama'),

                'pengajuans' => fn ($query) => $query
                    ->where('status', 'diterima')
                    ->with([
                        'user.mahasiswa',
                        'pembimbingRef',
                    ])
                    ->latest('created_at')
                    ->orderByDesc('id'),
            ])
            ->withCount([
                'referensiTimKerjas',
                'pembimbings',
                'pengajuans',

                'pengajuans as pengajuan_diterima_count' =>
                    fn ($query) => $query
                        ->where('status', 'diterima'),

                'pengajuans as magang_aktif_count' =>
                    fn ($query) => $query
                        ->where('status', 'diterima')
                        ->where('status_pelaksanaan', 'berlangsung'),

                'pengajuans as magang_selesai_count' =>
                    fn ($query) => $query
                        ->where('status', 'diterima')
                        ->where('status_pelaksanaan', 'selesai'),

                'pengajuans as magang_belum_mulai_count' =>
                    fn ($query) => $query
                        ->where('status', 'diterima')
                        ->where('status_pelaksanaan', 'belum_mulai'),
            ])
            ->orderBy('nama')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | URUTAN TIM KERJA RESMI BPS
        |--------------------------------------------------------------------------
        */

        $urutan = [
            'UMUM' => 1,
            'PRODUKSI' => 2,
            'DISTRIBUSI' => 3,
            'SOSIAL' => 4,
            'NERWILIS' => 5,
            'PLS' => 6,
            'PSS_EPSS' => 7,
        ];

        $timKerjas = $timKerjas
            ->sortBy(fn ($tim) =>
                $urutan[$tim->referensiTerbaru?->kode_tim]
                ?? 999
            )
            ->values();

        /*
        |--------------------------------------------------------------------------
        | STATISTIK DAN PERLINDUNGAN TIM KERJA
        |--------------------------------------------------------------------------
        */

        foreach ($timKerjas as $tim) {

            // Hitung mahasiswa unik dalam setiap Tim Kerja.
            $tim->jumlah_mahasiswa = $tim->pengajuans
                ->pluck('user_id')
                ->filter()
                ->unique()
                ->count();

            // Tim resmi dan tim yang memiliki relasi
            // tidak diperbolehkan untuk dihapus.
            $tim->boleh_dihapus =
                (int) $tim->referensi_tim_kerjas_count === 0
                && (int) $tim->pembimbings_count === 0
                && (int) $tim->pengajuans_count === 0
                && $tim->divisi !== null
                && (int) $tim->divisi->pembimbings_count === 0
                && (int) $tim->divisi->pengajuans_count === 0
                && (int) $tim->divisi->tim_kerjas_count === 1;
        }

        /*
        |--------------------------------------------------------------------------
        | STATISTIK HALAMAN
        |--------------------------------------------------------------------------
        */

        $statistik = [

            'tim_kerja' => $timKerjas->count(),

            'ketua' => $timKerjas
                ->filter(fn ($tim) => filled($tim->ketua))
                ->count(),

            'pembimbing' => $timKerjas
                ->sum('pembimbings_count'),

            'mahasiswa' => $timKerjas
                ->flatMap(fn ($tim) =>
                    $tim->pengajuans->pluck('user_id')
                )
                ->filter()
                ->unique()
                ->count(),

            'pengajuan' => $timKerjas
                ->sum('pengajuan_diterima_count'),

            'belum_mulai' => $timKerjas
                ->sum('magang_belum_mulai_count'),

            'aktif' => $timKerjas
                ->sum('magang_aktif_count'),

            'selesai' => $timKerjas
                ->sum('magang_selesai_count'),

        ];

        return view('admin.divisi.index', [
            'timKerjas' => $timKerjas,
            'statistik' => $statistik,
        ]);
    }

    /**
     * Validasi data Tim Kerja.
     */
    private function validasi(
        Request $request,
        ?TimKerja $timKerja = null
    ): array {

        if (is_string($request->input('nama'))) {

            $request->merge([
                'nama' => trim($request->input('nama')),
            ]);
        }

        $uniqueTim = Rule::unique(
            'tim_kerjas',
            'nama'
        );

        $uniqueDivisi = Rule::unique(
            'divisis',
            'nama'
        );

        if ($timKerja) {

            $uniqueTim->ignore($timKerja->id);

            $uniqueDivisi->ignore(
                $timKerja->divisi_id
            );
        }

        return $request->validate([

            'nama' => [
                'required',
                'string',
                'max:150',
                $uniqueTim,
                $uniqueDivisi,
            ],

            'ketua_nama' => [
                'nullable',
                'string',
                'max:255',
            ],

            'jobdesk' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'deskripsi' => [
                'nullable',
                'string',
                'max:2000',
            ],

        ], [

            'nama.required' =>
                'Nama Tim Kerja wajib diisi.',

            'nama.unique' =>
                'Nama Tim Kerja sudah terdaftar.',

            'nama.max' =>
                'Nama Tim Kerja maksimal 150 karakter.',

            'ketua_nama.max' =>
                'Nama ketua tim maksimal 255 karakter.',

            'jobdesk.max' =>
                'Tugas dan fungsi tim maksimal 2000 karakter.',

            'deskripsi.max' =>
                'Template jobdesk mahasiswa maksimal 2000 karakter.',

        ]);
    }

    /**
     * Tambah Tim Kerja baru.
     */
    public function simpanTimKerja(Request $request)
    {
        $data = $this->validasi($request);

        DB::transaction(function () use ($data) {

            // Kompatibilitas sistem lama.
            $divisi = Divisi::create([

                'nama' => $data['nama'],

                'jobdesk' =>
                    $data['jobdesk'] ?? null,

            ]);

            TimKerja::create([

                'divisi_id' => $divisi->id,

                'nama' => $data['nama'],

                'ketua_nama' =>
                    $data['ketua_nama'] ?? null,

                'jobdesk' =>
                    $data['jobdesk'] ?? null,

                'deskripsi' =>
                    $data['deskripsi'] ?? null,

            ]);

        });

        return redirect()
            ->route('admin.tim-kerja.index')
            ->with(
                'success',
                'Tim Kerja berhasil ditambahkan.'
            );
    }

    /**
     * Perbarui Tim Kerja.
     */
    public function updateTimKerja(
        Request $request,
        TimKerja $timKerja
    ) {

        $data = $this->validasi(
            $request,
            $timKerja
        );

        DB::transaction(function () use (
            $data,
            $timKerja
        ) {

            $tim = TimKerja::query()
                ->lockForUpdate()
                ->findOrFail($timKerja->id);

            $divisi = Divisi::query()
                ->lockForUpdate()
                ->findOrFail($tim->divisi_id);

            /*
            |--------------------------------------------------------------------------
            | LINDUNGI NAMA TIM RESMI
            |--------------------------------------------------------------------------
            */

            if (
                $tim->referensiTimKerjas()->exists()
                && $tim->nama !== $data['nama']
            ) {

                throw ValidationException::withMessages([

                    'nama' =>
                        'Nama Tim Kerja yang memiliki referensi '
                        .'SK tidak dapat diubah melalui formulir ini.',

                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | PERIKSA RELASI DIVISI LAMA
            |--------------------------------------------------------------------------
            */

            if ($divisi->timKerjas()->count() !== 1) {

                throw ValidationException::withMessages([

                    'nama' =>
                        'Relasi Tim Kerja belum sesuai. '
                        .'Hubungi administrator sistem.',

                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | PERBARUI DATA
            |--------------------------------------------------------------------------
            */

            $tim->update([

                'nama' => $data['nama'],

                'ketua_nama' =>
                    $data['ketua_nama'] ?? null,

                'jobdesk' =>
                    $data['jobdesk'] ?? null,

                'deskripsi' =>
                    $data['deskripsi'] ?? null,

            ]);

            // Sinkronisasi data dengan struktur lama.
            $divisi->update([

                'nama' => $data['nama'],

                'jobdesk' =>
                    $data['jobdesk'] ?? null,

            ]);

        });

        return redirect()
            ->route('admin.tim-kerja.index')
            ->with(
                'success',
                'Tim Kerja berhasil diperbarui.'
            );
    }

    /**
     * Hapus Tim Kerja yang tidak memiliki relasi.
     */
    public function hapusTimKerja(TimKerja $timKerja)
    {
        $berhasil = DB::transaction(
            function () use ($timKerja) {

                $tim = TimKerja::query()
                    ->lockForUpdate()
                    ->findOrFail($timKerja->id);

                $divisi = Divisi::query()
                    ->lockForUpdate()
                    ->findOrFail($tim->divisi_id);

                /*
                |--------------------------------------------------------------------------
                | PERLINDUNGAN REFERENSI DAN RIWAYAT
                |--------------------------------------------------------------------------
                */

                if (
                    $tim->referensiTimKerjas()->exists()
                    || $tim->pembimbings()->exists()
                    || $tim->pengajuans()->exists()
                    || $divisi->pembimbings()->exists()
                    || $divisi->pengajuans()->exists()
                    || $divisi->timKerjas()->count() !== 1
                ) {

                    return false;
                }

                $tim->delete();

                $divisi->delete();

                return true;
            }
        );

        if (!$berhasil) {

            return redirect()
                ->route('admin.tim-kerja.index')
                ->with(
                    'error',
                    'Tim Kerja tidak dapat dihapus karena '
                    .'memiliki referensi SK atau masih digunakan '
                    .'oleh data lain.'
                );
        }

        return redirect()
            ->route('admin.tim-kerja.index')
            ->with(
                'success',
                'Tim Kerja berhasil dihapus.'
            );
    }
}
