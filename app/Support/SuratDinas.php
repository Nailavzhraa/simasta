<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Bantuan untuk surat dinas buatan editor SIMASTA (LoA dan Surat Selesai Magang).
 */
class SuratDinas
{
    /** Nama pejabat penandatangan tanpa gelar, sesuai kebiasaan surat dinas. */
    public static function namaPejabat(): string
    {
        return trim(Str::before((string) config('sertifikat.pejabat'), ','));
    }

    /** Nomor surat BPS Kota Batu: B-{urut}/35790/{klasifikasi}/{tahun}. */
    public static function nomor(string $urut, string $klasifikasi, string $tanggal): string
    {
        return 'B-' . $urut . '/35790/' . $klasifikasi . '/' . substr($tanggal, 0, 4);
    }

    /** Pecah nomor surat menjadi [urut, klasifikasi] untuk mengisi ulang editor. */
    public static function pecahNomor(?string $nomor, string $klasifikasiBawaan = 'HM.340'): array
    {
        return preg_match('#^B-(.+?)/35790/(.+?)/\d{4}$#', (string) $nomor, $m)
            ? [$m[1], $m[2]]
            : ['', $klasifikasiBawaan];
    }
}
