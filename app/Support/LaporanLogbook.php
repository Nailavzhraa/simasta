<?php

namespace App\Support;

use App\Models\Logbook;
use App\Models\Pengajuan;
use App\Models\User;
use RuntimeException;
use ZipArchive;

/**
 * Laporan logbook magang (Word .docx dan data untuk PDF).
 *
 * Isi: identitas mahasiswa, tabel kegiatan yang tercatat (kecuali yang ditolak admin),
 * dan kolom tanda tangan pembimbing lapangan & mahasiswa yang masih kosong.
 */
class LaporanLogbook
{
    public static function data(User $user, Pengajuan $pengajuan): array
    {
        $pengajuan->loadMissing(['timKerja', 'divisi', 'pembimbingRef']);
        $m = $user->mahasiswa;
        $mulai = $pengajuan->tanggal_mulai_aktual ?? $pengajuan->periode_mulai;
        $selesai = $pengajuan->tanggal_selesai_aktual ?? $pengajuan->periode_selesai;
        $nama = $m?->nama ?: $user->name;

        $kegiatan = Logbook::query()
            ->where('user_id', $user->id)
            ->where('pengajuan_id', $pengajuan->id)
            ->where('status', '!=', 'ditolak')
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get()
            ->values()
            ->map(fn (Logbook $l, int $i) => [
                'no' => $i + 1,
                'tanggal' => self::rentang($l),
                'kegiatan' => trim((string) $l->kegiatan) . ($l->lanjutan_dari ? ' (lanjutan)' : ''),
                'capaian' => trim((string) $l->capaian) ?: '-',
            ])
            ->all();

        return [
            // Kotak kosong di atas halaman: mahasiswa menempelkan kop surat kampus/fakultasnya sendiri.
            'kop' => [
                'judul' => 'TEMPAT KOP SURAT UNIVERSITAS / FAKULTAS',
                'keterangan' => 'Ganti kotak ini dengan kop surat dari kampus atau fakultas masing-masing '
                    . '(logo, nama universitas, fakultas/program studi, alamat, dan kontak).',
            ],
            'judul' => 'LAPORAN LOGBOOK KEGIATAN MAGANG',
            'instansi' => 'BADAN PUSAT STATISTIK KOTA BATU',
            'identitas' => [
                ['Nama Mahasiswa', $nama],
                ['NIM', $m?->nim ?: '-'],
                ['Perguruan Tinggi', $m?->perguruan_tinggi ?: '-'],
                ['Program Studi', $m?->program_studi ?: '-'],
                ['Tempat Magang', 'BPS Kota Batu'],
                ['Tim Kerja', $pengajuan->timKerja?->nama ?: ($pengajuan->divisi?->nama ?: '-')],
                ['Pembimbing Lapangan', $pengajuan->pembimbingRef?->nama ?: ($pengajuan->pembimbing ?: '-')],
                ['Periode Magang', ($mulai?->translatedFormat('j F Y') ?? '-') . ' s.d. ' . ($selesai?->translatedFormat('j F Y') ?? '-')],
            ],
            'kegiatan' => $kegiatan,
            'ttd' => [
                'kota_tanggal' => 'Batu, ' . now()->translatedFormat('j F Y'),
                'pembimbing' => $pengajuan->pembimbingRef?->nama ?: ($pengajuan->pembimbing ?: ''),
                'nip_pembimbing' => $pengajuan->pembimbingRef?->nip ?: '',
                'mahasiswa' => $nama,
                'nim' => $m?->nim ?: '',
            ],
            'nama_file' => 'Logbook Magang - ' . preg_replace('/[^\pL\pN .\-]/u', '', $nama),
        ];
    }

    private static function rentang(Logbook $l): string
    {
        if (!$l->tanggal) {
            return '-';
        }

        if ($l->tanggal_selesai && !$l->tanggal_selesai->isSameDay($l->tanggal)) {
            return $l->tanggal->translatedFormat('j M Y') . ' – ' . $l->tanggal_selesai->translatedFormat('j M Y');
        }

        return $l->tanggal->translatedFormat('j M Y');
    }

