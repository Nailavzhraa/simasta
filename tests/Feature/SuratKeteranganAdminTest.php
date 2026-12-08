<?php

namespace Tests\Feature;

use App\Models\SuratKeterangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuratKeteranganAdminTest extends TestCase
{
    use RefreshDatabase;

    private const LINK = 'https://drive.google.com/file/d/surat-uji/view';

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
            ->assertSee('Surat Diterima (LoA)')
            ->assertSee('Sinta Uji')
            ->assertSee('Untuk keperluan kampus')
            ->assertSee('Terbitkan LoA')
            ->assertDontSee('data-jenis="selesai_magang"', false);

        $this->get('/admin/penilaian?tab=surat&surat_q=sinta')->assertSee('Sinta Uji');
        $this->get('/admin/penilaian?tab=surat&surat_status=belum')->assertDontSee('Sinta Uji');
    }

    public function test_completion_letter_requires_finished_internship(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $pengajuan = $student->pengajuan()->create(['status' => 'diterima', 'status_pelaksanaan' => 'berlangsung']);
        $data = ['jenis_surat' => 'selesai_magang', 'file_url' => self::LINK, 'nomor_surat' => 'B-1/2026'];

        $this->actingAs($admin)->post(route('admin.surat.terbitkan', $pengajuan), $data)
            ->assertSessionHasErrors('file_url');
        $this->assertDatabaseCount('surat_keterangans', 0);

        $pengajuan->update(['status_pelaksanaan' => 'selesai']);
        $this->post(route('admin.surat.terbitkan', $pengajuan), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('surat_keterangans', [
            'pengajuan_id' => $pengajuan->id, 'jenis_surat' => 'selesai_magang',
            'status' => 'terbit', 'nomor_surat' => 'B-1/2026',
        ]);
    }
}
