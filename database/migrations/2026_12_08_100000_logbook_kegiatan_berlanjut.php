<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kegiatan yang belum selesai:
 * - berlanjut     : kegiatan masih berjalan dan akan dilanjutkan di hari lain.
 * - lanjutan_dari : id logbook pertama dari rangkaian kegiatan yang sama, agar
 *                   mahasiswa cukup memilih dari daftar tanpa mengetik ulang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('logbooks', function (Blueprint $table) {
            $table->boolean('berlanjut')->default(false)->after('link_bukti');
            $table->unsignedBigInteger('lanjutan_dari')->nullable()->after('berlanjut');
            $table->index('lanjutan_dari');
        });
    }

    public function down(): void
    {
        Schema::table('logbooks', function (Blueprint $table) {
            $table->dropIndex(['lanjutan_dari']);
            $table->dropColumn(['berlanjut', 'lanjutan_dari']);
        });
    }
};
