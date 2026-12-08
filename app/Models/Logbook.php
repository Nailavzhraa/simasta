<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Logbook extends Model
{
    protected $table = 'logbooks';

    // Logbook tanpa persetujuan: kegiatan langsung disetujui saat dikirim.
    // Admin hanya menolak (atau menghapus) kegiatan yang tidak sesuai.
    public const DISETUJUI = 'disetujui';
    public const DITOLAK = 'ditolak';

    protected $fillable = [
        'user_id',
        'pengajuan_id',
        'tanggal',
        'tanggal_selesai',
        'kegiatan',
        'capaian',
        'link_bukti',
        'berlanjut',
        'lanjutan_dari',
        'pembelajaran',
        'kendala',
        'status',
        'catatan_admin',
        'ditinjau_at',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'tanggal_selesai' => 'date',
        'ditinjau_at' => 'datetime',
        'berlanjut' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class);
    }

    /**
     * Tanggal terakhir kegiatan (kegiatan bisa mencakup beberapa hari).
     */
    public function getTanggalAkhirAttribute(): ?Carbon
    {
        return $this->tanggal_selesai ?? $this->tanggal;
    }

    /**
     * Contoh: "03 Mar 2026" atau "01 Mar – 03 Mar 2026".
     */
    public function getRentangLabelAttribute(): string
    {
        if (!$this->tanggal) {
            return '-';
        }

        if ($this->tanggal_selesai && !$this->tanggal_selesai->isSameDay($this->tanggal)) {
            return $this->tanggal->translatedFormat('d M') . ' – ' . $this->tanggal_selesai->translatedFormat('d M Y');
        }

        return $this->tanggal->translatedFormat('d M Y');
    }

    /**
     * Id rangkaian kegiatan: logbook pertama, atau dirinya sendiri.
     */
    public function getRangkaianIdAttribute(): int
    {
        return (int) ($this->lanjutan_dari ?? $this->id);
    }

    public function getDitolakAttribute(): bool
    {
        return $this->status === self::DITOLAK;
    }

    /**
     * Logbook yang (sebagian) jatuh pada rentang tanggal tertentu.
     */
    public function scopeDalamRentang($query, string $mulai, string $akhir)
    {
        // whereDate: kolom bisa tersimpan sebagai "Y-m-d H:i:s" (mis. SQLite).
        return $query
            ->whereDate('tanggal', '<=', $akhir)
            ->where(function ($q) use ($mulai) {
                $q->whereDate('tanggal', '>=', $mulai)
                    ->orWhereDate('tanggal_selesai', '>=', $mulai);
            });
    }

    /**
     * Daftar tanggal Y-m-d yang dicakup kegiatan ini.
     */
    public function daftarTanggal(): array
    {
        if (!$this->tanggal) {
            return [];
        }

        $hasil = [];
        $akhir = $this->tanggal_akhir;

        for ($tgl = $this->tanggal->copy(); $tgl->lte($akhir); $tgl->addDay()) {
            $hasil[] = $tgl->toDateString();
        }

        return $hasil;
    }

    /**
     * Data ringkas untuk kalender dan modal (JSON).
     */
    public function untukKalender(): array
    {
        return [
            'id' => $this->id,
            'tanggal' => $this->tanggal?->toDateString(),
            'tanggal_selesai' => $this->tanggal_selesai?->toDateString(),
            'rentang' => $this->rentang_label,
            'kegiatan' => $this->kegiatan,
            'capaian' => $this->capaian,
            'link_bukti' => $this->link_bukti,
            'berlanjut' => (bool) $this->berlanjut,
            'lanjutan' => $this->lanjutan_dari !== null,
            'rangkaian' => $this->rangkaian_id,
            'status' => $this->status,
            'catatan_admin' => $this->catatan_admin,
            'ditinjau_at' => $this->ditinjau_at?->format('d/m/Y H:i'),
        ];
    }
}
