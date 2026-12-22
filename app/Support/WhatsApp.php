<?php

namespace App\Support;

use App\Models\Pengajuan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Kirim WhatsApp lewat webhook n8n (workflow "SIMASTA - Notifikasi WhatsApp",
 * deploy/n8n-simasta-whatsapp.json) yang meneruskannya ke WAHA.
 *
 * Dikirim setelah respons ke browser terkirim, dan kegagalan hanya dicatat di
 * log: proses pengajuan tidak boleh gagal atau lambat karena WhatsApp.
 */
class WhatsApp
{
    /** Pengajuan baru: ke nomor admin yang ditetapkan. */
    public static function pengajuanBaru(Pengajuan $pengajuan, string $nama): void
    {
        $kampus = $pengajuan->user?->mahasiswa?->perguruan_tinggi;

        self::kirim(
            config('services.n8n.admin_whatsapp'),
            "*SIMASTA BPS Kota Batu*\n"
            . "Pengajuan magang baru dari *{$nama}*"
            . ($kampus ? " ({$kampus})" : '') . ".\n"
            . 'Periode: ' . self::periode($pengajuan) . "\n\n"
            . "Mohon diperiksa di:\n" . route('admin.pengajuan.show', $pengajuan->id)
        );
    }

    /** Pengajuan diterima: ke nomor mahasiswa pengaju. */
    public static function pengajuanDiterima(Pengajuan $pengajuan): void
    {
        $mahasiswa = $pengajuan->user?->mahasiswa;
        $nama = $mahasiswa?->nama ?: ($pengajuan->user?->name ?? 'Mahasiswa');

        self::kirim(
            $mahasiswa?->no_telepon ?: $mahasiswa?->no_wa,
            "*SIMASTA BPS Kota Batu*\n"
            . "Halo {$nama}, pengajuan magang kamu *DITERIMA*.\n"
            . 'Tim kerja: ' . ($pengajuan->timKerja?->nama ?? '-') . "\n"
            . 'Pembimbing: ' . ($pengajuan->pembimbingRef?->nama ?? '-') . "\n"
            . 'Periode: ' . self::periode($pengajuan) . "\n\n"
            . "Detail dan langkah berikutnya:\n" . route('mahasiswa.dokumen')
        );
    }

    /** Pengajuan ditolak: ke nomor mahasiswa pengaju, beserta alasannya. */
    public static function pengajuanDitolak(Pengajuan $pengajuan): void
    {
        $mahasiswa = $pengajuan->user?->mahasiswa;
        $nama = $mahasiswa?->nama ?: ($pengajuan->user?->name ?? 'Mahasiswa');

        self::kirim(
            $mahasiswa?->no_telepon ?: $mahasiswa?->no_wa,
            "*SIMASTA BPS Kota Batu*\n"
            . "Halo {$nama}, mohon maaf pengajuan magang kamu *DITOLAK*.\n"
            . 'Alasan: ' . ($pengajuan->catatan_admin ?: '-') . "\n\n"
            . "Detail pengajuan:\n" . route('mahasiswa.dokumen')
        );
    }

    public static function kirim(?string $nomor, string $pesan): void
    {
        $url = config('services.n8n.whatsapp_webhook');
        $kunci = config('services.n8n.whatsapp_secret');
        $nomor = self::normalisasi($nomor);

        if (!$url || !$kunci || !$nomor) {
            Log::info('WhatsApp tidak dikirim: webhook n8n belum diatur atau nomor tidak valid.');

            return;
        }

        dispatch(function () use ($url, $kunci, $nomor, $pesan) {
            try {
                $respons = Http::acceptJson()
                    ->withHeader('X-Simasta-Webhook-Key', $kunci)
                    ->withoutRedirecting()
                    ->connectTimeout(3)
                    ->timeout(20)
                    ->post($url, ['phone' => $nomor, 'text' => $pesan]);

                if (!$respons->successful()) {
                    Log::error('n8n menolak pengiriman WhatsApp.', ['status' => $respons->status()]);
                }
            } catch (\Throwable $e) {
                Log::error('Gagal mengirim WhatsApp lewat n8n.', ['message' => $e->getMessage()]);
            }
        })->afterResponse();
    }

    /** 08xxx / +62xxx / 62xxx menjadi 62xxx; selain itu null. */
    public static function normalisasi(?string $nomor): ?string
    {
        $nomor = preg_replace('/[ ().-]/', '', trim((string) $nomor));
        $nomor = match (true) {
            str_starts_with($nomor, '08') => '62' . substr($nomor, 1),
            str_starts_with($nomor, '+62') => substr($nomor, 1),
            str_starts_with($nomor, '628') => $nomor,
            default => '',
        };

        return preg_match('/\A628[1-9][0-9]{6,10}\z/', $nomor) ? $nomor : null;
    }

    private static function periode(Pengajuan $pengajuan): string
    {
        if (!$pengajuan->periode_mulai || !$pengajuan->periode_selesai) {
            return '-';
        }

        return \Carbon\Carbon::parse($pengajuan->periode_mulai)->translatedFormat('d M Y')
            . ' – ' . \Carbon\Carbon::parse($pengajuan->periode_selesai)->translatedFormat('d M Y');
    }
}
