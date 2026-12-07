<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferensiTimKerja extends Model
{
    protected $table = 'referensi_tim_kerja';

    protected $fillable = [
        'tim_kerja_id',

        'kode_satker',
        'kode_tim',
        'nama_tim',

        'ketua_nama',
        'ketua_jabatan',

        'tanggal_sk',
        'halaman_sk',
        'sumber_sk',

        'sumber_mph',
        'judul_internal_mph',
        'sheet_mph',

        'ketua_mph',
        'anggota',
        'jumlah_baris_anggota',

        'jobdesk_usulan',

        'is_verified',
        'catatan_verifikasi',
        'verified_at',
    ];

    protected $casts = [
        'tanggal_sk' => 'date',

        'halaman_sk' => 'integer',

        'ketua_mph' => 'array',

        'anggota' => 'array',

        'jumlah_baris_anggota' => 'integer',

        'is_verified' => 'boolean',

        'verified_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELASI TIM KERJA
    |--------------------------------------------------------------------------
    */

    public function timKerja(): BelongsTo
    {
        return $this->belongsTo(
            TimKerja::class,
            'tim_kerja_id'
        );
    }
}
