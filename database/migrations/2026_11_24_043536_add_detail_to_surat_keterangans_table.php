
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_keterangans', function (Blueprint $table) {
            $table->foreignId('pengajuan_id')
                ->constrained('pengajuans')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('jenis_surat')
                ->default('selesai_magang');

            $table->string('nomor_surat')->nullable();
            $table->date('tanggal_surat')->nullable();

            $table->string('nama_mahasiswa');
            $table->string('nim')->nullable();
            $table->string('nama_kampus')->nullable();
            $table->string('program_studi')->nullable();

            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();

            $table->string('nama_pembimbing')->nullable();

            $table->string('nama_penandatangan')->nullable();
            $table->string('jabatan_penandatangan')->nullable();
            $table->string('nip_penandatangan')->nullable();

            $table->string('file_path')->nullable();
            $table->text('file_url')->nullable();

            $table->text('deskripsi')->nullable();
            $table->text('catatan_admin')->nullable();

            $table->enum('status', [
                'draft',
                'terbit',
            ])->default('draft');

            $table->timestamp('diterbitkan_at')->nullable();

            $table->unique(
                ['pengajuan_id', 'jenis_surat'],
                'surat_pengajuan_jenis_unique'
            );

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('surat_keterangans', function (Blueprint $table) {
            $table->dropForeign(['pengajuan_id']);
            $table->dropForeign(['user_id']);

            $table->dropUnique('surat_pengajuan_jenis_unique');
            $table->dropIndex(['user_id', 'status']);

            $table->dropColumn([
                'pengajuan_id',
                'user_id',
                'jenis_surat',
                'nomor_surat',
                'tanggal_surat',
                'nama_mahasiswa',
                'nim',
                'nama_kampus',
                'program_studi',
                'tanggal_mulai',
                'tanggal_selesai',
                'nama_pembimbing',
                'nama_penandatangan',
                'jabatan_penandatangan',
                'nip_penandatangan',
                'file_path',
                'file_url',
                'deskripsi',
                'catatan_admin',
                'status',
                'diterbitkan_at',
            ]);
        });
    }
};
