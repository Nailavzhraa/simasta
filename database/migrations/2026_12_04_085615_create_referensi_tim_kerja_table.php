
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referensi_tim_kerja', function (Blueprint $table) {

            $table->id();

            /*
            |--------------------------------------------------------------------------
            | RELASI TIM KERJA SIMASTA
            |--------------------------------------------------------------------------
            */

            $table->foreignId('tim_kerja_id')
                ->constrained('tim_kerjas')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | IDENTITAS SATKER DAN TIM
            |--------------------------------------------------------------------------
            */

            $table->string('kode_satker', 10);

            $table->string('kode_tim', 30);

            $table->string('nama_tim', 255);

            /*
            |--------------------------------------------------------------------------
            | REFERENSI KETUA TIM
            |--------------------------------------------------------------------------
            */

            $table->string('ketua_nama', 255);

            $table->string('ketua_jabatan', 255)
                ->nullable();

            $table->date('tanggal_sk');

            $table->unsignedSmallInteger('halaman_sk')
                ->nullable();

            $table->string('sumber_sk', 255);

            /*
            |--------------------------------------------------------------------------
            | REFERENSI MPH
            |--------------------------------------------------------------------------
            */

            $table->string('sumber_mph', 255);

            $table->string('judul_internal_mph', 255)
                ->nullable();

            $table->string('sheet_mph', 100)
                ->nullable();

            $table->json('ketua_mph')
                ->nullable();

            $table->json('anggota');

            $table->unsignedInteger('jumlah_baris_anggota')
                ->default(0);

            /*
            |--------------------------------------------------------------------------
            | TEMPLATE JOBDESK MAHASISWA
            |--------------------------------------------------------------------------
            */

            $table->text('jobdesk_usulan')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | STATUS VERIFIKASI
            |--------------------------------------------------------------------------
            */

            $table->boolean('is_verified')
                ->default(false);

            $table->text('catatan_verifikasi')
                ->nullable();

            $table->timestamp('verified_at')
                ->nullable();

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | MENCEGAH REFERENSI DUPLIKAT
            |--------------------------------------------------------------------------
            */

            $table->unique(
                ['kode_satker', 'kode_tim', 'tanggal_sk'],
                'referensi_tim_sk_unique'
            );

            $table->unique(
                ['tim_kerja_id', 'tanggal_sk'],
                'referensi_tim_id_sk_unique'
            );

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referensi_tim_kerja');
    }
};
