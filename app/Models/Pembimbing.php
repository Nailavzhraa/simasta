<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pembimbing extends Model
{
    protected $table = 'pembimbings';

    protected $fillable = [
        'nama',
        'nip',
        'no_hp',
        'jabatan',
        'divisi_id',
        'tim_kerja_id',
    ];

    /**
     * Relasi Divisi lama.
     * Dipertahankan sementara selama masa transisi.
     */
    public function divisi(): BelongsTo
    {
        return $this->belongsTo(
            Divisi::class,
            'divisi_id'
        );
    }

    /**
     * Relasi utama Pembimbing ke Tim Kerja.
     */
    public function timKerja(): BelongsTo
    {
        return $this->belongsTo(
            TimKerja::class,
            'tim_kerja_id'
        );
    }

    /**
     * Daftar pengajuan mahasiswa yang dibimbing.
     */
    public function pengajuans(): HasMany
    {
        return $this->hasMany(
            Pengajuan::class,
            'pembimbing_id'
        );
    }
}
