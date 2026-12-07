<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Tambahkan jobdesk pada tabel Tim Kerja.
        Schema::table('tim_kerjas', function (Blueprint $table) {
            $table->text('jobdesk')
                ->nullable()
                ->after('nama');
        });

        // Tambahkan relasi Pembimbing ke Tim Kerja.
        Schema::table('pembimbings', function (Blueprint $table) {
            $table->foreignId('tim_kerja_id')
                ->nullable()
                ->after('divisi_id')
                ->constrained('tim_kerjas')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        // Cegah rollback apabila kolom baru sudah berisi data.
        if (
            DB::table('pembimbings')
                ->whereNotNull('tim_kerja_id')
                ->exists()
            ||
            DB::table('tim_kerjas')
                ->whereNotNull('jobdesk')
                ->exists()
        ) {
            throw new \RuntimeException(
                'Rollback dihentikan karena struktur Tim Kerja baru sudah memiliki data.'
            );
        }

        Schema::table('pembimbings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tim_kerja_id');
        });

        Schema::table('tim_kerjas', function (Blueprint $table) {
            $table->dropColumn('jobdesk');
        });
    }
};
