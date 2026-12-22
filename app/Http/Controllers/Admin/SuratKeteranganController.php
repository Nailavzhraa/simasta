<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use App\Models\SuratKeterangan;
use App\Notifications\SuratKeteranganTerbitNotification;
use App\Support\SuratDinas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Surat Diterima Magang (LoA) dan Surat Keterangan Selesai Magang.
 *
 * Keduanya opsional (diterbitkan hanya atas permintaan mahasiswa) dan dibuat
 * lewat editor surat: isian disimpan di sini, lalu PDF dibuat di browser Admin
 * dari pratinjau yang sama dan diunggah ke simpanPdf*.
 */
class SuratKeteranganController extends Controller
{
    private const JENIS = ['loa' => 'loa', 'selesai' => 'selesai_magang'];

    private function ambilPermintaan(Pengajuan $pengajuan, string $jenis): SuratKeterangan
    {
        $surat = SuratKeterangan::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('jenis_surat', $jenis)
            ->lockForUpdate()
            ->first();

        if ($surat) {
            return $surat;
        }

        // Kedua surat opsional: hanya diterbitkan bila mahasiswa memintanya.
        throw ValidationException::withMessages([
            'jenis_surat' => $jenis === 'loa'
                ? 'Mahasiswa belum mengajukan permintaan LoA.'
                : 'Mahasiswa belum mengajukan permintaan Surat Selesai Magang.',
        ]);
    }

    private function rapikan(Request $request, array $kolom): void
    {
        foreach ($kolom as $k) {
            if (is_string($request->input($k))) {
                $request->merge([$k => trim(preg_replace('/\s+/', ' ', $request->input($k)))]);
            }
        }
    }

