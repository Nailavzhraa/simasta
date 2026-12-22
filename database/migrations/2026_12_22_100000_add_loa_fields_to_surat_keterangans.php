<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Isian surat buatan editor SIMASTA. LoA: tujuan surat dan surat permohonan kampus.
 * Surat Selesai Magang: tim kerja penempatan. Keduanya: identitas pembimbing lapangan.
 */
return new class extends Migration
{
    private array $kolom = [
        'tujuan_surat', 'fakultas', 'nomor_surat_kampus', 'tanggal_surat_kampus',
        'jabatan_pembimbing', 'nip_pembimbing', 'nama_tim_kerja',
    ];

    public function up(): void
    {
        Schema::table('surat_keterangans', function (Blueprint $table) {
            if (!Schema::hasColumn('surat_keterangans', 'tujuan_surat')) {
                $table->string('tujuan_surat', 150)->nullable();
            }
            if (!Schema::hasColumn('surat_keterangans', 'fakultas')) {
                $table->string('fakultas', 150)->nullable();
            }
            if (!Schema::hasColumn('surat_keterangans', 'nomor_surat_kampus')) {
                $table->string('nomor_surat_kampus', 150)->nullable();
            }
            if (!Schema::hasColumn('surat_keterangans', 'tanggal_surat_kampus')) {
                $table->date('tanggal_surat_kampus')->nullable();
            }
            if (!Schema::hasColumn('surat_keterangans', 'jabatan_pembimbing')) {
                $table->string('jabatan_pembimbing', 150)->nullable();
            }
            if (!Schema::hasColumn('surat_keterangans', 'nip_pembimbing')) {
                $table->string('nip_pembimbing', 50)->nullable();
            }
            if (!Schema::hasColumn('surat_keterangans', 'nama_tim_kerja')) {
                $table->string('nama_tim_kerja', 200)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('surat_keterangans', function (Blueprint $table) {
            foreach ($this->kolom as $kolom) {
                if (Schema::hasColumn('surat_keterangans', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
