<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sertifikats', function (Blueprint $table) {
            $table->text('file_url')
                ->nullable()
                ->after('file_path');

            $table->string('nama_pembimbing')
                ->nullable()
                ->after('tanggal_selesai');

            $table->text('deskripsi')
                ->nullable()
                ->after('file_url');

            $table->text('catatan_admin')
                ->nullable()
                ->after('deskripsi');
        });
    }

    public function down(): void
    {
        Schema::table('sertifikats', function (Blueprint $table) {
            $table->dropColumn([
                'file_url',
                'nama_pembimbing',
                'deskripsi',
                'catatan_admin',
            ]);
        });
    }
};
