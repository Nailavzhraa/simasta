<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\ProsesMagangNotification;
use Illuminate\Support\Facades\Log;

/**
 * Pengirim notifikasi lonceng. Kegagalan notifikasi tidak boleh
 * menggagalkan proses utama, jadi semua error hanya dicatat di log.
 */
class Notif
{
    /** Kirim ke satu mahasiswa (User atau id user). */
    public static function mahasiswa(User|int|null $user, string $judul, string $pesan, ?string $url = null, string $jenis = 'info', array $tambahan = []): void
    {
        try {
            $user = is_int($user) ? User::find($user) : $user;
            $user?->notify(new ProsesMagangNotification($judul, $pesan, $url, $jenis, $tambahan));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim notifikasi mahasiswa', ['judul' => $judul, 'message' => $e->getMessage()]);
        }
    }

    /** Kirim ke semua akun admin. */
    public static function admin(string $judul, string $pesan, ?string $url = null, string $jenis = 'info', array $tambahan = []): void
    {
        try {
            User::query()->where('role', 'admin')->get()
                ->each(fn (User $admin) => $admin->notify(new ProsesMagangNotification($judul, $pesan, $url, $jenis, $tambahan)));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim notifikasi admin', ['judul' => $judul, 'message' => $e->getMessage()]);
        }
    }

    /** Alamat relatif supaya tetap benar di laptop maupun server. */
    public static function rute(string $nama, mixed $parameter = []): ?string
    {
        try {
            return route($nama, $parameter, false);
        } catch (\Throwable) {
            return null;
        }
    }

    /** Tujuan aman saat notifikasi dibuka: hanya alamat di situs ini. */
    public static function tujuanAman(?string $url, string $host): ?string
    {
        if (!is_string($url) || $url === '') {
            return null;
        }
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return $url;
        }
        $bagian = parse_url($url);
        if (($bagian['host'] ?? null) === $host) {
            return ($bagian['path'] ?? '/') . (isset($bagian['query']) ? '?' . $bagian['query'] : '');
        }
        return null;
    }
}
