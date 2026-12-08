<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Tautan;
use App\Models\Pengajuan;
use App\Models\SuratKeterangan;
use App\Notifications\SuratKeteranganTerbitNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class SuratKeteranganController extends Controller
{
    private function validasiLink(Request $request): array
    {
        $data = $request->validate([
            'jenis_surat' => ['required', 'in:loa,selesai_magang'],
            'file_url' => ['required', 'url:http,https', 'max:2000'],
            'nomor_surat' => ['nullable', 'string', 'max:255'],
            'catatan_admin' => ['nullable', 'string', 'max:2000'],
        ], [
            'file_url.required' => 'Masukkan tautan dokumen surat.',
        ]);

        if (!Tautan::valid($data['file_url'])) {
            throw ValidationException::withMessages([
                'file_url' => 'Masukkan tautan surat yang valid (diawali http:// atau https://).',
            ]);
        }

        return $data;
    }

    private function ambilAtauBuat(Pengajuan $pengajuan, string $jenis): SuratKeterangan
    {
        $surat = SuratKeterangan::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('jenis_surat', $jenis)
            ->lockForUpdate()
            ->first();

        if ($surat) {
            return $surat;
        }

        if ($jenis === 'loa') {
            throw ValidationException::withMessages([
                'jenis_surat' => 'Mahasiswa belum mengajukan permintaan LoA.',
            ]);
        }

        $pengajuan->loadMissing(['user.mahasiswa', 'pembimbingRef']);
        $mahasiswa = $pengajuan->user?->mahasiswa;

        return new SuratKeterangan([
            'pengajuan_id' => $pengajuan->id,
            'user_id' => $pengajuan->user_id,
            'jenis_surat' => $jenis,
            'nama_mahasiswa' => $mahasiswa?->nama ?: ($pengajuan->user?->name ?: 'Mahasiswa'),
            'nim' => $mahasiswa?->nim,
            'nama_kampus' => $mahasiswa?->perguruan_tinggi,
            'program_studi' => $mahasiswa?->program_studi,
            'status' => 'draft',
        ]);
    }

    public function simpan(Request $request, Pengajuan $pengajuan)
    {
        abort_unless($pengajuan->status === 'diterima', 403, 'Pengajuan belum diterima.');
        $data = $this->validasiLink($request);

        DB::transaction(function () use ($pengajuan, $data) {
            $surat = $this->ambilAtauBuat($pengajuan, $data['jenis_surat']);
            if ($surat->status === 'terbit') {
                throw ValidationException::withMessages([
                    'file_url' => 'Surat sudah diterbitkan dan tidak dapat diubah melalui formulir ini.',
                ]);
            }
            $surat->file_url = $data['file_url'];
            $surat->status = 'draft';
            $surat->save();
        });

        return redirect()->route('admin.penilaian.index', ['tab' => 'surat'])
            ->with('success', 'Tautan surat berhasil disimpan sebagai draft.');
    }

    public function terbitkan(Request $request, Pengajuan $pengajuan)
    {
        abort_unless($pengajuan->status === 'diterima', 403, 'Pengajuan belum diterima.');
        $data = $this->validasiLink($request);

        // Surat selesai magang hanya untuk mahasiswa yang magangnya sudah selesai.
        if ($data['jenis_surat'] === 'selesai_magang' && $pengajuan->status_pelaksanaan !== 'selesai') {
            throw ValidationException::withMessages([
                'file_url' => 'Surat Selesai Magang hanya dapat diterbitkan setelah magang ditandai selesai di menu Penempatan.',
            ]);
        }

        $surat = DB::transaction(function () use ($pengajuan, $data) {
            $surat = $this->ambilAtauBuat($pengajuan, $data['jenis_surat']);
            if ($surat->status === 'terbit') {
                throw ValidationException::withMessages([
                    'file_url' => 'Surat ini sudah diterbitkan.',
                ]);
            }
            $surat->file_url = $data['file_url'];
            $surat->nomor_surat = $data['nomor_surat'] ?? $surat->nomor_surat;
            $surat->catatan_admin = $data['catatan_admin'] ?? $surat->catatan_admin;
            $surat->tanggal_surat ??= today();
            $surat->status = 'terbit';
            $surat->diterbitkan_at = now();
            $surat->save();
            return $surat;
        });

        // Penerbitan tetap sukses meskipun layanan notifikasi sedang bermasalah.
        try {
            $pengajuan->loadMissing('user');
            if ($pengajuan->user) {
                $pengajuan->user->notify(new SuratKeteranganTerbitNotification($surat));
            }
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim notifikasi surat SIMASTA', [
                'surat_id' => $surat->id,
                'message' => $e->getMessage(),
            ]);
        }

        return redirect()->route('admin.penilaian.index', ['tab' => 'surat'])
            ->with('success', 'Surat diterbitkan. Tautan surat sekarang tersedia di akun mahasiswa.');
    }
}
