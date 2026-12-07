
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penilaian_berkas', function (Blueprint $table) {
            $table->text('deskripsi_template')
                ->nullable()
                ->after('template_url');

            $table->text('deskripsi_hasil')
                ->nullable()
                ->after('hasil_url');
        });
    }

    public function down(): void
    {
        Schema::table('penilaian_berkas', function (Blueprint $table) {
            $table->dropColumn([
                'deskripsi_template',
                'deskripsi_hasil',
            ]);
        });
    }
};
