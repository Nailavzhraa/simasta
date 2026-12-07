<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use App\Models\PenilaianBerkas;
use App\Models\Sertifikat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PenilaianController extends Controller
{
    private function pengajuanAktif(): Pengajuan
    {
        return Pengajuan::query()
            ->with(['divisi', 'pembimbingRef'])
            ->where('user_id', auth()->id())
            ->where('status', 'diterima')
            ->latest('updated_at')
            ->orderByDesc('id')
            ->firstOrFail();
    }

    private function validGoogleDrive(mixed $url): bool
    {
        if (!is_string($url) || $url === '') {
            return false;
        }

        $parts = parse_url($url);

        return is_array($parts)
            && strtolower($parts['scheme'] ?? '') === 'https'
            && !isset($parts['user'])
            && !isset($parts['pass'])
            && (!isset($parts['port']) || $parts['port'] === 443)
            && in_array(strtolower($parts['host'] ?? ''), [
                'drive.google.com', 'docs.google.com',
            ], true);
    }

    public function index()
    {
        $pengajuan = $this->pengajuanAktif();

        $berkas = PenilaianBerkas::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('user_id', auth()->id())
            ->first();

        $sertifikat = Sertifikat::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('user_id', auth()->id())
            ->where('status', 'terbit')
            ->first();

        return view('mahasiswa.penilaian', compact('pengajuan', 'berkas', 'sertifikat'));
    }

    public function kirimTemplate(Request $request)
    {
        $pengajuan = $this->pengajuanAktif();

        $validator = Validator::make($request->all(), [
            'template_file' => ['prohibited'],
            'template_url' => ['required', 'string', 'url:https', 'max:2000'],
            'deskripsi_template' => ['nullable', 'string', 'max:3000'],
            'catatan_mahasiswa' => ['nullable', 'string', 'max:2000'],
        ], [
            'template_file.prohibited' => 'Pengiriman file langsung tidak tersedia. Gunakan link Google Drive.',
            'template_url.required' => 'Masukkan link Google Drive atau Google Docs.',
            'template_url.url' => 'Masukkan tautan HTTPS yang valid.',
        ]);

        $validator->after(function ($validator) use ($request) {
            if ($request->filled('template_url') && !$this->validGoogleDrive($request->input('template_url'))) {
                $validator->errors()->add('template_url', 'Gunakan link HTTPS Google Drive atau Google Docs.');
            }
        });

        $data = $validator->validate();
        DB::transaction(function () use ($data, $pengajuan) {
            // Kunci pengajuan agar dua kiriman mahasiswa tidak membuat record baru bersamaan.
            Pengajuan::query()
                ->whereKey($pengajuan->id)
                ->where('user_id', auth()->id())
                ->where('status', 'diterima')
                ->lockForUpdate()
                ->firstOrFail();

            $berkas = PenilaianBerkas::query()
                ->where('pengajuan_id', $pengajuan->id)
                ->lockForUpdate()
                ->first();

            if ($berkas) {
                abort_unless((int) $berkas->user_id === (int) auth()->id(), 403);

                if ($berkas->status === 'selesai') {
                    throw ValidationException::withMessages([
                        'template_url' => 'Penilaian sudah selesai. Hubungi Admin jika memerlukan revisi.',
                    ]);
                }
            } else {
                $berkas = new PenilaianBerkas();
            }

            $berkas->pengajuan_id = $pengajuan->id;
            $berkas->user_id = auth()->id();

            // Dokumen lokal lama dipertahankan untuk riwayat. Pengiriman baru hanya via tautan.
            $berkas->template_url = $data['template_url'];
            $berkas->deskripsi_template = $data['deskripsi_template'] ?? null;
            $berkas->catatan_mahasiswa = $data['catatan_mahasiswa'] ?? null;
            $berkas->template_dikirim_at = now();
            $berkas->status = 'menunggu_penilaian';

            if (!$berkas->save()) {
                throw new \RuntimeException('Record penilaian gagal disimpan.');
            }
        });

        return redirect()->route('mahasiswa.penilaian')->with(
            'success',
            'Dokumen penilaian kampus berhasil dikirim ke Admin BPS Kota Batu.'
        );
    }

    public function unduhHasil(PenilaianBerkas $berkas)
    {
        abort_unless((int) $berkas->user_id === (int) auth()->id(), 403);

        $pengajuan = $this->pengajuanAktif();

        abort_unless((int) $berkas->pengajuan_id === (int) $pengajuan->id, 403);
        abort_unless($berkas->status === 'selesai' && $berkas->hasil_path, 404);
        abort_unless(Storage::disk('local')->exists($berkas->hasil_path), 404, 'File hasil penilaian tidak ditemukan.');

        return Storage::disk('local')->download(
            $berkas->hasil_path,
            $berkas->hasil_nama ?: basename($berkas->hasil_path)
        );
    }
}
