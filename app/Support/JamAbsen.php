<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Jam absen masuk BPS Kota Batu:
 *   Senin–Kamis 07.30–16.00 WIB, Jumat 07.30–16.30 WIB.
 * Lewat batas tanpa absen, tanggal itu terkunci (logbook tidak bisa diisi).
 */
class JamAbsen
{
    public const BUKA = '07:30';

    public static function tutup(CarbonInterface $tanggal): string
    {
        return $tanggal->isFriday() ? '16:30' : '16:00';
    }

    /** sebelum | buka | lewat — untuk waktu $sekarang (default: sekarang). */
    public static function status(?CarbonInterface $sekarang = null): string
    {
        $sekarang ??= now();
        $jam = $sekarang->format('H:i');

        return match (true) {
            $jam < self::BUKA => 'sebelum',
            $jam >= self::tutup($sekarang) => 'lewat',
            default => 'buka',
        };
    }

    /** Teks jam, mis. "07.30–16.00 WIB". */
    public static function rentang(CarbonInterface $tanggal): string
    {
        return str_replace(':', '.', self::BUKA) . '–' . str_replace(':', '.', self::tutup($tanggal)) . ' WIB';
    }
}
