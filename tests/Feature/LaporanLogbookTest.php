<?php

namespace Tests\Feature;

use App\Models\Logbook;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class LaporanLogbookTest extends TestCase
{
    use RefreshDatabase;

    private function mahasiswa(string $nama): User
    {
        $user = User::factory()->create(['role' => 'mahasiswa', 'name' => $nama]);
        $user->mahasiswa()->create([
            'nama' => $nama, 'email' => $user->email, 'nim' => 'NIM-' . $user->id,
            'no_telepon' => '081234567890', 'perguruan_tinggi' => 'Universitas Uji',
            'program_studi' => 'Informatika', 'jenis_kelamin' => 'Perempuan',
            'alamat_kampus' => 'Alamat Uji', 'semester' => 6, 'dosen_pembimbing' => 'Dosen Uji', 'foto' => 'foto-profil/uji.jpg',
        ]);
        $user->pengajuan()->create([
            'status' => 'diterima', 'status_pelaksanaan' => 'berlangsung',
            'tanggal_mulai_aktual' => today()->subMonth(),
        ]);

        return $user->fresh();
    }

    private function logbook(User $user, string $kegiatan, string $status = 'disetujui'): void
    {
        Logbook::create([
            'user_id' => $user->id, 'pengajuan_id' => $user->pengajuan->id,
            'tanggal' => today()->subDays(3), 'tanggal_selesai' => today()->subDays(3),
            'kegiatan' => $kegiatan, 'capaian' => 'Hasil ' . $kegiatan, 'status' => $status,
        ]);
    }

    public function test_mahasiswa_mengunduh_laporan_logbook_word_dan_data_pdf(): void
    {
        $rani = $this->mahasiswa('Rani Uji');
        $lain = $this->mahasiswa('Budi Lain');
        $this->logbook($rani, 'Entri data <survei> & rekap');
        $this->logbook($rani, 'Kegiatan yang ditolak', 'ditolak');
        $this->logbook($lain, 'Kegiatan milik Budi');

        $data = $this->actingAs($rani)->getJson(route('mahasiswa.logbook.laporan'))->assertOk()->json();
        $this->assertCount(1, $data['kegiatan']);
        $this->assertSame('Entri data <survei> & rekap', $data['kegiatan'][0]['kegiatan']);
        $this->assertContains(['NIM', 'NIM-' . $rani->id], $data['identitas']);

        $res = $this->actingAs($rani)->get(route('mahasiswa.logbook.laporan', ['format' => 'docx']))->assertOk();
        $this->assertStringContainsString('Logbook Magang - Rani Uji.docx', $res->headers->get('content-disposition'));

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($res->getFile()->getPathname()));
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertStringContainsString('Entri data &lt;survei&gt; &amp; rekap', $xml);
        $this->assertStringNotContainsString('ditolak', $xml);
        $this->assertStringNotContainsString('Budi', $xml);
    }

    public function test_mahasiswa_belum_diterima_tidak_bisa_mengunduh(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $this->actingAs($user)->get(route('mahasiswa.logbook.laporan', ['format' => 'docx']))->assertRedirect();
    }
}
