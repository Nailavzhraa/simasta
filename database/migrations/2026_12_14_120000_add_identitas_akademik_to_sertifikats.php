<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Identitas akademik yang tercetak di sertifikat (editor sertifikat BPS).
     */
    public function up(): void
    {
        Schema::table('sertifikats', function (Blueprint $table) {
            if (! Schema::hasColumn('sertifikats', 'nim')) {
                $table->string('nim', 50)->nullable()->after('nama_penerima');
            }
            if (! Schema::hasColumn('sertifikats', 'nama_kampus')) {
                $table->string('nama_kampus', 150)->nullable()->after('nim');
            }
            if (! Schema::hasColumn('sertifikats', 'program_studi')) {
                $table->string('program_studi', 150)->nullable()->after('nama_kampus');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sertifikats', function (Blueprint $table) {
            $table->dropColumn(['nim', 'nama_kampus', 'program_studi']);
        });
    }
};
