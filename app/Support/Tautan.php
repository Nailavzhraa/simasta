<?php

namespace App\Support;

/**
 * Pemeriksa tautan dokumen yang dipakai di seluruh SIMASTA.
 *
 * Tautan tidak lagi dibatasi Google Drive: boleh dari layanan apa pun
 * (Google Drive, OneDrive, Dropbox, situs kampus, dll.) selama berupa URL
 * http/https yang valid. Skema lain (javascript:, data:, file:) dan URL berisi
 * kredensial (user:pass@host) tetap ditolak agar aman dibuka sebagai link.
 */
class Tautan
{
    public const MAKS = 2048;

    public static function valid(mixed $url): bool
    {
        if (!is_string($url)) {
            return false;
        }

        $url = trim($url);

        if ($url === '' || strlen($url) > self::MAKS || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $parts = parse_url($url);

        return is_array($parts)
            && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            && ($parts['host'] ?? '') !== ''
            && !isset($parts['user'])
            && !isset($parts['pass']);
    }

    /**
     * Aturan validasi Laravel untuk kolom tautan.
     */
    public static function aturan(string $pesan = 'Masukkan tautan yang valid (diawali http:// atau https://).'): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($pesan) {
            if (!self::valid($value)) {
                $fail($pesan);
            }
        };
    }
}
