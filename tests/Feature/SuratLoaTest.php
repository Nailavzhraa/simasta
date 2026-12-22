<?php

namespace Tests\Feature;

use App\Models\Pembimbing;
use App\Models\SuratKeterangan;
use App\Models\User;
use App\Notifications\SuratKeteranganTerbitNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SuratLoaTest extends TestCase
{
    use RefreshDatabase;

    private function mahasiswaDiterima(string $nama = 'Naila Uji'): User
    {
        $user = User::factory()->create(['role' => 'mahasiswa', 'name' => $nama]);
        $user->mahasiswa()->create([
            'nama' => $nama, 'email' => $user->email, 'nim' => '24314' . $user->id,
            'no_telepon' => '081234567890', 'perguruan_tinggi' => 'Universitas Brawijaya',
            'program_studi' => 'Statistika', 'jenis_kelamin' => 'Perempuan',
            'alamat_kampus' => 'Alamat Uji', 'semester' => 5, 'dosen_pembimbing' => 'Dosen Uji',
            'foto' => 'foto-profil/uji.jpg',
        ]);
        $pembimbing = Pembimbing::create(['nama' => 'Eko Wibowo, S.E.', 'nip' => '197812032006041002', 'jabatan' => 'Statistisi Ahli Pertama']);
        $user->pengajuan()->create([
            'status' => 'diterima', 'status_pelaksanaan' => 'berlangsung',
            'periode_mulai' => '2026-08-03', 'periode_selesai' => '2027-01-08',
            'pembimbing_id' => $pembimbing->id,
        ]);

        return $user->fresh();
    }

    private function permintaan(array $ubah = []): array
    {
        return $ubah + [
            'tujuan_surat' => 'Dekan',
            'fakultas' => 'Fakultas Vokasi',
            'nomor_surat_kampus' => '1437/UN10.F1601/B/DI/2026',
            'tanggal_surat_kampus' => '2026-07-24',
        ];
    }

    private function isianAdmin(array $ubah = []): array
    {
        return $ubah + [
            'nomor_urut' => '226', 'kode_klasifikasi' => 'HM.340', 'tanggal_surat' => '2026-07-31',
            'tujuan_surat' => 'Dekan', 'nama_kampus' => 'Universitas Brawijaya', 'fakultas' => 'Fakultas Vokasi',
            'nomor_surat_kampus' => '1437/UN10.F1601/B/DI/2026', 'tanggal_surat_kampus' => '2026-07-24',
            'nama_mahasiswa' => 'Naila Uji', 'nim' => '243140701111055',
            'tanggal_mulai' => '2026-08-03', 'tanggal_selesai' => '2027-01-08',
            'nama_pembimbing' => 'Eko Wibowo, S.E.', 'jabatan_pembimbing' => 'Statistisi Ahli Pertama',
            'nip_pembimbing' => '197812032006041002',
        ];
    }

    public function test_mahasiswa_mengajukan_loa_dengan_data_surat_permohonan_kampus(): void
    {
        $mhs = $this->mahasiswaDiterima();

        $this->actingAs($mhs)->get(route('mahasiswa.surat'))
            ->assertOk()->assertSee('Surat permohonan magang dari kampus')->assertSee('name="nomor_surat_kampus"', false);

        $this->post(route('mahasiswa.surat.loa.ajukan'), $this->permintaan(['nomor_surat_kampus' => '']))
            ->assertSessionHasErrors('nomor_surat_kampus');
        $this->assertDatabaseCount('surat_keterangans', 0);

        $this->post(route('mahasiswa.surat.loa.ajukan'), $this->permintaan())->assertSessionHasNoErrors();

        $surat = SuratKeterangan::sole();
        $this->assertSame('draft', $surat->status);
        $this->assertSame('Dekan', $surat->tujuan_surat);
        $this->assertSame('Fakultas Vokasi', $surat->fakultas);
        $this->assertSame('2026-07-24', $surat->tanggal_surat_kampus->toDateString());
        $this->assertSame('Universitas Brawijaya', $surat->nama_kampus);
        // Pembimbing lapangan terisi otomatis dari penempatan.
        $this->assertSame('Statistisi Ahli Pertama', $surat->jabatan_pembimbing);
        $this->assertSame('197812032006041002', $surat->nip_pembimbing);

        // Hanya bisa sekali.
        $this->post(route('mahasiswa.surat.loa.ajukan'), $this->permintaan())->assertSessionHasErrors('tujuan_surat');
    }

    public function test_admin_menerbitkan_loa_dari_editor_lalu_mahasiswa_membuka_pdf(): void
    {
        Storage::fake('local');
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $mhs = $this->mahasiswaDiterima();
        $pengajuan = $mhs->pengajuan;
        $this->actingAs($mhs)->post(route('mahasiswa.surat.loa.ajukan'), $this->permintaan());

        $this->actingAs($admin)->get('/admin/penilaian?tab=surat')
            ->assertOk()->assertSee('Terbitkan LoA')->assertSee('le-modal', false);

        $this->postJson(route('admin.surat.loa.simpan', $pengajuan), $this->isianAdmin(['nomor_urut' => '']))
            ->assertStatus(422)->assertJsonValidationErrors('nomor_urut');

        $this->postJson(route('admin.surat.loa.simpan', $pengajuan), $this->isianAdmin())
            ->assertOk()->assertJsonStructure(['pdf_upload', 'kembali']);

        $surat = SuratKeterangan::sole()->fresh();
        $this->assertSame('terbit', $surat->status);
        $this->assertSame('B-226/35790/HM.340/2026', $surat->nomor_surat);
        $this->assertSame('Herlina Prasetyowati Sambodo, SST., M.Si', $surat->nama_penandatangan);
        Notification::assertSentTo($mhs, SuratKeteranganTerbitNotification::class);

        $pdf = UploadedFile::fake()->createWithContent('loa.pdf', "%PDF-1.4\n%uji\n");
        $this->post(route('admin.surat.loa.pdf.simpan', $pengajuan), ['pdf' => $pdf], ['Accept' => 'application/json'])->assertOk();
        Storage::disk('local')->assertExists($surat->fresh()->file_path);
        $this->get(route('admin.surat.loa.pdf', $pengajuan))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        // Edit LoA tidak mengirim notifikasi ulang.
        $this->postJson(route('admin.surat.loa.simpan', $pengajuan), $this->isianAdmin(['nomor_urut' => '227']))->assertOk();
        $this->assertSame('B-227/35790/HM.340/2026', $surat->fresh()->nomor_surat);
        Notification::assertSentToTimes($mhs, SuratKeteranganTerbitNotification::class, 1);

        $this->actingAs($mhs)->get(route('mahasiswa.surat'))->assertOk()->assertSee('Unduh PDF');
        $this->get(route('mahasiswa.surat.loa.pdf'))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        // Mahasiswa lain tidak bisa membuka LoA ini.
        $lain = $this->mahasiswaDiterima('Mahasiswa Lain');
        $this->actingAs($lain)->get(route('mahasiswa.surat.loa.pdf'))->assertNotFound();
    }

    public function test_loa_tidak_bisa_diterbitkan_sebelum_diminta(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mhs = $this->mahasiswaDiterima();

        $this->actingAs($admin)->postJson(route('admin.surat.loa.simpan', $mhs->pengajuan), $this->isianAdmin())
            ->assertStatus(422)->assertJsonValidationErrors('jenis_surat');

        $this->assertDatabaseCount('surat_keterangans', 0);
    }

    public function test_mahasiswa_boleh_mengajukan_surat_selesai_magang_secara_opsional(): void
    {
        $mhs = $this->mahasiswaDiterima();

        $this->actingAs($mhs)->get(route('mahasiswa.surat', ['tab' => 'selesai']))
            ->assertOk()->assertSee('Surat ini tidak wajib')->assertSee('Ajukan Surat Selesai Magang')->assertDontSee('>Wajib<', false);

        $this->post(route('mahasiswa.surat.selesai.ajukan'), ['deskripsi' => 'Untuk Kaprodi'])->assertSessionHasNoErrors();
        $surat = SuratKeterangan::sole();
        $this->assertSame('selesai_magang', $surat->jenis_surat);
        $this->assertSame('draft', $surat->status);

        $this->get(route('mahasiswa.surat', ['tab' => 'selesai']))->assertSee('surat terbit setelah magang selesai');
        $this->post(route('mahasiswa.surat.selesai.ajukan'), [])->assertSessionHasErrors('deskripsi');
        $this->assertDatabaseCount('surat_keterangans', 1);
    }

    public function test_mahasiswa_membuka_pdf_surat_selesai_miliknya(): void
    {
        Storage::fake('local');
        $mhs = $this->mahasiswaDiterima();
        $surat = SuratKeterangan::create([
            'pengajuan_id' => $mhs->pengajuan->id, 'user_id' => $mhs->id, 'jenis_surat' => 'selesai_magang',
            'nama_mahasiswa' => 'Naila Uji', 'status' => 'terbit', 'diterbitkan_at' => now(),
            'file_path' => 'surat/selesai-' . $mhs->pengajuan->id . '.pdf',
        ]);
        Storage::disk('local')->put($surat->file_path, "%PDF-1.4\n%uji\n");

        $this->actingAs($mhs)->get(route('mahasiswa.surat', ['tab' => 'selesai']))->assertOk()->assertSee('Unduh PDF');
        $this->get(route('mahasiswa.surat.selesai.pdf'))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $lain = $this->mahasiswaDiterima('Mahasiswa Lain');
        $this->actingAs($lain)->get(route('mahasiswa.surat.selesai.pdf'))->assertNotFound();
    }
}
