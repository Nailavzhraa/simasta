<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {

            $divisis = DB::table('divisis')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $timKerjas = DB::table('tim_kerjas')
                ->lockForUpdate()
                ->get();

            /*
            |--------------------------------------------------------------------------
            | VALIDASI DATA SEBELUM MIGRASI
            |--------------------------------------------------------------------------
            */

            // Cegah penggabungan otomatis jika satu divisi
            // mempunyai lebih dari satu tim kerja lama.
            foreach ($divisis as $divisi) {

                if ($timKerjas->where(
                    'divisi_id',
                    $divisi->id
                )->count() > 1) {

                    throw new \RuntimeException(
                        'Divisi ID ' . $divisi->id .
                        ' memiliki lebih dari satu tim kerja. '
                        . 'Pemetaan manual diperlukan.'
                    );
                }

                if (mb_strlen($divisi->nama) > 150) {
                    throw new \RuntimeException(
                        'Nama divisi terlalu panjang: ' .
                        $divisi->nama
                    );
                }
            }

            // Cegah duplikasi nama tim kerja utama.
            $namaDivisi = $divisis->map(
                fn ($divisi) => mb_strtolower(
                    trim($divisi->nama)
                )
            );

            if ($namaDivisi->duplicates()->isNotEmpty()) {
                throw new \RuntimeException(
                    'Terdapat nama divisi yang sama. '
                    . 'Periksa pemetaan terlebih dahulu.'
                );
            }

            // Pastikan penempatan lama tidak memiliki
            // konflik antara divisi dan tim kerja.
            $pengajuans = DB::table('pengajuans')
                ->lockForUpdate()
                ->get();

            foreach ($pengajuans as $pengajuan) {

                if ($pengajuan->tim_kerja_id !== null) {

                    $timLama = $timKerjas->firstWhere(
                        'id',
                        $pengajuan->tim_kerja_id
                    );

                    if (
                        !$timLama ||
                        $timLama->divisi_id != $pengajuan->divisi_id
                    ) {
                        throw new \RuntimeException(
                            'Konflik penempatan pada pengajuan ID '
                            . $pengajuan->id
                        );
                    }
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 1. PINDAHKAN DATA DIVISI KE TIM KERJA
            |--------------------------------------------------------------------------
            */

            $mapping = [];

            foreach ($divisis as $divisi) {

                $timLama = $timKerjas->firstWhere(
                    'divisi_id',
                    $divisi->id
                );

                if ($timLama) {

                    // Pertahankan ID dan deskripsi lama.
                    DB::table('tim_kerjas')
                        ->where('id', $timLama->id)
                        ->update([
                            'nama' => $divisi->nama,
                            'jobdesk' => $divisi->jobdesk,
                            'updated_at' => now(),
                        ]);

                    $timKerjaId = $timLama->id;

                } else {

                    $timKerjaId = DB::table('tim_kerjas')
                        ->insertGetId([
                            'divisi_id' => $divisi->id,
                            'nama' => $divisi->nama,
                            'jobdesk' => $divisi->jobdesk,
                            'deskripsi' => null,
                            'created_at' => $divisi->created_at,
                            'updated_at' => now(),
                        ]);
                }

                $mapping[$divisi->id] = $timKerjaId;
            }

            /*
            |--------------------------------------------------------------------------
            | 2. PINDAHKAN RELASI PEMBIMBING DAN PENGAJUAN
            |--------------------------------------------------------------------------
            */

            foreach ($mapping as $divisiId => $timKerjaId) {

                DB::table('pembimbings')
                    ->where('divisi_id', $divisiId)
                    ->update([
                        'tim_kerja_id' => $timKerjaId,
                    ]);

                DB::table('pengajuans')
                    ->where('divisi_id', $divisiId)
                    ->update([
                        'tim_kerja_id' => $timKerjaId,
                    ]);
            }

            /*
            |--------------------------------------------------------------------------
            | 3. VALIDASI HASIL MIGRASI
            |--------------------------------------------------------------------------
            */

            $pembimbingBelumTerhubung = DB::table('pembimbings')
                ->whereNotNull('divisi_id')
                ->whereNull('tim_kerja_id')
                ->exists();

            $pengajuanBelumTerhubung = DB::table('pengajuans')
                ->whereNotNull('divisi_id')
                ->whereNull('tim_kerja_id')
                ->exists();

            if (
                $pembimbingBelumTerhubung ||
                $pengajuanBelumTerhubung
            ) {
                throw new \RuntimeException(
                    'Migrasi data belum lengkap. '
                    . 'Seluruh perubahan dibatalkan.'
                );
            }
        });
    }

    public function down(): void
    {
        // Rollback otomatis dinonaktifkan untuk
        // mencegah kehilangan relasi dan data lama.

        throw new \RuntimeException(
            'Migrasi data Tim Kerja tidak dapat di-rollback '
            . 'secara otomatis. Gunakan backup dan prosedur '
            . 'pemulihan data yang telah diperiksa.'
        );
    }
};
