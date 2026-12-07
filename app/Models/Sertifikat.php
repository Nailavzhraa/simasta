<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sertifikat extends Model
{
    protected $table = 'sertifikats';

    protected $fillable = [

        // Relasi mahasiswa dan pengajuan
        'pengajuan_id',
        'user_id',

        // Identitas sertifikat
        'nomor_sertifikat',
        'nama_penerima',
        'nama_instansi',

        // Informasi pelaksanaan magang
        'tanggal_mulai',
        'tanggal_selesai',
        'nama_pembimbing',

        // Informasi penandatangan
        'jabatan_penandatangan',
        'nama_penandatangan',
        'nip_penandatangan',

        // Dokumen sertifikat
        'file_path',
        'file_url',

        // Informasi tambahan
        'deskripsi',
        'catatan_admin',

        // Informasi penerbitan
        'status',
        'tanggal_terbit',
        'diterbitkan_at',
        'diterbitkan_oleh',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'tanggal_terbit' => 'date',
        'diterbitkan_at' => 'datetime',
    ];

    // Relasi pengajuan magang
    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class);
    }

    // Relasi akun mahasiswa
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Relasi admin penerbit sertifikat
    public function penerbit(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'diterbitkan_oleh'
        );
    }
}
