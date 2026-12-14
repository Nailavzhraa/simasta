<?php

namespace Tests\Feature;

use App\Models\Logbook;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotifikasiProsesTest extends TestCase
{
    use RefreshDatabase;

    private function mahasiswaDiterima(): User
    {
        $user = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Rani Uji']);
        $user->mahasiswa()->create([
            'nama' => 'Rani Uji', 'email' => $user->email, 'nim' => 'NIM-' . $user->id,
            'no_telepon' => '081234567890', 'perguruan_tinggi' => 'Universitas Uji',
            'program_studi' => 'Informatika', 'jenis_kelamin' => 'Perempuan',
            'alamat_kampus' => 'Alamat Uji', 'semester' => 6, 'dosen_pembimbing' => 'Dosen Uji',
            'foto' => 'foto-profil/rani.jpg',
        ]);
        $user->pengajuan()->create([
            'status' => 'diterima',
            'status_pelaksanaan' => 'berlangsung',
            'tanggal_mulai_aktual' => today()->subMonth(),
        ]);

        return $user->fresh();
    }

    public function test_tolak_logbook_memberi_notifikasi_yang_membuka_halaman_logbook(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mhs = $this->mahasiswaDiterima();
        $logbook = Logbook::create([
            'user_id' => $mhs->id, 'pengajuan_id' => $mhs->pengajuan->id,
            'tanggal' => today()->subDays(3)->toDateString(),
            'kegiatan' => 'Entri data survei harga', 'capaian' => 'Data terentri',
            'link_bukti' => 'https://onedrive.live.com/bukti', 'status' => Logbook::DISETUJUI,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.logbook.tolak', $logbook), ['catatan_admin' => 'Bukti belum bisa dibuka'])
            ->assertSessionHasNoErrors();

        $notif = $mhs->fresh()->notifications()->sole();
        $this->assertSame('Logbook Ditolak', $notif->data['title']);
        $this->assertStringContainsString('Bukti belum bisa dibuka', $notif->data['message']);

        $this->actingAs($mhs)
            ->post(route('mahasiswa.notifikasi.buka', $notif->id))
            ->assertRedirect(route('mahasiswa.logbook', [], false));
        $this->assertNotNull($notif->fresh()->read_at);
    }

    public function test_notifikasi_tidak_mengarah_ke_situs_lain(): void
    {
        $mhs = $this->mahasiswaDiterima();
        $mhs->notify(new \App\Notifications\ProsesMagangNotification('Uji', 'Pesan', 'https://situs-asing.example/curi'));
        $notif = $mhs->notifications()->sole();

        $this->actingAs($mhs)
            ->post(route('mahasiswa.notifikasi.buka', $notif->id))
            ->assertRedirect(route('mahasiswa.dokumen'));
    }
}
