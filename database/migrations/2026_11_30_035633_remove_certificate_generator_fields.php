
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | VALIDASI KEAMANAN DATA
        |--------------------------------------------------------------------------
        | Jangan menghapus data generator apabila masih digunakan.
        */

        $adaDataGenerator = DB::table('sertifikats')
            ->where(function ($query) {
                $query->whereNotNull('template_id')
                    ->orWhereNotNull('template_version')
                    ->orWhereNotNull('google_drive_file_id')
                    ->orWhereNotNull('nim')
                    ->orWhereNotNull('nama_kampus')
                    ->orWhereNotNull('program_studi');
            })
            ->exists();

        $adaTemplate = DB::table('sertifikat_templates')
            ->exists();

        if ($adaDataGenerator || $adaTemplate) {
            throw new \RuntimeException(
                'Migration dihentikan karena masih terdapat data Certificate Generator. Lakukan audit dan backup data terlebih dahulu.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 1. HAPUS FOREIGN KEY TEMPLATE
        |--------------------------------------------------------------------------
        */

        Schema::table('sertifikats', function (Blueprint $table) {

            $table->dropForeign(['template_id']);

        });

        /*
        |--------------------------------------------------------------------------
        | 2. HAPUS KOLOM CERTIFICATE GENERATOR
        |--------------------------------------------------------------------------
        */

        Schema::table('sertifikats', function (Blueprint $table) {

            $table->dropColumn([
                'template_id',
                'template_version',
                'google_drive_file_id',
                'nim',
                'nama_kampus',
                'program_studi',
            ]);

        });

        /*
        |--------------------------------------------------------------------------
        | 3. HAPUS TABEL TEMPLATE SERTIFIKAT
        |--------------------------------------------------------------------------
        */

        Schema::dropIfExists('sertifikat_templates');
    }

    public function down(): void
    {
        /*
        |--------------------------------------------------------------------------
        | 1. KEMBALIKAN STRUKTUR TABEL TEMPLATE
        |--------------------------------------------------------------------------
        */

        Schema::create('sertifikat_templates', function (Blueprint $table) {

            $table->id();

            $table->string('nama');
            $table->string('file_path');
            $table->string('file_asli')->nullable();
            $table->string('tipe_file')->nullable();

            $table->json('konfigurasi')->nullable();

            $table->boolean('is_active')->default(false);

            $table->timestamps();

        });

        /*
        |--------------------------------------------------------------------------
        | 2. KEMBALIKAN RELASI TEMPLATE
        |--------------------------------------------------------------------------
        */

        Schema::table('sertifikats', function (Blueprint $table) {

            $table->foreignId('template_id')
                ->nullable()
                ->after('user_id')
                ->constrained('sertifikat_templates')
                ->nullOnDelete();

        });

        /*
        |--------------------------------------------------------------------------
        | 3. KEMBALIKAN KOLOM CERTIFICATE GENERATOR
        |--------------------------------------------------------------------------
        */

        Schema::table('sertifikats', function (Blueprint $table) {

            $table->string('template_version', 50)
                ->nullable()
                ->after('template_id');

            $table->string('nim', 50)
                ->nullable()
                ->after('nama_penerima');

            $table->string('nama_kampus')
                ->nullable()
                ->after('nim');

            $table->string('program_studi')
                ->nullable()
                ->after('nama_kampus');

            $table->string('google_drive_file_id')
                ->nullable()
                ->after('file_url');

        });
    }
};
