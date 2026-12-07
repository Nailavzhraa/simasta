<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use App\Models\PenilaianBerkas;
use App\Models\Sertifikat;
use App\Models\SuratKeterangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class PenilaianController extends Controller
{
    public function index(Request $request)
    {
        $query = Pengajuan::query()
            ->with(['user.mahasiswa', 'divisi', 'pembimbingRef', 'penilaianBerkas', 'sertifikat'])
            ->where('status', 'diterima')
            ->latest('updated_at');

        if ($request->filled('q')) {
            $keyword = trim((string) $request->input('q'));
            $query->whereHas('user', function ($q) use ($keyword) {
                $q->where(function ($userQuery) use ($keyword) {
                    $userQuery->where('name', 'like', "%{$keyword}%")
                        ->orWhere('email', 'like', "%{$keyword}%")
                        ->orWhereHas('mahasiswa', fn ($m) => $m->where('nim', 'like', "%{$keyword}%"));
                });
            });
        }

        if ($request->query('tab') === 'sertifikat') {
            $filter = $request->query('status');
            if ($filter === 'belum') $query->whereDoesntHave('sertifikat');
            if (in_array($filter, ['draft', 'terbit'], true)) $query->whereHas('sertifikat', fn ($q) => $q->where('status', $filter));
            if ($filter === 'siap') $query->where('status_pelaksanaan', 'selesai')->whereNotNull('tanggal_mulai_aktual')->whereNotNull('tanggal_selesai_aktual')->whereDoesntHave('sertifikat');
        } elseif ($request->filled('status')) {
            if ($request->status === 'belum') {
                $query->whereDoesntHave('penilaianBerkas');
            } elseif ($request->status === 'menunggu') {
                $query->whereHas('penilaianBerkas', fn ($q) => $q->where('status', 'menunggu_penilaian'));
            } elseif ($request->status === 'selesai') {
                $query->whereHas('penilaianBerkas', fn ($q) => $q->where('status', 'selesai'));
            }
        }

        $daftar = $query->paginate(10)->withQueryString();

        $statistik = [
            'siap' => Pengajuan::where('status','diterima')->where('status_pelaksanaan','selesai')->whereNotNull('tanggal_mulai_aktual')->whereNotNull('tanggal_selesai_aktual')->whereDoesntHave('sertifikat')->count(),
            'draft' => Sertifikat::where('status','draft')->whereHas('pengajuan', fn ($q) => $q->where('status','diterima'))->count(),
            'mahasiswa' => Pengajuan::query()->where('status', 'diterima')->distinct()->count('user_id'),
            'menunggu' => PenilaianBerkas::query()->where('status', 'menunggu_penilaian')
                ->whereHas('pengajuan', fn ($q) => $q->where('status', 'diterima'))->count(),
            'selesai' => PenilaianBerkas::query()->where('status', 'selesai')
                ->whereHas('pengajuan', fn ($q) => $q->where('status', 'diterima'))->count(),
            'sertifikat' => Sertifikat::query()->where('status', 'terbit')
                ->whereHas('pengajuan', fn ($q) => $q->where('status', 'diterima'))->count(),
            'pengajuan' => Pengajuan::query()->where('status', 'diterima')
                ->count(),
            'belum_sertifikat' => Pengajuan::query()
                ->where('status', 'diterima')
                ->whereDoesntHave('sertifikat')
                ->count(),
        ];

        $tab = in_array($request->query('tab'), ['penilaian', 'sertifikat', 'surat'], true)
            ? $request->query('tab') : 'penilaian';

        $suratRows = null;
        $suratStats = [];
        $suratPengajuans = collect();

        if ($tab === 'surat') {
            $suratQuery = SuratKeterangan::query()
                ->with(['pengajuan', 'user.mahasiswa'])
                ->whereHas('pengajuan', fn ($q) => $q->where('status', 'diterima'));

            $jenisSurat = $request->query('surat_jenis', 'semua');
            $statusSurat = $request->query('surat_status', 'semua');
            $cariSurat = trim((string) $request->query('surat_q', ''));

            if (in_array($jenisSurat, ['loa', 'selesai_magang'], true)) {
                $suratQuery->where('jenis_surat', $jenisSurat);
            }
            if (in_array($statusSurat, ['draft', 'terbit'], true)) {
                $suratQuery->where('status', $statusSurat);
            }
            if ($cariSurat !== '') {
                $suratQuery->where(function ($q) use ($cariSurat) {
                    $q->where('nama_mahasiswa', 'like', "%{$cariSurat}%")
                        ->orWhere('nim', 'like', "%{$cariSurat}%")
                        ->orWhere('nama_kampus', 'like', "%{$cariSurat}%")
                        ->orWhere('nomor_surat', 'like', "%{$cariSurat}%");
                });
            }

            $suratRows = $suratQuery->latest('created_at')
                ->paginate(10, ['*'], 'surat_page')->withQueryString();

            $suratStats = [
                'total' => SuratKeterangan::count(),
                'loa_menunggu' => SuratKeterangan::where('jenis_surat', 'loa')->where('status', 'draft')->count(),
                'selesai' => SuratKeterangan::where('jenis_surat', 'selesai_magang')->count(),
                'terbit' => SuratKeterangan::where('status', 'terbit')->count(),
            ];

            // Alur surat lama dipertahankan. Syarat magang selesai perlu audit terpisah.
            $sudahAda = SuratKeterangan::where('jenis_surat', 'selesai_magang')->pluck('pengajuan_id');
            $suratPengajuans = Pengajuan::query()
                ->with(['user.mahasiswa', 'pembimbingRef'])
                ->where('status', 'diterima')
                ->whereNotIn('id', $sudahAda)
                ->latest('updated_at')
                ->get();
        }

        return view('admin.penilaian.index', compact(
            'daftar', 'statistik', 'tab', 'suratRows', 'suratStats', 'suratPengajuans'
        ));
    }

    // Kompatibilitas dokumen lokal lama.
    public function unduhTemplate(PenilaianBerkas $berkas)
    {
        abort_unless($berkas->pengajuan?->status === 'diterima', 403);
        abort_unless($berkas->template_path, 404, 'Mahasiswa tidak mengunggah file template.');
        abort_unless(Storage::disk('local')->exists($berkas->template_path), 404, 'File template tidak ditemukan.');
        return Storage::disk('local')->download(
            $berkas->template_path,
            $berkas->template_nama ?: basename($berkas->template_path)
        );
    }

    private function validGoogleDrive(mixed $url): bool
    {
        if (!is_string($url) || $url === '') return false;
        $parts = parse_url($url);
        return is_array($parts)
            && strtolower($parts['scheme'] ?? '') === 'https'
            && in_array(strtolower($parts['host'] ?? ''), ['drive.google.com', 'docs.google.com'], true)
            && !isset($parts['user']) && !isset($parts['pass'])
            && (!isset($parts['port']) || $parts['port'] === 443);
    }

    public function kirimHasil(Request $request, Pengajuan $pengajuan)
    {
        abort_unless($pengajuan->status === 'diterima', 403, 'Pengajuan belum diterima.');

        $validator = Validator::make($request->all(), [
            'hasil_file' => ['prohibited'],
            'hasil_url' => ['required', 'string', 'url:https', 'max:2000'],
            'deskripsi_hasil' => ['nullable', 'string', 'max:3000'],
            'catatan_admin' => ['nullable', 'string', 'max:2000'],
        ], [
            'hasil_file.prohibited' => 'Pengiriman file langsung tidak tersedia. Gunakan link Google Drive.',
            'hasil_url.required' => 'Masukkan tautan Google Drive atau Google Docs.',
            'hasil_url.url' => 'Masukkan tautan HTTPS yang valid.',
        ]);

        $validator->after(function ($validator) use ($request) {
            if ($request->filled('hasil_url') && !$this->validGoogleDrive($request->input('hasil_url'))) {
                $validator->errors()->add('hasil_url', 'Gunakan tautan HTTPS Google Drive atau Google Docs.');
            }
        });
        $data = $validator->validate();

        DB::transaction(function () use ($pengajuan, $data) {
            // Urutan penguncian sama dengan controller Mahasiswa.
            $aktif = Pengajuan::query()->whereKey($pengajuan->id)
                ->where('status', 'diterima')->lockForUpdate()->firstOrFail();
            $berkas = PenilaianBerkas::query()->where('pengajuan_id', $aktif->id)
                ->lockForUpdate()->firstOrFail();
            abort_unless((int) $berkas->user_id === (int) $aktif->user_id, 403);
            abort_unless($berkas->template_path || $berkas->template_url, 422,
                'Mahasiswa belum mengirim dokumen penilaian.');

            // Jangan menghapus file lama; link adalah hasil baru.
            $berkas->hasil_url = $data['hasil_url'];
            $berkas->deskripsi_hasil = $data['deskripsi_hasil'] ?? null;
            $berkas->catatan_admin = $data['catatan_admin'] ?? null;
            $berkas->hasil_dikirim_at = now();
            $berkas->status = 'selesai';
            if (!$berkas->save()) {
                throw new \RuntimeException('Hasil penilaian gagal disimpan.');
            }
        });

        return redirect()->route('admin.penilaian.index', ['tab' => 'penilaian'])
            ->with('success', 'Hasil penilaian berhasil disimpan dan tersedia pada akun mahasiswa.');
    }
}
