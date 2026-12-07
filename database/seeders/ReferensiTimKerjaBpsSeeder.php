<?php

namespace Database\Seeders;

use App\Models\ReferensiTimKerja;
use App\Models\TimKerja;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReferensiTimKerjaBpsSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | 1. PASTIKAN DATABASE AKTIF
        |--------------------------------------------------------------------------
        */

        if (DB::connection()->getDatabaseName() !== 'simasta') {
            throw new RuntimeException(
                'Seeder hanya boleh dijalankan pada database simasta.'
            );
        }

        $this->command->info(
            'Memulai import referensi Tim Kerja BPS Kota Batu...'
        );

        /*
        |--------------------------------------------------------------------------
        | 2. BACA FILE JSON
        |--------------------------------------------------------------------------
        */

        $path = database_path(
            'data/master_tim_bps_kota_batu_2026.json'
        );

        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException(
                'File JSON tidak ditemukan atau tidak dapat dibaca: '.$path
            );
        }

        $data = json_decode(
            file_get_contents($path),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $this->command->info(
            'File JSON berhasil dibaca.'
        );

        /*
        |--------------------------------------------------------------------------
        | 3. VALIDASI DATA REFERENSI
        |--------------------------------------------------------------------------
        */

        if (
            (string) ($data['kode_satker'] ?? '') !== '3579'
            || ($data['tanggal_sk'] ?? null) !== '2026-10-01'
            || count($data['tim'] ?? []) !== 7
        ) {
            throw new RuntimeException(
                'Identitas atau jumlah tim pada file JSON tidak sesuai.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 4. MAPPING TIM KERJA EXISTING
        |--------------------------------------------------------------------------
        */

        $mapping = [

            'UMUM' => [
                'id' => 6,
                'nama' => 'Umum',
            ],

            'PRODUKSI' => [
                'id' => 5,
                'nama' => 'Statistik Produksi',
            ],

            'DISTRIBUSI' => [
                'id' => 4,
                'nama' => 'Statistik Distribusi',
            ],

            'SOSIAL' => [
                'id' => 3,
                'nama' => 'Statistik Sosial',
            ],

            'NERWILIS' => [
                'id' => 2,
                'nama' => 'Neraca Wilayah dan Analisis Statistik',
            ],

            'PLS' => [
                'id' => 8,
                'nama' => 'Pengolahan dan Layanan Statistik',
            ],

            'PSS_EPSS' => [
                'id' => 7,
                'nama' => 'Pembinaan Statistik Sektoral dan Evaluasi',
            ],

        ];

        /*
        |--------------------------------------------------------------------------
        | 5. VALIDASI KODE TIM KERJA
        |--------------------------------------------------------------------------
        */

        $kodeSumber = array_column($data['tim'], 'kode');

        $kodeMapping = array_keys($mapping);

        sort($kodeSumber);
        sort($kodeMapping);

        if ($kodeSumber !== $kodeMapping) {
            throw new RuntimeException(
                'Kode Tim Kerja dalam JSON tidak sesuai mapping.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 6. VALIDASI JUMLAH ANGGOTA MPH
        |--------------------------------------------------------------------------
        */

        $jumlahAnggota = collect($data['tim'])
            ->sum(fn ($tim) => count($tim['anggota'] ?? []));

        if ($jumlahAnggota !== 137) {
            throw new RuntimeException(
                'Jumlah baris anggota MPH tidak sesuai. '
                .'Ditemukan '.$jumlahAnggota.' baris, seharusnya 137.'
            );
        }

        $this->command->info(
            'Validasi berhasil: 7 tim dan 137 baris anggota MPH.'
        );

        /*
        |--------------------------------------------------------------------------
        | 7. PROSES IMPORT DATABASE
        |--------------------------------------------------------------------------
        */

        $baru = 0;

        $dilewati = 0;

        DB::transaction(function () use (
            $data,
            $mapping,
            &$baru,
            &$dilewati
        ) {

            foreach ($data['tim'] as $item) {

                $kode = $item['kode'];

                $target = $mapping[$kode];

                /*
                |--------------------------------------------------------------------------
                | CARI TIM KERJA YANG SUDAH ADA
                |--------------------------------------------------------------------------
                */

                $tim = TimKerja::query()
                    ->lockForUpdate()
                    ->find($target['id']);

                if (!$tim) {
                    throw new RuntimeException(
                        'Tim Kerja ID '.$target['id'].' tidak ditemukan.'
                    );
                }

                if ($tim->nama !== $target['nama']) {
                    throw new RuntimeException(
                        'Nama Tim Kerja ID '.$target['id']
                        .' tidak sesuai mapping.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | CEGAH DUPLIKASI REFERENSI
                |--------------------------------------------------------------------------
                */

                $existing = ReferensiTimKerja::query()
                    ->where('kode_satker', $data['kode_satker'])
                    ->where('kode_tim', $kode)
                    ->whereDate('tanggal_sk', $data['tanggal_sk'])
                    ->first();

                if ($existing) {

                    if (
                        (int) $existing->tim_kerja_id
                        !== (int) $tim->id
                    ) {
                        throw new RuntimeException(
                            'Referensi '.$kode
                            .' terhubung ke Tim Kerja yang berbeda.'
                        );
                    }

                    $dilewati++;

                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | SIMPAN REFERENSI SK DAN MPH
                |--------------------------------------------------------------------------
                */

                ReferensiTimKerja::create([

                    'tim_kerja_id' => $tim->id,

                    'kode_satker' => $data['kode_satker'],

                    'kode_tim' => $kode,

                    'nama_tim' => $item['nama'],

                    'ketua_nama' => $item['ketua_nama'],

                    'ketua_jabatan' =>
                        $item['ketua_jabatan'] ?? null,

                    'tanggal_sk' => $data['tanggal_sk'],

                    'halaman_sk' =>
                        $item['halaman_sk'] ?? null,

                    'sumber_sk' => $data['sumber_sk'],

                    'sumber_mph' => $data['sumber_mph'],

                    'judul_internal_mph' =>
                        $data['judul_internal_mph'] ?? null,

                    'sheet_mph' =>
                        $item['sheet_mph'] ?? null,

                    'ketua_mph' =>
                        $item['ketua_mph'] ?? null,

                    'anggota' => $item['anggota'],

                    'jumlah_baris_anggota' =>
                        count($item['anggota']),

                    'jobdesk_usulan' =>
                        $item['jobdesk_usulan'] ?? null,

                    'is_verified' => false,

                    'catatan_verifikasi' =>
                        'Referensi awal dari SK dan Excel MPH. '
                        .'Judul internal MPH mencantumkan tahun 2025, '
                        .'sedangkan nama file mencantumkan tahun 2026. '
                        .'Identitas dan keanggotaan pegawai perlu diverifikasi.',

                    'verified_at' => null,

                ]);

                $baru++;
            }

        });

        /*
        |--------------------------------------------------------------------------
        | 8. TAMPILKAN HASIL IMPORT
        |--------------------------------------------------------------------------
        */

        $this->command->newLine();

        $this->command->info(
            'Import referensi Tim Kerja BPS selesai.'
        );

        $this->command->info(
            'Referensi baru: '.$baru
        );

        $this->command->info(
            'Referensi sudah tersedia: '.$dilewati
        );

        $this->command->info(
            'Jumlah baris anggota sumber: '.$jumlahAnggota
        );

        $this->command->info(
            'Data Tim Kerja, pembimbing, dan penempatan lama tidak diubah.'
        );
    }
}