    /** Buat berkas .docx sementara, kembalikan path-nya. */
    public static function docx(array $d): string
    {
        $path = tempnam(sys_get_temp_dir(), 'logbook');
        $zip = new ZipArchive();

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Berkas Word tidak dapat dibuat.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>');
        $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"></Relationships>');
        $zip->addFromString('word/document.xml', self::dokumenXml($d));
        $zip->close();

        return $path;
    }

    private static function teks(string $s): string
    {
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** Satu paragraf; baris baru di teks menjadi <w:br/>. */
    private static function p(string $teks, array $o = []): string
    {
        $rPr = '<w:rFonts w:ascii="Arial" w:hAnsi="Arial" w:cs="Arial"/>'
            . (!empty($o['b']) ? '<w:b/>' : '')
            . (!empty($o['i']) ? '<w:i/>' : '')
            . (isset($o['color']) ? '<w:color w:val="' . $o['color'] . '"/>' : '')
            . '<w:sz w:val="' . ($o['sz'] ?? 20) . '"/>';
        $baris = array_map(fn ($b) => '<w:t xml:space="preserve">' . self::teks($b) . '</w:t>', explode("\n", $teks));
        $pPr = '<w:pPr><w:spacing w:before="0" w:after="' . ($o['after'] ?? 0) . '" w:line="264" w:lineRule="auto"/>'
            . (isset($o['jc']) ? '<w:jc w:val="' . $o['jc'] . '"/>' : '') . '</w:pPr>';

        return '<w:p>' . $pPr . '<w:r><w:rPr>' . $rPr . '</w:rPr>' . implode('<w:br/>', $baris) . '</w:r></w:p>';
    }

    private static function sel(string $isi, int $lebar, array $o = []): string
    {
        $tcPr = '<w:tcW w:w="' . $lebar . '" w:type="dxa"/>'
            . (isset($o['fill']) ? '<w:shd w:val="clear" w:color="auto" w:fill="' . $o['fill'] . '"/>' : '')
            . '<w:vAlign w:val="' . ($o['v'] ?? 'top') . '"/>';

        return '<w:tc><w:tcPr>' . $tcPr . '</w:tcPr>' . self::p($isi, $o) . '</w:tc>';
    }

    private static function tabel(array $lebar, string $baris, bool $garis): string
    {
        $b = $garis ? 'single' : 'nil';
        $tepi = '';
        foreach (['top', 'left', 'bottom', 'right', 'insideH', 'insideV'] as $s) {
            $tepi .= '<w:' . $s . ' w:val="' . $b . '" w:sz="4" w:space="0" w:color="000000"/>';
        }
        $grid = implode('', array_map(fn ($w) => '<w:gridCol w:w="' . $w . '"/>', $lebar));

        return '<w:tbl><w:tblPr><w:tblW w:w="' . array_sum($lebar) . '" w:type="dxa"/><w:tblLayout w:type="fixed"/>'
            . '<w:tblBorders>' . $tepi . '</w:tblBorders>'
            . '<w:tblCellMar><w:top w:w="' . ($garis ? 60 : 20) . '" w:type="dxa"/><w:left w:w="90" w:type="dxa"/>'
            . '<w:bottom w:w="' . ($garis ? 60 : 20) . '" w:type="dxa"/><w:right w:w="90" w:type="dxa"/></w:tblCellMar>'
            . '</w:tblPr><w:tblGrid>' . $grid . '</w:tblGrid>' . $baris . '</w:tbl>';
    }

    private static function dokumenXml(array $d): string
    {
        // Kotak kop surat (garis putus-putus), lalu garis ganda khas kop surat.
        $kop = $d['kop'];
        $tepiKop = '';
        foreach (['top', 'left', 'bottom', 'right'] as $sisi) {
            $tepiKop .= '<w:' . $sisi . ' w:val="dashed" w:sz="6" w:space="0" w:color="8C8C8C"/>';
        }
        $isi = '<w:tbl><w:tblPr><w:tblW w:w="9638" w:type="dxa"/><w:tblLayout w:type="fixed"/>'
            . '<w:tblBorders>' . $tepiKop . '</w:tblBorders></w:tblPr><w:tblGrid><w:gridCol w:w="9638"/></w:tblGrid>'
            . '<w:tr><w:trPr><w:trHeight w:val="1500" w:hRule="atLeast"/></w:trPr>'
            . self::sel($kop['judul'] . "\n" . $kop['keterangan'], 9638, ['i' => true, 'color' => '7F7F7F', 'sz' => 18, 'jc' => 'center', 'v' => 'center'])
            . '</w:tr></w:tbl>'
            . '<w:p><w:pPr><w:pBdr><w:bottom w:val="thinThickSmallGap" w:sz="18" w:space="1" w:color="000000"/></w:pBdr>'
            . '<w:spacing w:before="0" w:after="240"/></w:pPr></w:p>';

        $isi .= self::p($d['instansi'], ['b' => true, 'sz' => 24, 'jc' => 'center'])
            . self::p($d['judul'], ['b' => true, 'sz' => 28, 'jc' => 'center', 'after' => 280]);

        // Identitas (tanpa garis).
        $lebarId = [2600, 300, 6738];
        $baris = '';
        foreach ($d['identitas'] as [$label, $nilai]) {
            $baris .= '<w:tr>' . self::sel($label, $lebarId[0]) . self::sel(':', $lebarId[1]) . self::sel((string) $nilai, $lebarId[2]) . '</w:tr>';
        }
        $isi .= self::tabel($lebarId, $baris, false) . self::p('', ['after' => 200]);

        // Tabel kegiatan.
        $lebar = [520, 1600, 3300, 2818, 1400];
        $kepala = ['No', 'Tanggal', 'Uraian Kegiatan', 'Hasil / Capaian', 'Paraf Pembimbing'];
        $baris = '<w:tr><w:trPr><w:tblHeader/></w:trPr>';
        foreach ($kepala as $i => $k) {
            $baris .= self::sel($k, $lebar[$i], ['b' => true, 'jc' => 'center', 'fill' => 'D9E2EF', 'v' => 'center']);
        }
        $baris .= '</w:tr>';

        if (!$d['kegiatan']) {
            $baris .= '<w:tr><w:tc><w:tcPr><w:tcW w:w="' . array_sum($lebar) . '" w:type="dxa"/><w:gridSpan w:val="5"/></w:tcPr>'
                . self::p('Belum ada kegiatan yang tercatat.', ['jc' => 'center']) . '</w:tc></w:tr>';
        }

        foreach ($d['kegiatan'] as $k) {
            $baris .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>'
                . self::sel((string) $k['no'], $lebar[0], ['jc' => 'center'])
                . self::sel($k['tanggal'], $lebar[1])
                . self::sel($k['kegiatan'], $lebar[2])
                . self::sel($k['capaian'], $lebar[3])
                . self::sel('', $lebar[4])
                . '</w:tr>';
        }
        $isi .= self::tabel($lebar, $baris, true) . self::p('', ['after' => 360]);

        // Tanda tangan (kosong, diisi manual).
        $t = $d['ttd'];
        // Kiri: mahasiswa. Kanan: tempat & tanggal, lalu pembimbing lapangan.
        $kiri = "\n\nMahasiswa\n\n\n\n" . $t['mahasiswa'] . "\nNIM. " . ($t['nim'] ?: '................');
        $kanan = $t['kota_tanggal'] . "\nMengetahui,\nPembimbing Lapangan\n\n\n\n" . ($t['pembimbing'] ?: '(................................................)')
            . "\nNIP. " . ($t['nip_pembimbing'] ?: '................................');
        $isi .= self::tabel([4819, 4819], '<w:tr><w:trPr><w:cantSplit/></w:trPr>' . self::sel($kiri, 4819, ['jc' => 'center'])
            . self::sel($kanan, 4819, ['jc' => 'center']) . '</w:tr>', false);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            . $isi
            . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/>'
            . '<w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134" w:header="708" w:footer="708" w:gutter="0"/></w:sectPr>'
            . '</w:body></w:document>';
    }
}
