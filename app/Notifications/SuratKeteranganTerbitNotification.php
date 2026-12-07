<?php

namespace App\Notifications;

use App\Models\SuratKeterangan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SuratKeteranganTerbitNotification extends Notification
{
    use Queueable;

    public function __construct(
        public SuratKeterangan $surat
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'success',
            'jenis' => 'surat_keterangan_terbit',
            'title' => 'Surat Keterangan Selesai Magang Terbit',
            'message' =>
                'Surat Keterangan Selesai Magang dari BPS Kota Batu sudah diterbitkan. Silakan buka menu Surat Keterangan untuk melihat dokumen.',
            'surat_id' => $this->surat->id,
            'pengajuan_id' => $this->surat->pengajuan_id,
            'status' => 'terbit',
            'url' => route('mahasiswa.surat'),
        ];
    }
}
