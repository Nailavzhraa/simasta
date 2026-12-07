<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use App\Models\SuratKeterangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SuratKeteranganController extends Controller
{
    /**
     * Mengambil pengajuan magang yang sudah diterima
     * milik mahasiswa yang sedang login.
     */
    private function pengajuanAktif(): Pengajuan
    {
        return Pengajuan::query()
            ->with([
                'user.mahasiswa',
                'divisi',
                'pembimbingRef',
            ])
            ->where('user_id', auth()->id())
            ->where('status', 'diterima')
            ->latest('updated_at')
            ->firstOrFail();
    }

    /**
     * Menampilkan halaman Surat Keterangan Mahasiswa.
     *
     * LoA ditampilkan sejak diajukan.
     * Surat selesai magang ditampilkan setelah diterbitkan.
     */
    public function index()
    {
        $pengajuan = $this->pengajuanAktif();

        $surat = SuratKeterangan::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('user_id', auth()->id())
            ->where(function ($query) {
                $query
                    ->where('jenis_surat', 'loa')
                    ->orWhere(function ($q) {
                        $q->where(
                            'jenis_surat',
                            'selesai_magang'
                        )->where(
                            'status',
                            'terbit'
                        );
                    });
            })
            ->latest('created_at')
            ->get();

        return view('mahasiswa.surat', [
            'pengajuan' => $pengajuan,
            'surat' => $surat,
        ]);
    }

    /**
     * Memproses permintaan LoA dari Mahasiswa.
     */
    public function ajukanLoa(Request $request)
    {
        $pengajuan = $this->pengajuanAktif();

        $data = $request->validate(
            [
                'keperluan' => [
                    'required',
                    'string',
                    'in:Administrasi kampus,Persyaratan akademik,Konfirmasi penerimaan magang,Lainnya',
                ],

                'deskripsi' => [
                    'required',
                    'string',
                    'min:10',
                    'max:3000',
                ],
            ],
            [
                'keperluan.required' =>
                    'Silakan pilih keperluan surat.',

                'keperluan.in' =>
                    'Keperluan surat tidak valid.',

                'deskripsi.required' =>
                    'Silakan isi deskripsi permintaan LoA.',

                'deskripsi.min' =>
                    'Deskripsi minimal 10 karakter.',

                'deskripsi.max' =>
                    'Deskripsi maksimal 3000 karakter.',
            ]
        );

        DB::transaction(function () use ($pengajuan, $data) {

            /**
             * Kunci baris pengajuan untuk menghindari
             * pengiriman dua permintaan secara bersamaan.
             */
            $pengajuanTerkunci = Pengajuan::query()
                ->with([
                    'user.mahasiswa',
                    'pembimbingRef',
                ])
                ->whereKey($pengajuan->id)
                ->where('user_id', auth()->id())
                ->where('status', 'diterima')
                ->lockForUpdate()
                ->firstOrFail();

            /**
             * Cek apakah mahasiswa sudah memiliki LoA.
             */
            $suratLama = SuratKeterangan::query()
                ->where(
                    'pengajuan_id',
                    $pengajuanTerkunci->id
                )
                ->where('jenis_surat', 'loa')
                ->first();

            if ($suratLama) {
                throw ValidationException::withMessages([
                    'keperluan' =>
                        'Permintaan LoA sudah tercatat. '
                        . 'Silakan menunggu proses Admin '
                        . 'atau menghubungi petugas BPS Kota Batu.',
                ]);
            }

            $user = $pengajuanTerkunci->user;

            $mahasiswa = $user?->mahasiswa;

            /**
             * Simpan permintaan ke tabel surat_keterangans.
             *
             * Status draft = Menunggu Admin.
             */
            SuratKeterangan::create([
                'pengajuan_id' =>
                    $pengajuanTerkunci->id,

                'user_id' =>
                    $pengajuanTerkunci->user_id,

                'jenis_surat' =>
                    'loa',

                'nama_mahasiswa' =>
                    $mahasiswa?->nama
                    ?: $user?->name
                    ?: 'Mahasiswa',

                'nim' =>
                    $mahasiswa?->nim,

                'nama_kampus' =>
                    $mahasiswa?->perguruan_tinggi,

                'program_studi' =>
                    $mahasiswa?->program_studi,

                'tanggal_mulai' =>
                    $pengajuanTerkunci->periode_mulai,

                'tanggal_selesai' =>
                    $pengajuanTerkunci->periode_selesai,

                'nama_pembimbing' =>
                    $pengajuanTerkunci
                        ->pembimbingRef?->nama,

                'deskripsi' =>
                    'Keperluan: '
                    . $data['keperluan']
                    . "\n\n"
                    . $data['deskripsi'],

                'status' =>
                    'draft',
            ]);
        });

        return redirect()
            ->route('mahasiswa.surat', [
                'tab' => 'loa',
            ])
            ->with(
                'success',
                'Permintaan LoA berhasil diajukan. '
                . 'Silakan menunggu proses Admin BPS Kota Batu.'
            );
    }
}
