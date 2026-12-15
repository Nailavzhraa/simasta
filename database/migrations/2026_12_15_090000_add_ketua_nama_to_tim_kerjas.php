<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('tim_kerjas', 'ketua_nama')) {
            Schema::table('tim_kerjas', function (Blueprint $table) {
                $table->string('ketua_nama', 255)->nullable()->after('nama');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tim_kerjas', 'ketua_nama')) {
            Schema::table('tim_kerjas', function (Blueprint $table) {
                $table->dropColumn('ketua_nama');
            });
        }
    }
};
