<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi lonceng umum untuk setiap tahap proses magang
 * (penempatan, mulai/selesai magang, logbook, laporan, penilaian, dll).
 */
class ProsesMagangNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $judul,
        public string $pesan,
        public ?string $url = null,
        public string $jenis = 'info',
        public array $tambahan = [],
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return $this->tambahan + [
            'type' => $this->jenis,
            'title' => $this->judul,
            'message' => $this->pesan,
            'url' => $this->url,
        ];
    }
}
