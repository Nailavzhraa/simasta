<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use App\Models\Sertifikat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
    // VALIDASI LINK GOOGLE DRIVE
    // ==========================================

    private function validGoogleDrive(string $url): bool
    {
        $parts = parse_url($url);

        if ($parts === false) {
            return false;
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';

        if (
            $scheme !== 'https'
            || $host !== 'drive.google.com'
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['port'])
        ) {
            return false;
        }

        // Mendukung link file Google Drive:
        // https://drive.google.com/file/d/FILE_ID/view

        if (preg_match(
            '~^/file/d/[A-Za-z0-9_-]+(?:/view|/preview)?/?$~D',
            $path
        )) {
            return true;
        }

        // Mendukung link Google Drive:
        // https://drive.google.com/open?id=FILE_ID

        if ($path === '/open') {
            parse_str($parts['query'] ?? '', $query);

            return isset($query['id'])
                && is_string($query['id'])
                && preg_match(
                    '/^[A-Za-z0-9_-]+$/D',
                    $query['id']
                ) === 1;
        }

        return false;
    }

    // ==========================================
    // VALIDASI FORM SERTIFIKAT
    // ==========================================

    private function validasiData(
        Request $request,
        Pengajuan $pengajuan,
        ?Sertifikat $sertifikat = null
    ): array {

        $nomorUnik = Rule::unique(
            'sertifikats',
            'nomor_sertifikat'
        );

        if ($sertifikat) {
            $nomorUnik->ignore($sertifikat->id);
        }

        return $request->validate([

            'nomor_sertifikat' => [
                'required',
                'string',
                'max:255',
                $nomorUnik,
            ],

            'tanggal_terbit' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:' .
                    $pengajuan->tanggal_selesai_aktual
                        ->format('Y-m-d'),
                'before_or_equal:today',
            ],

            'file_url' => [
                'bail',
                'required',
                'string',
                'url',
                'max:2000',

                function ($attribute, $value, $fail) {
                    if (!$this->validGoogleDrive($value)) {
                        $fail(
                            'Link sertifikat harus berupa tautan file Google Drive yang valid.'
                        );
                    }
                },
            ],

            'deskripsi' => [
                'nullable',
                'string',
                'max:2000',
            ],

        ], [

            'nomor_sertifikat.required' =>
                'Nomor sertifikat wajib diisi.',

            'nomor_sertifikat.unique' =>
                'Nomor sertifikat sudah digunakan.',

            'tanggal_terbit.required' =>
                'Tanggal terbit wajib diisi.',

            'tanggal_terbit.after_or_equal' =>
                'Tanggal terbit tidak boleh sebelum magang selesai.',

            'tanggal_terbit.before_or_equal' =>
                'Tanggal terbit tidak boleh melebihi hari ini.',

            'file_url.required' =>
                'Link Google Drive sertifikat wajib diisi.',

            'file_url.url' =>
                'Format link Google Drive tidak valid.',

        ]);
    }

    // ==========================================
    // TERBITKAN SERTIFIKAT
    // ==========================================

    public function terbitkan(
        Request $request,
        Pengajuan $pengajuan
    ) {

        DB::transaction(function () use (
            $request,
            $pengajuan
        ) {

            $p = Pengajuan::with('user.mahasiswa')
                ->whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->eligible($p);

            $sertifikat = Sertifikat::where(
                'pengajuan_id',
                $p->id
            )
                ->lockForUpdate()
                ->first();

            abort_if(
                $sertifikat?->status === 'terbit',
                409,
                'Sertifikat sudah diterbitkan. Gunakan fitur perbarui sertifikat.'
            );

            abort_if(
                $sertifikat
                && (int) $sertifikat->user_id
                    !== (int) $p->user_id,
                409,
                'Pemilik sertifikat tidak sesuai.'
            );

            $data = $this->validasiData(
                $request,
                $p,
                $sertifikat
            );

            $namaPenerima =
                $p->user?->mahasiswa?->nama
                ?: $p->user?->name;

            abort_if(
                blank($namaPenerima),
                422,
                'Nama mahasiswa belum tersedia.'
            );

            $sertifikat ??= new Sertifikat();

            // Relasi mahasiswa
            $sertifikat->pengajuan_id = $p->id;
            $sertifikat->user_id = $p->user_id;

            // Identitas penerima
            $sertifikat->nama_penerima = $namaPenerima;
            $sertifikat->nama_instansi = 'BPS Kota Batu';

            // Data pelaksanaan magang
            $sertifikat->tanggal_mulai =
                $p->tanggal_mulai_aktual;

            $sertifikat->tanggal_selesai =
                $p->tanggal_selesai_aktual;

            // Informasi sertifikat
            $sertifikat->nomor_sertifikat =
                $data['nomor_sertifikat'];

            $sertifikat->tanggal_terbit =
                $data['tanggal_terbit'];

            $sertifikat->file_url =
                $data['file_url'];

            $sertifikat->deskripsi =
                $data['deskripsi'] ?? null;

            // Status penerbitan
            $sertifikat->status = 'terbit';
            $sertifikat->diterbitkan_at = now();
            $sertifikat->diterbitkan_oleh = auth()->id();

            $sertifikat->save();

        });

        return redirect()
            ->route('admin.penilaian.index', [
                'tab' => 'sertifikat',
            ])
            ->with(
                'success',
                'Sertifikat berhasil diterbitkan kepada mahasiswa.'
            );
    }

    // ==========================================
    // PERBARUI SERTIFIKAT YANG SUDAH TERBIT
    // ==========================================

    public function perbarui(
        Request $request,
        Pengajuan $pengajuan
    ) {

        DB::transaction(function () use (
            $request,
            $pengajuan
        ) {

            $p = Pengajuan::whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->eligible($p);

            $sertifikat = Sertifikat::where(
                'pengajuan_id',
                $p->id
            )
                ->where('status', 'terbit')
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                (int) $sertifikat->user_id
                    !== (int) $p->user_id,
                409,
                'Pemilik sertifikat tidak sesuai.'
            );

            $data = $this->validasiData(
                $request,
                $p,
                $sertifikat
            );

            $sertifikat->update([

                'nomor_sertifikat' =>
                    $data['nomor_sertifikat'],

                'tanggal_terbit' =>
                    $data['tanggal_terbit'],

                'file_url' =>
                    $data['file_url'],

                'deskripsi' =>
                    $data['deskripsi'] ?? null,

            ]);

        });

        return redirect()
            ->route('admin.penilaian.index', [
                'tab' => 'sertifikat',
            ])
            ->with(
                'success',
                'Sertifikat berhasil diperbarui.'
            );
    }
}
