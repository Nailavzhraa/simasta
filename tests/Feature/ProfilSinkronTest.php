<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfilSinkronTest extends TestCase
{
    use RefreshDatabase;

    private function mahasiswa(array $pengajuan = ['status' => 'diterima', 'status_pelaksanaan' => 'berlangsung']): User
    {
        $user = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Rani Uji']);
        $user->mahasiswa()->create([
            'nama' => 'Rani Uji', 'email' => $user->email, 'nim' => 'NIM-' . $user->id,
            'no_telepon' => '081234567890', 'perguruan_tinggi' => 'Universitas Uji',
            'program_studi' => 'Informatika', 'jenis_kelamin' => 'Perempuan',
            'alamat_kampus' => 'Alamat Uji', 'semester' => 6,
            'dosen_pembimbing' => 'Dosen Uji', 'foto' => 'foto-profil/rani.jpg',
        ]);
        $user->pengajuan()->create($pengajuan);

        return $user->fresh();
    }

    public function test_foto_url_uses_current_host_and_rejects_unsafe_paths(): void
    {
        $this->assertSame(asset('storage/foto-profil/a.jpg'), (new Mahasiswa(['foto' => 'foto-profil/a.jpg']))->foto_url);
        $this->assertSame(asset('storage/foto-profil/a.jpg'), (new Mahasiswa(['foto' => '/storage/foto-profil/a.jpg']))->foto_url);
        $this->assertNull((new Mahasiswa(['foto' => '../../.env']))->foto_url);
        $this->assertNull((new Mahasiswa(['foto' => null]))->foto_url);
    }

    public function test_student_photo_appears_on_every_admin_page(): void
    {
        $student = $this->mahasiswa();
        $foto = asset('storage/foto-profil/rani.jpg');
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $pengajuan = $student->pengajuan;
        // Tab Surat hanya berisi mahasiswa yang mengajukan surat (opsional).
        \App\Models\SuratKeterangan::create([
            'pengajuan_id' => $pengajuan->id, 'user_id' => $student->id, 'jenis_surat' => 'loa',
            'nama_mahasiswa' => 'Rani Uji', 'status' => 'draft',
        ]);
        $halaman = [
            '/admin/mahasiswa',
            '/admin/mahasiswa/' . $student->mahasiswa->id,
            '/admin/pengajuan',
            '/admin/pengajuan/' . $pengajuan->id,
            '/admin/penempatan',
            '/admin/logbook/mahasiswa/' . $student->id,
            '/admin/penilaian',
            '/admin/penilaian?tab=sertifikat',
            '/admin/penilaian?tab=surat',
            '/admin/laporan',
        ];

        foreach ($halaman as $url) {
            $this->get($url)->assertOk()->assertSee($foto, false);
        }
    }

    public function test_admin_name_change_is_synced_to_the_login_account(): void
    {
        $student = $this->mahasiswa();
        $m = $student->mahasiswa;

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->put(route('admin.mahasiswa.update', $m), [
                'nama' => 'Rani Putri', 'nim' => $m->nim, 'email' => $m->email,
                'perguruan_tinggi' => $m->perguruan_tinggi, 'program_studi' => $m->program_studi,
                'semester' => 6,
            ])->assertSessionHasNoErrors();

        $this->assertSame('Rani Putri', $student->fresh()->name);
        $this->assertSame('Rani Putri', $m->fresh()->nama);
    }

    public function test_only_the_latest_application_grants_access(): void
    {
        $student = $this->mahasiswa();
        $this->assertNotNull($student->pengajuanDiterima());

        // Pengajuan baru yang masih diproses menutup akses dari pengajuan lama.
        $student->pengajuan()->create(['status' => 'diproses']);
        $student = $student->fresh();
        $this->assertNull($student->pengajuanDiterima());
        $this->actingAs($student)->get('/mahasiswa/logbook')->assertRedirect('/mahasiswa/dashboard');
    }

    public function test_logbook_is_locked_until_the_internship_starts(): void
    {
        $student = $this->mahasiswa(['status' => 'diterima', 'status_pelaksanaan' => 'belum_mulai']);
        $data = [
            'tanggal' => today()->format('Y-m-d'),
            'tanggal_selesai' => today()->format('Y-m-d'),
            'kegiatan' => 'Mengolah data',
            'capaian' => 'Tabel Excel hasil olahan',
            'link_bukti' => 'https://drive.google.com/file/d/bukti/view',
        ];

        $this->actingAs($student)->get('/mahasiswa/logbook')->assertOk()->assertSee('setelah Admin menandai magang');
        $this->post(route('mahasiswa.logbook.simpan'), $data)->assertSessionHasErrors('tanggal');
        $this->assertDatabaseCount('logbooks', 0);

        $student->pengajuan->update(['status_pelaksanaan' => 'berlangsung']);
        $this->post(route('mahasiswa.logbook.simpan'), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('logbooks', 1);
    }
}
