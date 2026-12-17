<?php

namespace App\Support;

/**
 * Pejabat penandatangan sertifikat magang yang dikunci (config/sertifikat.php),
 * beserta gambar tanda tangan dan stempelnya.
 */
class Penandatangan
{
    private static array $cache = [];

    /** Isian kolom sertifikat untuk instansi & pejabat. */
    public static function kolom(): array
    {
        return [
            'nama_instansi' => config('sertifikat.instansi'),
            'jabatan_penandatangan' => config('sertifikat.jabatan'),
            'nama_penandatangan' => config('sertifikat.pejabat'),
            'nip_penandatangan' => config('sertifikat.nip'),
        ];
    }

    /**
     * Gambar 'ttd' atau 'stempel' sebagai data URI, agar ikut terbawa ke PDF
     * buatan browser tanpa membuka file lewat URL publik. Null bila belum dipasang.
     */
    public static function gambar(string $jenis): ?string
    {
        if (!array_key_exists($jenis, self::$cache)) {
            $path = config("sertifikat.gambar.$jenis");
            self::$cache[$jenis] = $path && is_file($path)
                ? 'data:image/png;base64,' . base64_encode(file_get_contents($path))
                : null;
        }

        return self::$cache[$jenis];
    }

    public static function gambarLengkap(): bool
    {
        return self::gambar('ttd') !== null && self::gambar('stempel') !== null;
    }

    /** Tanda tangan hanya dipasang bila nama pejabat di sertifikat sama dengan pejabat yang dikunci. */
    public static function milikPejabat(?string $nama): bool
    {
        return filled($nama) && trim($nama) === config('sertifikat.pejabat');
    }
}
