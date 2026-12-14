<?php

namespace App\Http\Controllers\Admin;

use App\Support\Notif;
use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use App\Models\Sertifikat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SertifikatController extends Controller
{
    // ==========================================
    // VALIDASI STATUS PELAKSANAAN MAGANG
    // ==========================================

    private function eligible(Pengajuan $pengajuan): void
    {
        abort_unless(
            $pengajuan->status === 'diterima'
            && $pengajuan->status_pelaksanaan === 'selesai'
            && $pengajuan->tanggal_mulai_aktual
            && $pengajuan->tanggal_selesai_aktual
            && $pengajuan->tanggal_selesai_aktual
                ->gte($pengajuan->tanggal_mulai_aktual)
            && $pengajuan->tanggal_selesai_aktual
                ->lte(today()),
            422,
            'Mahasiswa belum menyelesaikan magang atau tanggal pelaksanaan tidak valid.'
        );
    }

    // ==========================================
    // VALIDASI ISIAN EDITOR SERTIFIKAT
    // ==========================================

    private function validasiData(Request $request, ?Sertifikat $sertifikat = null): array
    {
        $nomorUnik = Rule::unique('sertifikats', 'nomor_sertifikat');
        if ($sertifikat) {
            $nomorUnik->ignore($sertifikat->id);
        }

        foreach (['nama_penerima', 'nim', 'nama_kampus', 'program_studi', 'nomor_sertifikat', 'nama_instansi',
                     'jabatan_penandatangan', 'nama_penandatangan', 'nip_penandatangan'] as $kolom) {
            if (is_string($request->input($kolom))) {
                $request->merge([$kolom => trim(preg_replace('/\s+/', ' ', $request->input($kolom)))]);
            }
        }

        return $request->validate([
            'nama_penerima' => ['required', 'string', 'max:150'],
            'nim' => ['required', 'string', 'max:50'],
            'nama_kampus' => ['required', 'string', 'max:150'],
            'program_studi' => ['required', 'string', 'max:150'],
            'nomor_sertifikat' => ['required', 'string', 'max:100', $nomorUnik],
            'nama_instansi' => ['required', 'string', 'max:150'],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'tanggal_terbit' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_selesai', 'before_or_equal:today'],
            'jabatan_penandatangan' => ['required', 'string', 'max:150'],
            'nama_penandatangan' => ['required', 'string', 'max:150'],
            'nip_penandatangan' => ['nullable', 'string', 'max:50'],
        ], [
            'nama_penerima.required' => 'Nama mahasiswa wajib diisi.',
            'nim.required' => 'NIM wajib diisi.',
            'nama_kampus.required' => 'Perguruan tinggi wajib diisi.',
            'program_studi.required' => 'Jurusan / program studi wajib diisi.',
            'nomor_sertifikat.required' => 'Nomor sertifikat wajib diisi.',
            'nomor_sertifikat.unique' => 'Nomor sertifikat sudah dipakai sertifikat lain.',
            'nama_instansi.required' => 'Nama instansi wajib diisi.',
            'tanggal_mulai.required' => 'Masa mulai wajib diisi.',
            'tanggal_selesai.required' => 'Masa selesai wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Masa selesai tidak boleh sebelum masa mulai.',
            'tanggal_terbit.required' => 'Tanggal terbit wajib diisi.',
            'tanggal_terbit.after_or_equal' => 'Tanggal terbit tidak boleh sebelum masa selesai magang.',
            'tanggal_terbit.before_or_equal' => 'Tanggal terbit tidak boleh melebihi hari ini.',
            'jabatan_penandatangan.required' => 'Jabatan pejabat wajib diisi.',
            'nama_penandatangan.required' => 'Nama pejabat wajib diisi.',
        ]);
    }

    // ==========================================
    // TERBITKAN / PERBARUI SERTIFIKAT DARI EDITOR
    // ==========================================

    public function terbitkan(Request $request, Pengajuan $pengajuan)
    {
        return $this->simpan($request, $pengajuan, false);
    }

    public function perbarui(Request $request, Pengajuan $pengajuan)
    {
        return $this->simpan($request, $pengajuan, true);
    }

    private function simpan(Request $request, Pengajuan $pengajuan, bool $perbarui)
    {
        $baruTerbit = false;

        $sertifikat = DB::transaction(function () use ($request, $pengajuan, $perbarui, &$baruTerbit) {
            $p = Pengajuan::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();
            $this->eligible($p);

            $sertifikat = Sertifikat::where('pengajuan_id', $p->id)->lockForUpdate()->first();

            abort_if($sertifikat && (int) $sertifikat->user_id !== (int) $p->user_id, 409, 'Pemilik sertifikat tidak sesuai.');
            abort_if(!$perbarui && $sertifikat?->status === 'terbit', 409,
                'Sertifikat sudah diterbitkan. Gunakan tombol Perbarui.');
            abort_if($perbarui && $sertifikat?->status !== 'terbit', 409, 'Sertifikat belum pernah diterbitkan.');

            $data = $this->validasiData($request, $sertifikat);

            $baruTerbit = $sertifikat?->status !== 'terbit';
            $sertifikat ??= new Sertifikat();

            $sertifikat->pengajuan_id = $p->id;
            $sertifikat->user_id = $p->user_id;
            $sertifikat->nama_penerima = $data['nama_penerima'];
            $sertifikat->nim = $data['nim'];
            $sertifikat->nama_kampus = $data['nama_kampus'];
            $sertifikat->program_studi = $data['program_studi'];
            $sertifikat->nomor_sertifikat = $data['nomor_sertifikat'];
            $sertifikat->nama_instansi = $data['nama_instansi'];
            $sertifikat->tanggal_mulai = $data['tanggal_mulai'];
            $sertifikat->tanggal_selesai = $data['tanggal_selesai'];
            $sertifikat->tanggal_terbit = $data['tanggal_terbit'];
            $sertifikat->jabatan_penandatangan = $data['jabatan_penandatangan'];
            $sertifikat->nama_penandatangan = $data['nama_penandatangan'];
            $sertifikat->nip_penandatangan = $data['nip_penandatangan'] ?? null;
            // Sertifikat kini dibuat dari editor; tautan dokumen luar tidak dipakai lagi.
            $sertifikat->file_url = null;

            if ($baruTerbit) {
                $sertifikat->status = 'terbit';
                $sertifikat->diterbitkan_at = now();
                $sertifikat->diterbitkan_oleh = auth()->id();
            }

            $sertifikat->save();

            return $sertifikat;
        });

        if ($baruTerbit) {
            Notif::mahasiswa(
                $pengajuan->user_id,
                'Sertifikat Magang Terbit',
                'Selamat! Sertifikat magangmu dari BPS Kota Batu sudah terbit. Silakan buka menu Penilaian & Sertifikat untuk melihat dan mengunduh PDF.',
                Notif::rute('mahasiswa.penilaian', ['tab' => 'sertifikat']),
                'success'
            );
        }

        $pesan = $baruTerbit ? 'Sertifikat berhasil diterbitkan kepada mahasiswa.' : 'Sertifikat berhasil diperbarui.';

        if ($request->expectsJson()) {
            // Pesan tampil setelah halaman dimuat ulang oleh editor.
            session()->flash('success', $pesan);

            return response()->json([
                'pesan' => $pesan,
                'pdf_upload' => route('admin.sertifikat.pdf.simpan', $pengajuan->id),
                'kembali' => route('admin.penilaian.index', ['tab' => 'sertifikat']),
            ]);
        }

        return redirect()->route('admin.penilaian.index', ['tab' => 'sertifikat'])->with('success', $pesan);
    }

    // ==========================================
    // PDF SERTIFIKAT (dibuat di browser Admin saat disimpan)
    // ==========================================

    public function simpanPdf(Request $request, Pengajuan $pengajuan)
    {
        $sertifikat = Sertifikat::where('pengajuan_id', $pengajuan->id)->where('status', 'terbit')->firstOrFail();

        $request->validate([
            'pdf' => ['required', 'file', 'mimetypes:application/pdf', 'max:10240'],
        ], [
            'pdf.required' => 'File PDF sertifikat tidak terkirim.',
            'pdf.mimetypes' => 'File sertifikat harus berupa PDF.',
            'pdf.max' => 'File PDF sertifikat maksimal 10 MB.',
        ]);

        $path = 'sertifikat/sertifikat-' . $pengajuan->id . '.pdf';
        Storage::disk('local')->putFileAs('sertifikat', $request->file('pdf'), 'sertifikat-' . $pengajuan->id . '.pdf');

        $sertifikat->update(['file_path' => $path]);

        return response()->json(['pesan' => 'PDF sertifikat tersimpan.']);
    }

    public function lihatPdf(Pengajuan $pengajuan)
    {
        $sertifikat = Sertifikat::where('pengajuan_id', $pengajuan->id)->where('status', 'terbit')->firstOrFail();

        return self::responsPdf($sertifikat, request()->boolean('unduh'));
    }

    /** Kirim file PDF sertifikat; dipakai Admin dan mahasiswa pemiliknya. */
    public static function responsPdf(Sertifikat $sertifikat, bool $unduh = false)
    {
        abort_unless($sertifikat->file_path && Storage::disk('local')->exists($sertifikat->file_path), 404,
            'PDF sertifikat belum tersedia.');

        $nama = 'Sertifikat Magang - ' . Str::of($sertifikat->nama_penerima)->replaceMatches('/[^\pL\pN .-]+/u', '')->trim() . '.pdf';

        return Storage::disk('local')->response($sertifikat->file_path, $nama, [
            'Content-Type' => 'application/pdf',
        ], $unduh ? 'attachment' : 'inline');
    }
}
