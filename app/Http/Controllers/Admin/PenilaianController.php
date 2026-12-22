<?php

namespace App\Http\Controllers\Admin;

use App\Support\Notif;
use App\Http\Controllers\Controller;
use App\Support\Tautan;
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
            ->with(['user.mahasiswa', 'timKerja', 'divisi', 'pembimbingRef', 'penilaianBerkas', 'sertifikat'])
            ->where('status', 'diterima')
            ->latest('updated_at');

        if ($request->filled('q')) {
            $keyword = trim((string) $request->input('q'));
            $cariSertifikat = $request->query('tab') === 'sertifikat';
            $query->where(function ($q) use ($keyword, $cariSertifikat) {
                $q->whereHas('user', function ($userQuery) use ($keyword) {
                    $userQuery->whereLike('name', "%{$keyword}%")
                        ->orWhereLike('email', "%{$keyword}%")
                        ->orWhereHas('mahasiswa', fn ($m) => $m->whereLike('nim', "%{$keyword}%"));
                });
                // Placeholder tab sertifikat menjanjikan pencarian nomor sertifikat.
                if ($cariSertifikat) {
                    $q->orWhereHas('sertifikat', fn ($c) => $c->whereLike('nomor_sertifikat', "%{$keyword}%"));
                }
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
        $jenisSurat = $request->query('jenis') === 'selesai' ? 'selesai' : 'loa';

        if ($tab === 'surat') {
            [$suratRows, $suratStats] = $this->dataSurat($request, $jenisSurat);
        }

        return view('admin.penilaian.index', compact(
            'daftar', 'statistik', 'tab', 'suratRows', 'suratStats', 'jenisSurat'
        ));
    }

    /**
     * Tabel Surat Keterangan per jenis (sub-tab LoA / Surat Selesai Magang).
     * Kedua surat opsional, jadi yang tampil hanya mahasiswa yang mengajukan.
     */
    private function dataSurat(Request $request, string $jenis): array
    {
        $jenisSurat = $jenis === 'selesai' ? 'selesai_magang' : 'loa';
        $punya = fn ($s) => $s->where('jenis_surat', $jenisSurat);

        $query = Pengajuan::query()
            ->with(['user.mahasiswa', 'timKerja', 'divisi', 'pembimbingRef', 'suratKeterangans'])
            ->where('status', 'diterima')
            ->whereHas('suratKeterangans', $punya)
            ->latest('updated_at');

        $cari = trim((string) $request->query('surat_q', ''));
        if ($cari !== '') {
            $query->where(function ($q) use ($cari, $jenisSurat) {
                $q->whereHas('user', function ($userQuery) use ($cari) {
                    $userQuery->whereLike('name', "%{$cari}%")
                        ->orWhereLike('email', "%{$cari}%")
                        ->orWhereHas('mahasiswa', fn ($m) => $m->whereLike('nim', "%{$cari}%")
                            ->orWhereLike('nama', "%{$cari}%")
                            ->orWhereLike('perguruan_tinggi', "%{$cari}%"));
                })->orWhereHas('suratKeterangans', fn ($s) => $s->where('jenis_surat', $jenisSurat)
                    ->whereLike('nomor_surat', "%{$cari}%"));
            });
        }

        $menunggu = fn ($s) => $s->where('jenis_surat', $jenisSurat)->where('status', 'draft');
        $terbit = fn ($s) => $s->where('jenis_surat', $jenisSurat)->where('status', 'terbit');

        match ($request->query('surat_status')) {
            'menunggu' => $query->whereHas('suratKeterangans', $menunggu),
            'siap' => $query->where('status_pelaksanaan', 'selesai')->whereHas('suratKeterangans', $menunggu),
            'belum_selesai' => $query->where('status_pelaksanaan', '!=', 'selesai')->whereHas('suratKeterangans', $menunggu),
            'terbit' => $query->whereHas('suratKeterangans', $terbit),
            default => null,
        };

        $rows = $query->paginate(10, ['*'], 'surat_page')->withQueryString();

        $dasar = fn () => SuratKeterangan::query()->where('jenis_surat', $jenisSurat)
            ->whereHas('pengajuan', fn ($q) => $q->where('status', 'diterima'));
        $stats = [
            'total' => $dasar()->count(),
            'menunggu' => $dasar()->where('status', 'draft')->count(),
            'terbit' => $dasar()->where('status', 'terbit')->count(),
        ];
        if ($jenisSurat === 'selesai_magang') {
            $stats['siap'] = $dasar()->where('status', 'draft')
                ->whereHas('pengajuan', fn ($q) => $q->where('status_pelaksanaan', 'selesai'))->count();
        } else {
            $stats['mahasiswa'] = Pengajuan::where('status', 'diterima')->count();
        }

        return [$rows, $stats];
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
        // Tidak lagi dibatasi Google Drive; cukup URL http/https yang aman.
        return Tautan::valid($url);
    }

    public function kirimHasil(Request $request, Pengajuan $pengajuan)
    {
        abort_unless($pengajuan->status === 'diterima', 403, 'Pengajuan belum diterima.');

        $validator = Validator::make($request->all(), [
            'hasil_file' => ['prohibited'],
            'hasil_url' => ['required', 'string', 'url:http,https', 'max:2000'],
            'deskripsi_hasil' => ['nullable', 'string', 'max:3000'],
            'catatan_admin' => ['nullable', 'string', 'max:2000'],
        ], [
            'hasil_file.prohibited' => 'Pengiriman file langsung tidak tersedia. Gunakan tautan dokumen.',
            'hasil_url.required' => 'Masukkan tautan dokumen hasil penilaian.',
            'hasil_url.url' => 'Masukkan tautan yang valid (diawali http:// atau https://).',
        ]);

        $validator->after(function ($validator) use ($request) {
            if ($request->filled('hasil_url') && !$this->validGoogleDrive($request->input('hasil_url'))) {
                $validator->errors()->add('hasil_url', 'Masukkan tautan yang valid (diawali http:// atau https://).');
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

        Notif::mahasiswa(
            $pengajuan->user_id,
            'Hasil Penilaian Tersedia',
            'Hasil penilaian magangmu dari BPS Kota Batu sudah tersedia. Silakan buka menu Penilaian & Sertifikat.',
            Notif::rute('mahasiswa.penilaian'),
            'success'
        );

        return redirect()->route('admin.penilaian.index', ['tab' => 'penilaian'])
            ->with('success', 'Hasil penilaian berhasil disimpan dan tersedia pada akun mahasiswa.');
    }
}
