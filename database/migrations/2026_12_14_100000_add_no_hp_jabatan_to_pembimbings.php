<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dicek dulu: kolom bisa saja sudah ditambahkan langsung di database.
        Schema::table('pembimbings', function (Blueprint $table) {
            if (! Schema::hasColumn('pembimbings', 'no_hp')) {
                $table->string('no_hp', 20)->nullable()->after('nip');
            }
            if (! Schema::hasColumn('pembimbings', 'jabatan')) {
                $table->string('jabatan', 150)->nullable()->after('no_hp');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pembimbings', function (Blueprint $table) {
            $table->dropColumn(['no_hp', 'jabatan']);
        });
    }
};
