<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MahasiswaController extends Controller
{
    private const STATUS_LABELS = [
        'belum' => 'Belum Mengajukan',
        'diproses' => 'Menunggu Verifikasi',
        'diverifikasi' => 'Diverifikasi',
        'perlu_revisi' => 'Perlu Revisi',
        'belum_mulai' => 'Diterima - Belum Mulai',
        'berlangsung' => 'Aktif Magang',
        'selesai' => 'Selesai Magang',
        'diterima' => 'Diterima',
        'ditolak' => 'Ditolak',
        'lainnya' => 'Status Lainnya',
    ];

    /*
    |--------------------------------------------------------------------------
    | QUERY MASTER MAHASISWA
    |--------------------------------------------------------------------------
    */

    /**
     * Jumlah mahasiswa per status, berdasarkan pengajuan terakhir masing-masing.
     * Dipakai di halaman Data Mahasiswa dan Dashboard agar angkanya selalu sama.
     */
    public static function hitungStatistik(): array
    {
        $stat = (new static)->queryMahasiswa()
            ->toBase()
            ->selectRaw("
                COUNT(mahasiswas.id) as total,

                SUM(CASE
                    WHEN p.id IS NULL
                    THEN 1 ELSE 0
                END) as belum,

                SUM(CASE
                    WHEN p.status IN (
                        'diproses',
                        'diverifikasi',
                        'perlu_revisi'
                    )
                    THEN 1 ELSE 0
                END) as pengajuan,

                SUM(CASE
                    WHEN p.status = 'diterima'
                    THEN 1 ELSE 0
                END) as diterima,

                SUM(CASE
                    WHEN p.status = 'diterima'
                    AND p.status_pelaksanaan = 'belum_mulai'
                    THEN 1 ELSE 0
                END) as belum_mulai,

                SUM(CASE
                    WHEN p.status = 'diterima'
                    AND p.status_pelaksanaan = 'berlangsung'
                    THEN 1 ELSE 0
                END) as berlangsung,

                SUM(CASE
                    WHEN p.status = 'diterima'
                    AND p.status_pelaksanaan = 'selesai'
                    THEN 1 ELSE 0
                END) as selesai,

                SUM(CASE
                    WHEN p.status = 'ditolak'
                    THEN 1 ELSE 0
                END) as ditolak
            ")
            ->first();

        return [
            'total' => (int) ($stat->total ?? 0),
            'belum' => (int) ($stat->belum ?? 0),
            'pengajuan' => (int) ($stat->pengajuan ?? 0),
            'diterima' => (int) ($stat->diterima ?? 0),
            'belum_mulai' => (int) ($stat->belum_mulai ?? 0),
            'berlangsung' => (int) ($stat->berlangsung ?? 0),
            'selesai' => (int) ($stat->selesai ?? 0),
            'ditolak' => (int) ($stat->ditolak ?? 0),
        ];
    }

    private function queryMahasiswa()
    {
        return Mahasiswa::query()
            ->leftJoin('pengajuans as p', function ($join) {
                $join->on('p.user_id', '=', 'mahasiswas.user_id')
                    ->whereRaw('p.id = (
                        SELECT p2.id
                        FROM pengajuans p2
                        WHERE p2.user_id = mahasiswas.user_id
                        ORDER BY p2.created_at DESC, p2.id DESC
                        LIMIT 1
                    )');
            });
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS MAHASISWA
    |--------------------------------------------------------------------------
    */

    private function statusMahasiswa($status, $pelaksanaan): string
    {
        if ($status === 'diterima') {
            return match ($pelaksanaan) {
                'belum_mulai' => 'belum_mulai',
                'berlangsung' => 'berlangsung',
                'selesai' => 'selesai',
                default => 'diterima',
            };
        }

        return match ($status) {
            null => 'belum',
            'diproses' => 'diproses',
            'diverifikasi' => 'diverifikasi',
            'perlu_revisi' => 'perlu_revisi',
            'ditolak' => 'ditolak',
            default => 'lainnya',
        };
    }

    /*
    |--------------------------------------------------------------------------
    | DAFTAR MAHASISWA
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $filter = $request->validate([
            'q' => 'nullable|string|max:150',

            'status' => 'nullable|in:semua,belum,pengajuan,diterima,belum_mulai,berlangsung,selesai,ditolak',

            'tanggal' => 'nullable|in:semua,bulan,tahun',
        ]);

        /*
        |--------------------------------------------------------------------------
        | STATISTIK SELURUH MAHASISWA
        |--------------------------------------------------------------------------
        */

        $statistik = static::hitungStatistik();

        /*
        |--------------------------------------------------------------------------
        | QUERY DAFTAR
        |--------------------------------------------------------------------------
        */

        $query = $this->queryMahasiswa()
            ->select([
                'mahasiswas.*',
                'p.id as pengajuan_terakhir_id',
                'p.status as status_pengajuan_terakhir',
                'p.status_pelaksanaan as status_pelaksanaan_terakhir',
            ]);

        /*
        |--------------------------------------------------------------------------
        | PENCARIAN
        |--------------------------------------------------------------------------
        */

        if ($request->filled('q')) {

            $q = trim($filter['q']);

            $query->where(function ($builder) use ($q) {

                $builder
                    ->whereLike('mahasiswas.nama', "%{$q}%")
                    ->orWhereLike('mahasiswas.nim', "%{$q}%")
                    ->orWhereLike('mahasiswas.email', "%{$q}%")
                    ->orWhereLike('mahasiswas.perguruan_tinggi', "%{$q}%")
                    ->orWhereLike('mahasiswas.program_studi', "%{$q}%");

            });
        }

        /*
        |--------------------------------------------------------------------------
        | FILTER STATUS
        |--------------------------------------------------------------------------
        */

        $status = $filter['status'] ?? 'semua';

        switch ($status) {

            case 'belum':
                $query->whereNull('p.id');
                break;

            case 'pengajuan':
                $query->whereIn('p.status', [
                    'diproses',
                    'diverifikasi',
                    'perlu_revisi',
                ]);
                break;

            case 'diterima':
                $query->where('p.status', 'diterima');
                break;

            case 'belum_mulai':
            case 'berlangsung':
            case 'selesai':

                $query
                    ->where('p.status', 'diterima')
                    ->where('p.status_pelaksanaan', $status);

                break;

            case 'ditolak':
                $query->where('p.status', 'ditolak');
                break;
        }

        /*
        |--------------------------------------------------------------------------
        | FILTER TANGGAL PENDAFTARAN
        |--------------------------------------------------------------------------
        */

        $tanggal = $filter['tanggal'] ?? 'semua';

        if ($tanggal === 'bulan') {

            $query->whereBetween('mahasiswas.created_at', [
                now()->startOfMonth(),
                now()->endOfMonth(),
            ]);

        } elseif ($tanggal === 'tahun') {

            $query->whereBetween('mahasiswas.created_at', [
                now()->startOfYear(),
                now()->endOfYear(),
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | PAGINATION
        |--------------------------------------------------------------------------
        */

        $mahasiswa = $query
            ->orderByDesc('mahasiswas.created_at')
            ->orderByDesc('mahasiswas.id')
            ->paginate(10)
            ->withQueryString();

        $mahasiswa->getCollection()->each(function ($m) {

            $m->status_tampilan = $this->statusMahasiswa(
                $m->status_pengajuan_terakhir,
                $m->status_pelaksanaan_terakhir
            );

            $m->boleh_dihapus =
                $m->user_id === null
                && $m->pengajuan_terakhir_id === null;

        });

        return view('admin.mahasiswa.index', [
            'mahasiswa' => $mahasiswa,
            'statistik' => $statistik,
            'statusLabels' => self::STATUS_LABELS,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | TAMBAH MAHASISWA
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        return view('admin.mahasiswa.create');
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI DATA MAHASISWA
    |--------------------------------------------------------------------------
    */

    private function validasi(
        Request $request,
        ?Mahasiswa $mahasiswa = null
    ): array {

        $nimRule = Rule::unique('mahasiswas', 'nim');

        $emailRule = Rule::unique('mahasiswas', 'email');

        if ($mahasiswa) {

            $nimRule->ignore($mahasiswa->id);

            $emailRule->ignore($mahasiswa->id);
        }

        $emailRules = [
            'required',
            'email',
            'max:255',
            $emailRule,
        ];

        if (!$mahasiswa || $mahasiswa->user_id === null) {

            // Jangan membuat profil manual dengan email
            // yang sudah menjadi akun pengguna SIMASTA.

            $emailRules[] = Rule::unique('users', 'email');
        }

        return $request->validate([
            'nama' => [
                'required',
                'string',
                'max:255',
            ],

            'nim' => [
                'required',
                'string',
                'max:50',
                $nimRule,
            ],

            'email' => $emailRules,

            'no_telepon' => 'nullable|string|max:20',

            'perguruan_tinggi' => 'required|string|max:255',

            'program_studi' => 'required|string|max:255',

            // Kolom semester bertipe angka (SMALLINT di PostgreSQL); samakan dengan form profil.
            'semester' => 'nullable|integer|min:1|max:14',

            'tahun_angkatan' => 'nullable|string|max:20',

            'alamat' => 'nullable|string',

            'kota' => 'nullable|string|max:100',

        ], [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'email' => 'Format email tidak valid.',
            'max' => ':attribute maksimal :max karakter.',
            'nim.unique' => 'NIM sudah terdaftar.',
            'email.unique' => 'Email sudah terdaftar di SIMASTA.',
        ], [
            'nama' => 'Nama mahasiswa',
            'nim' => 'NIM',
            'email' => 'Email',
            'no_telepon' => 'Nomor telepon',
            'perguruan_tinggi' => 'Perguruan tinggi',
            'program_studi' => 'Program studi',
            'semester' => 'Semester',
            'tahun_angkatan' => 'Tahun angkatan',
            'alamat' => 'Alamat',
            'kota' => 'Kota',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN MAHASISWA BARU
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $validated = $this->validasi($request);

        // Tambah data administrasi saja.
        // Tidak membuat akun login secara otomatis.

        Mahasiswa::create($validated);

        return redirect()
            ->route('admin.mahasiswa.index')
            ->with(
                'success',
                'Data mahasiswa berhasil ditambahkan.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL DAN RIWAYAT MAHASISWA
    |--------------------------------------------------------------------------
    */

    public function show(Mahasiswa $mahasiswa)
    {
        $riwayat = collect();

        if ($mahasiswa->user_id !== null) {

            $riwayat = Pengajuan::query()
                ->where('user_id', $mahasiswa->user_id)
                ->with([
                    'timKerja',
                    'pembimbingRef',
                ])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get();
        }

        $pengajuanTerakhir = $riwayat->first();

        $status = $this->statusMahasiswa(
            $pengajuanTerakhir?->status,
            $pengajuanTerakhir?->status_pelaksanaan
        );

        return view('admin.mahasiswa.show', [
            'mahasiswa' => $mahasiswa,
            'riwayat' => $riwayat,
            'pengajuanTerakhir' => $pengajuanTerakhir,
            'status' => $status,
            'statusLabels' => self::STATUS_LABELS,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | FORM EDIT
    |--------------------------------------------------------------------------
    */

    public function edit(Mahasiswa $mahasiswa)
    {
        return view(
            'admin.mahasiswa.edit',
            compact('mahasiswa')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE MAHASISWA
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        Mahasiswa $mahasiswa
    ) {

        DB::transaction(function () use ($request, $mahasiswa) {

            $data = Mahasiswa::query()
                ->lockForUpdate()
                ->findOrFail($mahasiswa->id);

            $validated = $this->validasi(
                $request,
                $data
            );

            // Email profil mahasiswa yang sudah memiliki
            // akun tidak diubah melalui modul administrasi.
            // Perubahan email akun membutuhkan alur khusus.

            if (
                $data->user_id !== null
                && $validated['email'] !== $data->email
            ) {

                throw ValidationException::withMessages([
                    'email' => 'Email mahasiswa yang sudah terhubung '
                        . 'ke akun tidak dapat diubah melalui menu ini.',
                ]);

            }

            $data->update($validated);

            // Nama di profil dan akun harus sama: dipakai topbar, presensi, notifikasi, dan surat.
            if ($data->user_id !== null) {
                User::query()
                    ->whereKey($data->user_id)
                    ->update(['name' => $validated['nama']]);
            }

        }, 3);

        return redirect()
            ->route('admin.mahasiswa.show', $mahasiswa)
            ->with(
                'success',
                'Data mahasiswa berhasil diperbarui.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | HAPUS DATA MAHASISWA
    |--------------------------------------------------------------------------
    */

    public function destroy(Mahasiswa $mahasiswa)
    {
        DB::transaction(function () use ($mahasiswa) {

            $data = Mahasiswa::query()
                ->lockForUpdate()
                ->findOrFail($mahasiswa->id);

            /*
             * Jangan menghapus profil yang sudah
             * terhubung ke akun pengguna.
             *
             * Riwayat pengajuan menggunakan user_id,
             * sehingga perlindungan ini juga menjaga
             * keterhubungan riwayat magang mahasiswa.
             */

            if ($data->user_id !== null) {

                throw ValidationException::withMessages([
                    'mahasiswa' => 'Data tidak dapat dihapus karena '
                        . 'sudah terhubung dengan akun mahasiswa SIMASTA.',
                ]);

            }

            $data->delete();

        }, 3);

        return redirect()
            ->route('admin.mahasiswa.index')
            ->with(
                'success',
                'Data mahasiswa berhasil dihapus.'
            );
    }
}
