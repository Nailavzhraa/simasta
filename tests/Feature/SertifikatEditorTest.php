<?php

namespace Tests\Feature;

use App\Models\Sertifikat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SertifikatEditorTest extends TestCase
{
    use RefreshDatabase;

    private function mahasiswaSelesai(): User
    {
        $user = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Rani Uji']);
        $user->mahasiswa()->create([
            'nama' => 'Rani Uji', 'email' => $user->email, 'nim' => '22010' . $user->id,
            'no_telepon' => '081234567890', 'perguruan_tinggi' => 'Universitas Uji',
            'program_studi' => 'Statistika', 'jenis_kelamin' => 'Perempuan',
            'alamat_kampus' => 'Alamat Uji', 'semester' => 6, 'dosen_pembimbing' => 'Dosen Uji',
            'foto' => 'foto-profil/rani.jpg',
        ]);
        $user->pengajuan()->create([
            'status' => 'diterima',
            'status_pelaksanaan' => 'selesai',
            'tanggal_mulai_aktual' => today()->subMonths(3)->toDateString(),
            'tanggal_selesai_aktual' => today()->subWeek()->toDateString(),
        ]);

        return $user->fresh();
    }

    private function isian(array $ubah = []): array
    {
        return $ubah + [
            'nama_penerima' => 'Rani Uji', 'nim' => '2201001',
            'nama_kampus' => 'Universitas Uji', 'program_studi' => 'Statistika',
            'nomor_sertifikat' => '001/MAGANG/BPS-3579/2026',
            'nama_instansi' => 'Badan Pusat Statistik Kota Batu',
            'tanggal_mulai' => today()->subMonths(3)->toDateString(),
            'tanggal_selesai' => today()->subWeek()->toDateString(),
            'tanggal_terbit' => today()->toDateString(),
            'jabatan_penandatangan' => 'Kepala Badan Pusat Statistik Kota Batu',
            'nama_penandatangan' => 'Pejabat Uji', 'nip_penandatangan' => '19700101 199001 1 001',
        ];
    }

    public function test_admin_menerbitkan_dari_editor_lalu_mahasiswa_mengunduh_pdf(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $mhs = $this->mahasiswaSelesai();
        $pengajuan = $mhs->pengajuan;

        $this->actingAs($admin)
            ->postJson(route('admin.sertifikat.terbitkan', $pengajuan), $this->isian(['tanggal_terbit' => today()->addDay()->toDateString()]))
            ->assertStatus(422)->assertJsonValidationErrors('tanggal_terbit');

        $this->postJson(route('admin.sertifikat.terbitkan', $pengajuan), $this->isian())
            ->assertOk()->assertJsonStructure(['pdf_upload', 'kembali']);

        $sertifikat = Sertifikat::sole();
        $this->assertSame('terbit', $sertifikat->status);
        $this->assertSame('Pejabat Uji', $sertifikat->nama_penandatangan);
        $this->assertSame('Statistika', $sertifikat->program_studi);
        $this->assertSame(1, $mhs->notifications()->count());

        $pdf = UploadedFile::fake()->createWithContent('sertifikat.pdf', "%PDF-1.4\n%uji\n");
        $this->post(route('admin.sertifikat.pdf.simpan', $pengajuan), ['pdf' => $pdf], ['Accept' => 'application/json'])->assertOk();
        Storage::disk('local')->assertExists($sertifikat->fresh()->file_path);

        // Perbarui tidak mengirim notifikasi ganda.
        $this->postJson(route('admin.sertifikat.perbarui', $pengajuan), $this->isian(['nama_penandatangan' => 'Pejabat Baru']))->assertOk();
        $this->assertSame('Pejabat Baru', $sertifikat->fresh()->nama_penandatangan);
        $this->assertSame(1, $mhs->notifications()->count());

        $this->actingAs($mhs)->get('/mahasiswa/penilaian?tab=sertifikat')->assertOk()->assertSee('Sertifikat Penyelesaian Magang')->assertSee('Unduh PDF')->assertDontSee('id="sp-cert"', false);
        $this->get(route('mahasiswa.sertifikat.pdf', ['unduh' => 1]))->assertOk()->assertHeader('content-type', 'application/pdf');

        $lain = $this->mahasiswaSelesai();
        $this->actingAs($lain)->get(route('mahasiswa.sertifikat.pdf'))->assertNotFound();
    }
}
