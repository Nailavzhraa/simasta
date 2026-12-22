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
        // Aturan tunggal: pengajuan terbaru yang berstatus diterima (lihat User::pengajuanDiterima).
        $pengajuan = auth()->user()->pengajuanDiterima() ?? abort(404);

        return $pengajuan->loadMissing(['user.mahasiswa', 'timKerja', 'divisi', 'pembimbingRef']);
    }

    /**
     * Menampilkan halaman Surat Keterangan Mahasiswa.
     *
     * LoA dan Surat Selesai Magang sama-sama opsional:
     * keduanya ditampilkan sejak diajukan mahasiswa.
     */
    public function index()
    {
        $pengajuan = $this->pengajuanAktif();

        $surat = SuratKeterangan::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('user_id', auth()->id())
            ->whereIn('jenis_surat', ['loa', 'selesai_magang'])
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

        foreach (['tujuan_surat', 'fakultas', 'nomor_surat_kampus'] as $kolom) {
            if (is_string($request->input($kolom))) {
                $request->merge([$kolom => trim(preg_replace('/\s+/', ' ', $request->input($kolom)))]);
            }
        }

        // Isian ini yang tertulis di LoA (tujuan surat dan surat permohonan dari kampus).
        $data = $request->validate([
            'tujuan_surat' => ['required', 'string', 'max:150'],
            'fakultas' => ['nullable', 'string', 'max:150'],
            'nomor_surat_kampus' => ['required', 'string', 'max:150'],
            'tanggal_surat_kampus' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'deskripsi' => ['nullable', 'string', 'max:3000'],
        ], [
            'tujuan_surat.required' => 'Isi jabatan tujuan surat, misalnya Dekan.',
            'nomor_surat_kampus.required' => 'Isi nomor surat permohonan magang dari kampus.',
            'tanggal_surat_kampus.required' => 'Isi tanggal surat permohonan magang dari kampus.',
            'tanggal_surat_kampus.before_or_equal' => 'Tanggal surat permohonan tidak boleh melebihi hari ini.',
            'deskripsi.max' => 'Keterangan maksimal 3000 karakter.',
        ]);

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
                    'tujuan_surat' =>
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

                'jabatan_pembimbing' =>
                    $pengajuanTerkunci
                        ->pembimbingRef?->jabatan,

                'nip_pembimbing' =>
                    $pengajuanTerkunci
                        ->pembimbingRef?->nip,

                'tujuan_surat' => $data['tujuan_surat'],
                'fakultas' => $data['fakultas'] ?? null,
                'nomor_surat_kampus' => $data['nomor_surat_kampus'],
                'tanggal_surat_kampus' => $data['tanggal_surat_kampus'],

                'deskripsi' => filled($data['deskripsi'] ?? null)
                    ? $data['deskripsi']
                    : null,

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

    /**
     * Permintaan Surat Selesai Magang (opsional, sesuai aturan kampus).
     * Boleh diajukan kapan saja; Admin menerbitkannya setelah magang selesai.
     */
    public function ajukanSelesai(Request $request)
    {
        $pengajuan = $this->pengajuanAktif();

        $data = $request->validate([
            'deskripsi' => ['nullable', 'string', 'max:3000'],
        ], [
            'deskripsi.max' => 'Keterangan maksimal 3000 karakter.',
        ]);

        DB::transaction(function () use ($pengajuan, $data) {
            $p = Pengajuan::query()
                ->with(['user.mahasiswa', 'pembimbingRef'])
                ->whereKey($pengajuan->id)
                ->where('user_id', auth()->id())
                ->where('status', 'diterima')
                ->lockForUpdate()
                ->firstOrFail();

            if (SuratKeterangan::where('pengajuan_id', $p->id)->where('jenis_surat', 'selesai_magang')->exists()) {
                throw ValidationException::withMessages([
                    'deskripsi' => 'Permintaan Surat Selesai Magang sudah tercatat.',
                ]);
            }

            $mahasiswa = $p->user?->mahasiswa;

            SuratKeterangan::create([
                'pengajuan_id' => $p->id,
                'user_id' => $p->user_id,
                'jenis_surat' => 'selesai_magang',
                'nama_mahasiswa' => $mahasiswa?->nama ?: ($p->user?->name ?: 'Mahasiswa'),
                'nim' => $mahasiswa?->nim,
                'nama_kampus' => $mahasiswa?->perguruan_tinggi,
                'program_studi' => $mahasiswa?->program_studi,
                'tanggal_mulai' => $p->periode_mulai,
                'tanggal_selesai' => $p->periode_selesai,
                'nama_pembimbing' => $p->pembimbingRef?->nama,
                'jabatan_pembimbing' => $p->pembimbingRef?->jabatan,
                'nip_pembimbing' => $p->pembimbingRef?->nip,
                'deskripsi' => filled($data['deskripsi'] ?? null) ? $data['deskripsi'] : null,
                'status' => 'draft',
            ]);
        });

        return redirect()
            ->route('mahasiswa.surat', ['tab' => 'selesai'])
            ->with('success', 'Permintaan Surat Selesai Magang berhasil diajukan. Surat diterbitkan Admin setelah masa magangmu selesai.');
    }

    /**
     * Membuka PDF LoA milik mahasiswa yang sedang login.
     */
    public function loaPdf()
    {
        return $this->pdfMilikSendiri('loa');
    }

    /**
     * Membuka PDF Surat Selesai Magang milik mahasiswa yang sedang login.
     */
    public function selesaiPdf()
    {
        return $this->pdfMilikSendiri('selesai_magang');
    }

    private function pdfMilikSendiri(string $jenis)
    {
        $pengajuan = $this->pengajuanAktif();

        $surat = SuratKeterangan::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('user_id', auth()->id())
            ->where('jenis_surat', $jenis)
            ->where('status', 'terbit')
            ->firstOrFail();

        return \App\Http\Controllers\Admin\SuratKeteranganController::responsPdf($surat, request()->boolean('unduh'));
    }
}
