
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sertifikats', function (Blueprint $table) {

            // Identitas akademik pada sertifikat
            $table->string('nim', 50)
                ->nullable()
                ->after('nama_penerima');

            $table->string('nama_kampus')
                ->nullable()
                ->after('nim');

            $table->string('program_studi')
                ->nullable()
                ->after('nama_kampus');

            // Identitas dokumen Google Drive
            $table->string('google_drive_file_id')
                ->nullable()
                ->after('file_url');

            // Versi desain sertifikat
            $table->string('template_version', 50)
                ->nullable()
                ->after('template_id');

            // Admin yang menerbitkan sertifikat
            $table->foreignId('diterbitkan_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sertifikats', function (Blueprint $table) {

            $table->dropForeign(['diterbitkan_oleh']);

            $table->dropColumn([
                'nim',
                'nama_kampus',
                'program_studi',
                'google_drive_file_id',
                'template_version',
                'diterbitkan_oleh',
            ]);
        });
    }
};
