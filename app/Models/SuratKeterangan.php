<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratKeterangan extends Model
{
    protected $table = 'surat_keterangans';

    protected $fillable = [
        'pengajuan_id',
        'user_id',
        'jenis_surat',
        'nomor_surat',
        'tanggal_surat',

        'nama_mahasiswa',
        'nim',
        'nama_kampus',
        'program_studi',

        'tanggal_mulai',
        'tanggal_selesai',
        'nama_pembimbing',

        'nama_penandatangan',
        'jabatan_penandatangan',
        'nip_penandatangan',

        'file_path',
        'file_url',

        'deskripsi',
        'catatan_admin',

        'status',
        'diterbitkan_at',

        // Isian LoA
        'tujuan_surat',
        'fakultas',
        'nomor_surat_kampus',
        'tanggal_surat_kampus',
        'jabatan_pembimbing',
        'nip_pembimbing',
        'nama_tim_kerja',
    ];

    protected $casts = [
        'tanggal_surat' => 'date',
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'diterbitkan_at' => 'datetime',
        'tanggal_surat_kampus' => 'date',
    ];

    /** PDF surat buatan editor SIMASTA tersedia di server. */
    public function punyaPdf(): bool
    {
        return filled($this->file_path)
            && \Illuminate\Support\Facades\Storage::disk('local')->exists($this->file_path);
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
