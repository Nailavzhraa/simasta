<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TimKerja extends Model
{
    protected $table = 'tim_kerjas';

    protected $fillable = [
        'divisi_id',
        'nama',
        'ketua_nama',
        'jobdesk',
        'deskripsi',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELASI DIVISI LAMA
    |--------------------------------------------------------------------------
    */

    public function divisi(): BelongsTo
    {
        return $this->belongsTo(
            Divisi::class,
            'divisi_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI PEMBIMBING MAGANG
    |--------------------------------------------------------------------------
    */

    public function pembimbings(): HasMany
    {
        return $this->hasMany(
            Pembimbing::class,
            'tim_kerja_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI PENGAJUAN MAHASISWA
    |--------------------------------------------------------------------------
    */

    public function pengajuans(): HasMany
    {
        return $this->hasMany(
            Pengajuan::class,
            'tim_kerja_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SELURUH RIWAYAT REFERENSI TIM
    |--------------------------------------------------------------------------
    */

    public function referensiTimKerjas(): HasMany
    {
        return $this->hasMany(
            ReferensiTimKerja::class,
            'tim_kerja_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | REFERENSI TIM TERBARU
    |--------------------------------------------------------------------------
    */

    /** Ketua tim: isian admin, atau dari referensi SK bila belum diisi. */
    public function getKetuaAttribute(): ?string
    {
        return $this->ketua_nama ?: $this->referensiTerbaru?->ketua_nama;
    }

    public function referensiTerbaru(): HasOne
    {
        return $this->hasOne(
            ReferensiTimKerja::class,
            'tim_kerja_id'
        )->ofMany([
            'tanggal_sk' => 'max',
            'id' => 'max',
        ]);
    }
}