    /** Aturan & pesan yang sama di kedua editor (nomor, tanggal, mahasiswa, pembimbing). */
    private function aturanUmum(): array
    {
        return [[
            'nomor_urut' => ['required', 'string', 'max:20', 'regex:/^[0-9A-Za-z.\-]+$/'],
            'kode_klasifikasi' => ['required', 'string', 'max:30', 'regex:/^[0-9A-Za-z.\-]+$/'],
            'tanggal_surat' => ['required', 'date_format:Y-m-d'],
            'nama_kampus' => ['required', 'string', 'max:150'],
            'nama_mahasiswa' => ['required', 'string', 'max:150'],
            'nim' => ['required', 'string', 'max:50'],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'jabatan_pembimbing' => ['nullable', 'string', 'max:150'],
            'nip_pembimbing' => ['nullable', 'string', 'max:50'],
            'catatan_admin' => ['nullable', 'string', 'max:2000'],
        ], [
            'nomor_urut.required' => 'Nomor urut surat wajib diisi.',
            'nomor_urut.regex' => 'Nomor urut hanya boleh angka/huruf.',
            'kode_klasifikasi.required' => 'Kode klasifikasi wajib diisi.',
            'kode_klasifikasi.regex' => 'Kode klasifikasi hanya boleh huruf, angka, dan titik.',
            'tanggal_surat.required' => 'Tanggal surat wajib diisi.',
            'nama_kampus.required' => 'Nama perguruan tinggi wajib diisi.',
            'nama_mahasiswa.required' => 'Nama mahasiswa wajib diisi.',
            'nim.required' => 'NIM wajib diisi.',
            'tanggal_mulai.required' => 'Tanggal mulai magang wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai magang wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]];
    }

    private function validasiLoa(Request $request): array
    {
        $this->rapikan($request, ['nomor_urut', 'kode_klasifikasi', 'tujuan_surat', 'nama_kampus', 'fakultas',
            'nomor_surat_kampus', 'nama_mahasiswa', 'nim', 'nama_pembimbing', 'jabatan_pembimbing', 'nip_pembimbing']);
        [$aturan, $pesan] = $this->aturanUmum();

        return $request->validate($aturan + [
            'tujuan_surat' => ['required', 'string', 'max:150'],
            'fakultas' => ['nullable', 'string', 'max:150'],
            'nomor_surat_kampus' => ['required', 'string', 'max:150'],
            'tanggal_surat_kampus' => ['required', 'date_format:Y-m-d', 'before_or_equal:tanggal_surat'],
            'nama_pembimbing' => ['required', 'string', 'max:150'],
        ], $pesan + [
            'tujuan_surat.required' => 'Tujuan surat (Yth.) wajib diisi.',
            'nomor_surat_kampus.required' => 'Nomor surat permohonan kampus wajib diisi.',
            'tanggal_surat_kampus.required' => 'Tanggal surat permohonan kampus wajib diisi.',
            'tanggal_surat_kampus.before_or_equal' => 'Tanggal surat permohonan tidak boleh setelah tanggal surat BPS.',
            'nama_pembimbing.required' => 'Nama pembimbing lapangan wajib diisi.',
        ]);
    }

    private function validasiSelesai(Request $request): array
    {
        $this->rapikan($request, ['nomor_urut', 'kode_klasifikasi', 'nama_kampus', 'program_studi', 'nama_mahasiswa',
            'nim', 'nama_tim_kerja', 'nama_pembimbing', 'jabatan_pembimbing', 'nip_pembimbing']);
        [$aturan, $pesan] = $this->aturanUmum();
        $aturan['tanggal_surat'][] = 'after_or_equal:tanggal_selesai';

        return $request->validate($aturan + [
            'program_studi' => ['required', 'string', 'max:150'],
            'nama_tim_kerja' => ['nullable', 'string', 'max:200'],
            'nama_pembimbing' => ['nullable', 'string', 'max:150'],
        ], $pesan + [
            'program_studi.required' => 'Program studi wajib diisi.',
            'tanggal_surat.after_or_equal' => 'Tanggal surat tidak boleh sebelum tanggal selesai magang.',
        ]);
    }

    /**
     * Simpan isian LoA dari editor lalu terbitkan (atau perbarui bila sudah terbit).
     */
    public function simpanLoa(Request $request, Pengajuan $pengajuan)
    {
        abort_unless($pengajuan->status === 'diterima', 403, 'Pengajuan belum diterima.');
        $data = $this->validasiLoa($request);

        return $this->simpan($pengajuan, 'loa', [
            'tujuan_surat' => $data['tujuan_surat'],
            'nama_kampus' => $data['nama_kampus'],
            'fakultas' => $data['fakultas'] ?? null,
            'nomor_surat_kampus' => $data['nomor_surat_kampus'],
            'tanggal_surat_kampus' => $data['tanggal_surat_kampus'],
        ], $data);
    }

    /**
     * Simpan isian Surat Selesai Magang dari editor lalu terbitkan (atau perbarui).
     * Hanya untuk mahasiswa yang magangnya sudah ditandai selesai.
     */
    public function simpanSelesai(Request $request, Pengajuan $pengajuan)
    {
        abort_unless($pengajuan->status === 'diterima', 403, 'Pengajuan belum diterima.');

        if (!SuratKeterangan::where('pengajuan_id', $pengajuan->id)->where('jenis_surat', 'selesai_magang')->exists()) {
            throw ValidationException::withMessages([
                'jenis_surat' => 'Mahasiswa belum mengajukan permintaan Surat Selesai Magang.',
            ]);
        }

        if ($pengajuan->status_pelaksanaan !== 'selesai') {
            throw ValidationException::withMessages([
                'jenis_surat' => 'Surat Selesai Magang hanya dapat diterbitkan setelah magang ditandai selesai di menu Penempatan.',
            ]);
        }

        $data = $this->validasiSelesai($request);

        return $this->simpan($pengajuan, 'selesai_magang', [
            'nama_kampus' => $data['nama_kampus'],
            'program_studi' => $data['program_studi'],
            'nama_tim_kerja' => $data['nama_tim_kerja'] ?? null,
        ], $data);
    }

    private function simpan(Pengajuan $pengajuan, string $jenis, array $khusus, array $data)
    {
        $baruTerbit = false;

        $surat = DB::transaction(function () use ($pengajuan, $jenis, $khusus, $data, &$baruTerbit) {
            $surat = $this->ambilPermintaan($pengajuan, $jenis);
            $baruTerbit = $surat->status !== 'terbit';

            $surat->fill($khusus + [
                'nomor_surat' => SuratDinas::nomor($data['nomor_urut'], $data['kode_klasifikasi'], $data['tanggal_surat']),
                'tanggal_surat' => $data['tanggal_surat'],
                'nama_mahasiswa' => $data['nama_mahasiswa'],
                'nim' => $data['nim'],
                'tanggal_mulai' => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'],
                'nama_pembimbing' => $data['nama_pembimbing'] ?? null,
                'jabatan_pembimbing' => $data['jabatan_pembimbing'] ?? null,
                'nip_pembimbing' => $data['nip_pembimbing'] ?? null,
                'catatan_admin' => $data['catatan_admin'] ?? null,
                // Penandatangan dikunci (config/sertifikat.php).
                'nama_penandatangan' => config('sertifikat.pejabat'),
                'jabatan_penandatangan' => config('sertifikat.jabatan'),
                'nip_penandatangan' => config('sertifikat.nip'),
                // Surat kini berupa PDF dari editor; tautan luar tidak dipakai lagi.
                'file_url' => null,
            ]);

            if ($baruTerbit) {
                $surat->status = 'terbit';
                $surat->diterbitkan_at = now();
            }

            $surat->save();

            return $surat;
        });

        if ($baruTerbit) {
            // Penerbitan tetap sukses meskipun layanan notifikasi sedang bermasalah.
            try {
                $pengajuan->loadMissing('user');
                $pengajuan->user?->notify(new SuratKeteranganTerbitNotification($surat));
            } catch (\Throwable $e) {
                Log::error('Gagal mengirim notifikasi surat SIMASTA', ['surat_id' => $surat->id, 'message' => $e->getMessage()]);
            }
        }

        $nama = $jenis === 'loa' ? 'LoA' : 'Surat Selesai Magang';
        $pesan = $baruTerbit ? "{$nama} berhasil diterbitkan kepada mahasiswa." : "{$nama} berhasil diperbarui.";
        session()->flash('success', $pesan);

        $kunci = array_search($jenis, self::JENIS, true);

        return response()->json([
            'pesan' => $pesan,
            'pdf_upload' => route("admin.surat.{$kunci}.pdf.simpan", $pengajuan->id),
            'kembali' => route('admin.penilaian.index', ['tab' => 'surat', 'jenis' => $kunci]),
        ]);
    }

    // ==========================================
    // PDF SURAT (dibuat di browser Admin saat disimpan)
    // ==========================================

    public function simpanPdfLoa(Request $request, Pengajuan $pengajuan)
    {
        return $this->simpanPdf($request, $pengajuan, 'loa');
    }

    public function simpanPdfSelesai(Request $request, Pengajuan $pengajuan)
    {
        return $this->simpanPdf($request, $pengajuan, 'selesai');
    }

    public function lihatPdfLoa(Pengajuan $pengajuan)
    {
        return self::responsPdf($this->suratTerbit($pengajuan, 'loa'), request()->boolean('unduh'));
    }

    public function lihatPdfSelesai(Pengajuan $pengajuan)
    {
        return self::responsPdf($this->suratTerbit($pengajuan, 'selesai'), request()->boolean('unduh'));
    }

    private function suratTerbit(Pengajuan $pengajuan, string $kunci): SuratKeterangan
    {
        return SuratKeterangan::where('pengajuan_id', $pengajuan->id)
            ->where('jenis_surat', self::JENIS[$kunci])->where('status', 'terbit')->firstOrFail();
    }

    private function simpanPdf(Request $request, Pengajuan $pengajuan, string $kunci)
    {
        $surat = $this->suratTerbit($pengajuan, $kunci);

        $request->validate([
            'pdf' => ['required', 'file', 'mimetypes:application/pdf', 'max:10240'],
        ], [
            'pdf.required' => 'File PDF surat tidak terkirim.',
            'pdf.mimetypes' => 'File surat harus berupa PDF.',
            'pdf.max' => 'File PDF surat maksimal 10 MB.',
        ]);

        $nama = $kunci . '-' . $pengajuan->id . '.pdf';
        Storage::disk('local')->putFileAs('surat', $request->file('pdf'), $nama);
        $surat->update(['file_path' => 'surat/' . $nama]);

        return response()->json(['pesan' => 'PDF surat tersimpan.']);
    }

    /** Kirim file PDF surat; dipakai Admin dan mahasiswa pemiliknya. */
    public static function responsPdf(SuratKeterangan $surat, bool $unduh = false)
    {
        abort_unless($surat->punyaPdf(), 404, 'PDF surat belum tersedia.');

        $judul = $surat->jenis_surat === 'loa' ? 'Surat Diterima Magang' : 'Surat Selesai Magang';
        $nama = $judul . ' - ' . Str::of($surat->nama_mahasiswa)->replaceMatches('/[^\pL\pN .-]+/u', '')->trim() . '.pdf';

        return Storage::disk('local')->response($surat->file_path, $nama, [
            'Content-Type' => 'application/pdf',
        ], $unduh ? 'attachment' : 'inline');
    }
}
