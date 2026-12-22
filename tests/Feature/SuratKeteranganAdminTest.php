<?php

namespace Tests\Feature;

use App\Models\SuratKeterangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SuratKeteranganAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_surat_tab_lists_students_in_a_table_with_letter_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Sinta Uji']);
        $pengajuan = $student->pengajuan()->create(['status' => 'diterima', 'status_pelaksanaan' => 'berlangsung']);
        SuratKeterangan::create([
            'pengajuan_id' => $pengajuan->id, 'user_id' => $student->id, 'jenis_surat' => 'loa',
            'nama_mahasiswa' => 'Sinta Uji', 'deskripsi' => 'Untuk keperluan kampus', 'status' => 'draft',
        ]);

        $this->actingAs($admin)->get('/admin/penilaian?tab=surat')
            ->assertOk()
            ->assertSee('Surat Diterima Magang (LoA)')
            ->assertSee('Surat Selesai Magang')
            ->assertSee('Sinta Uji')
            ->assertSee('Untuk keperluan kampus')
            ->assertSee('Terbitkan LoA')
            ->assertDontSee('data-jenis="selesai_magang"', false);

        $this->get('/admin/penilaian?tab=surat&surat_q=sinta')->assertSee('Sinta Uji');
        $this->get('/admin/penilaian?tab=surat&surat_status=terbit')->assertDontSee('Sinta Uji');
        // Sub-tab Surat Selesai hanya berisi mahasiswa yang mengajukan surat selesai.
        $this->get('/admin/penilaian?tab=surat&jenis=selesai')->assertOk()->assertDontSee('Sinta Uji')
            ->assertSee('Belum ada mahasiswa yang mengajukan Surat Selesai Magang');
    }

    public function test_completion_letter_requires_request_and_finished_internship(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $pengajuan = $student->pengajuan()->create([
            'status' => 'diterima', 'status_pelaksanaan' => 'berlangsung',
            'periode_mulai' => '2026-08-03', 'periode_selesai' => '2026-11-30',
        ]);
        $data = [
            'nomor_urut' => '301', 'kode_klasifikasi' => 'HM.340', 'tanggal_surat' => '2026-12-01',
            'nama_mahasiswa' => 'Mahasiswa Uji', 'nim' => '2201', 'program_studi' => 'Statistika',
            'nama_kampus' => 'Universitas Uji', 'tanggal_mulai' => '2026-08-03', 'tanggal_selesai' => '2026-11-30',
            'nama_tim_kerja' => 'Integrasi Pengolahan dan Diseminasi Statistik',
        ];

        // Surat opsional: tanpa permintaan mahasiswa tidak bisa diterbitkan.
        $this->actingAs($admin)->postJson(route('admin.surat.selesai.simpan', $pengajuan), $data)
            ->assertStatus(422)->assertJsonValidationErrors('jenis_surat');
        $this->assertDatabaseCount('surat_keterangans', 0);

        SuratKeterangan::create([
            'pengajuan_id' => $pengajuan->id, 'user_id' => $student->id, 'jenis_surat' => 'selesai_magang',
            'nama_mahasiswa' => 'Mahasiswa Uji', 'status' => 'draft',
        ]);
        $this->get('/admin/penilaian?tab=surat&jenis=selesai')->assertOk()->assertSee('Menunggu Magang Selesai')
            ->assertDontSee('ps-open-selesai"', false);

        // Magang belum selesai.
        $this->postJson(route('admin.surat.selesai.simpan', $pengajuan), $data)
            ->assertStatus(422)->assertJsonValidationErrors('jenis_surat');

        $pengajuan->update(['status_pelaksanaan' => 'selesai']);
        $this->get('/admin/penilaian?tab=surat&jenis=selesai')->assertSee('Terbitkan Surat Selesai')->assertSee('ls-modal', false);

        $this->postJson(route('admin.surat.selesai.simpan', $pengajuan), ['tanggal_surat' => '2026-11-01'] + $data)
            ->assertStatus(422)->assertJsonValidationErrors('tanggal_surat');

        $this->postJson(route('admin.surat.selesai.simpan', $pengajuan), $data)->assertOk()->assertJsonStructure(['pdf_upload', 'kembali']);
        $this->assertDatabaseHas('surat_keterangans', [
            'pengajuan_id' => $pengajuan->id, 'jenis_surat' => 'selesai_magang', 'status' => 'terbit',
            'nomor_surat' => 'B-301/35790/HM.340/2026', 'nama_tim_kerja' => 'Integrasi Pengolahan dan Diseminasi Statistik',
        ]);

        $pdf = UploadedFile::fake()->createWithContent('surat.pdf', "%PDF-1.4\n%uji\n");
        $this->post(route('admin.surat.selesai.pdf.simpan', $pengajuan), ['pdf' => $pdf], ['Accept' => 'application/json'])->assertOk();
        $this->get(route('admin.surat.selesai.pdf', $pengajuan))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get('/admin/penilaian?tab=surat&jenis=selesai')->assertSee('Edit Surat')->assertSee('Buka PDF');
    }
}
