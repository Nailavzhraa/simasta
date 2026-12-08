<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Mahasiswa extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'nama',
        'nim',
        'email',
        'no_telepon',
        'no_wa',
        'perguruan_tinggi',
        'program_studi',
        'semester',
        'tahun_angkatan',
        'alamat',
        'kelurahan_kampus',
        'kecamatan_kampus',
        'kota',
        'dosen_pembimbing',
        'no_telp_dosen',
        'no_wa_dosen',
        // tambahan untuk halaman profil
        'nik',
        'jenis_kelamin',
        'alamat_ktp',
        'provinsi',
        'kecamatan',
        'kelurahan',
        'alamat_kampus',

         // Foto profil mahasiswa
        'foto',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * URL foto profil, satu-satunya sumber untuk semua halaman.
     *
     * Memakai asset() (host permintaan saat ini), bukan APP_URL,
     * agar foto tetap tampil di alamat lokal maupun domain produksi.
     * Path yang mencurigakan diabaikan.
     */
    public function getFotoUrlAttribute(): ?string
    {
        $path = ltrim(str_replace('\\', '/', trim((string) $this->foto)), '/');

        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        if ($path === '' || str_contains($path, '..') || str_contains($path, ':')) {
            return null;
        }

        return asset('storage/' . $path);
    }
}