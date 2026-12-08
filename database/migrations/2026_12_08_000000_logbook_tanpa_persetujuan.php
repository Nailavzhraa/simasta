<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Logbook tanpa persetujuan:
 * - Logbook langsung berstatus "disetujui" saat dikirim; Admin hanya menolak
 *   (atau menghapus) kegiatan yang tidak sesuai.
 * - Kegiatan boleh mencakup beberapa hari (tanggal s.d. tanggal_selesai).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Enum lama (menunggu/ditinjau) di PostgreSQL berupa CHECK constraint.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE logbooks DROP CONSTRAINT IF EXISTS logbooks_status_check');
        }

        Schema::table('logbooks', function (Blueprint $table) {
            $table->string('status', 20)->default('disetujui')->change();
        });

        Schema::table('logbooks', function (Blueprint $table) {
            $table->date('tanggal_selesai')->nullable()->after('tanggal');
        });

        // Semua logbook lama dianggap disetujui.
        DB::table('logbooks')
            ->whereIn('status', ['menunggu', 'ditinjau'])
            ->update(['status' => 'disetujui']);
    }

    public function down(): void
    {
        DB::table('logbooks')->where('status', 'disetujui')->update(['status' => 'ditinjau']);
        DB::table('logbooks')->where('status', 'ditolak')->update(['status' => 'menunggu']);

        Schema::table('logbooks', function (Blueprint $table) {
            $table->dropColumn('tanggal_selesai');
        });

        Schema::table('logbooks', function (Blueprint $table) {
            $table->string('status', 20)->default('menunggu')->change();
        });
    }
};
