<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembimbing;
use App\Models\Pengajuan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PembimbingController extends Controller
{
    // =========================================
    // DAFTAR PEMBIMBING
    // =========================================

    public function index(Request $request)
    {
        $filter = $request->validate([
            'q' => 'nullable|string|max:150',
            'status' => [
                'nullable',
                Rule::in([
                    'semua',
                    'aktif',
                    'tidak_aktif',
                ]),
            ],
        ]);

        $query = Pembimbing::query()
            ->with([
                'pengajuans' => fn ($query) => $query
                    ->where('status', 'diterima')
                    ->with([
                        'user.mahasiswa',
                        'timKerja',
                    ])
                    ->latest('created_at')
                    ->orderByDesc('id'),
            ])
            ->withCount([
                'pengajuans',

                'pengajuans as belum_mulai_count' =>
                    fn ($query) => $query
                        ->where('status', 'diterima')
                        ->where('status_pelaksanaan', 'belum_mulai'),

                'pengajuans as aktif_count' =>
                    fn ($query) => $query
                        ->where('status', 'diterima')
                        ->where('status_pelaksanaan', 'berlangsung'),

                'pengajuans as selesai_count' =>
                    fn ($query) => $query
                        ->where('status', 'diterima')
                        ->where('status_pelaksanaan', 'selesai'),
            ])
            ->orderBy('nama')
            ->orderBy('id');

        // =========================================
        // PENCARIAN
        // =========================================

        if ($request->filled('q')) {

            $q = trim($filter['q']);

            $query->where(function ($w) use ($q) {

                $w->whereLike('nama', "%{$q}%")
                    ->orWhereLike('nip', "%{$q}%");

            });
        }

        // =========================================
        // FILTER STATUS BIMBINGAN
        // =========================================

        $status = $filter['status'] ?? 'semua';

        $bimbinganAktif = fn ($query) => $query
            ->where('status', 'diterima')
            ->where('status_pelaksanaan', 'berlangsung');

        if ($status === 'aktif') {

            $query->whereHas(
                'pengajuans',
                $bimbinganAktif
            );

        } elseif ($status === 'tidak_aktif') {

            $query->whereDoesntHave(
                'pengajuans',
                $bimbinganAktif
            );
        }

        // =========================================
        // STATISTIK GLOBAL
        // =========================================

        $totalPembimbing = Pembimbing::count();

        $pembimbingAktif = Pembimbing::whereHas(
            'pengajuans',
            $bimbinganAktif
        )->count();

        $statistik = [

            'total' => $totalPembimbing,

            'aktif' => $pembimbingAktif,

            'tidak_aktif' =>
                $totalPembimbing - $pembimbingAktif,

            'mahasiswa' => Pengajuan::query()
                ->where('status', 'diterima')
                ->whereNotNull('pembimbing_id')
                ->whereNotNull('user_id')
                ->whereHas('pembimbingRef')
                ->distinct()
                ->count('user_id'),
        ];

        // =========================================
        // PAGINATION
        // =========================================

        $pembimbings = $query
            ->paginate(6)
            ->withQueryString();

        foreach ($pembimbings as $pb) {

            // Mahasiswa unik, bukan jumlah pengajuan.
            $pb->jumlah_mahasiswa = $pb->pengajuans
                ->pluck('user_id')
                ->filter()
                ->unique()
                ->count();

            $pb->sedang_membimbing =
                (int) $pb->aktif_count > 0;

            // Lindungi seluruh riwayat pengajuan.
            $pb->boleh_dihapus =
                (int) $pb->pengajuans_count === 0;
        }

        return view('admin.pembimbing.index', [
            'pembimbings' => $pembimbings,
            'statistik' => $statistik,
        ]);
    }

    // =========================================
    // FORM TAMBAH
    // =========================================

    public function create()
    {
        return view('admin.pembimbing.create', [

        ]);
    }

    // =========================================
    // SIMPAN PEMBIMBING
    // =========================================

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        DB::transaction(function () use ($data) {

            Pembimbing::create($data);

        });

        return redirect()
            ->route('admin.pembimbing.index')
            ->with(
                'success',
                'Pembimbing berhasil ditambahkan.'
            );
    }

    // =========================================
    // FORM EDIT
    // =========================================

    public function edit(Pembimbing $pembimbing)
    {
        return view('admin.pembimbing.create', [

            'pembimbing' => $pembimbing,


        ]);
    }

    // =========================================
    // UPDATE PEMBIMBING
    // =========================================

    public function update(
        Request $request,
        Pembimbing $pembimbing
    ) {

        $data = $this->validasi(
            $request,
            $pembimbing
        );

        DB::transaction(function () use (
            $data,
            $pembimbing
        ) {

            $pb = Pembimbing::query()
                ->lockForUpdate()
                ->findOrFail($pembimbing->id);

            $pb->update($data);

        });

        return redirect()
            ->route('admin.pembimbing.index')
            ->with(
                'success',
                'Data pembimbing berhasil diperbarui.'
            );
    }

    // =========================================
    // HAPUS PEMBIMBING
    // =========================================

    public function destroy(Pembimbing $pembimbing)
    {
        $berhasil = DB::transaction(
            function () use ($pembimbing) {

                $pb = Pembimbing::query()
                    ->lockForUpdate()
                    ->findOrFail($pembimbing->id);

                if ($pb->pengajuans()->exists()) {
                    return false;
                }

                $pb->delete();

                return true;
            }
        );

        if (!$berhasil) {

            return redirect()
                ->route('admin.pembimbing.index')
                ->with(
                    'error',
                    'Pembimbing tidak dapat dihapus karena '
                    .'memiliki riwayat penempatan mahasiswa.'
                );
        }

        return redirect()
            ->route('admin.pembimbing.index')
            ->with(
                'success',
                'Pembimbing berhasil dihapus.'
            );
    }

    // =========================================
    // VALIDASI
    // =========================================

    private function validasi(
        Request $request,
        ?Pembimbing $pembimbing = null
    ): array {

        if (is_string($request->input('nama'))) {

            $request->merge([
                'nama' => trim($request->input('nama')),
            ]);
        }

        if (is_string($request->input('nip'))) {

            $nip = trim($request->input('nip'));

            $request->merge([
                'nip' => $nip !== '' ? $nip : null,
            ]);
        }

        foreach (['no_hp', 'jabatan'] as $kolom) {
            if (is_string($request->input($kolom))) {
                $nilai = trim($request->input($kolom));
                $request->merge([$kolom => $nilai !== '' ? $nilai : null]);
            }
        }

        $uniqueNip = Rule::unique(
            'pembimbings',
            'nip'
        );

        if ($pembimbing) {
            $uniqueNip->ignore($pembimbing->id);
        }

        return $request->validate([

            'nama' => [
                'required',
                'string',
                'max:150',
            ],

            'nip' => [
                'nullable',
                'string',
                'max:50',
                $uniqueNip,
            ],

            'no_hp' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^\+?[0-9 \-]{8,20}$/',
            ],

            'jabatan' => [
                'nullable',
                'string',
                'max:150',
            ],


        ], [

            'no_hp.max' =>
                'Nomor HP maksimal 20 karakter.',

            'no_hp.regex' =>
                'Nomor HP hanya boleh berisi angka, contoh: 081234567890.',

            'jabatan.max' =>
                'Jabatan maksimal 150 karakter.',


            'nama.required' =>
                'Nama pembimbing wajib diisi.',

            'nama.string' =>
                'Nama pembimbing harus berupa teks.',

            'nama.max' =>
                'Nama pembimbing maksimal 150 karakter.',

            'nip.string' =>
                'NIP harus berupa teks.',

            'nip.max' =>
                'NIP maksimal 50 karakter.',

            'nip.unique' =>
                'NIP tersebut sudah digunakan pembimbing lain.',


        ]);
    }

}
