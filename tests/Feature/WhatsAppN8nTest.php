<?php

namespace Tests\Feature;

use App\Models\Divisi;
use App\Models\Pembimbing;
use App\Models\TimKerja;
use App\Models\User;
use App\Support\WhatsApp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppN8nTest extends TestCase
{
    use RefreshDatabase;

    private function atur(bool $aktif = true): void
    {
        config([
            'services.n8n.whatsapp_webhook' => $aktif ? 'http://n8n.test/webhook/simasta-wa' : null,
            'services.n8n.whatsapp_secret' => $aktif ? 'kunci-uji' : null,
            'services.n8n.admin_whatsapp' => '081230292962',
        ]);
    }

    private function pengajuanMenunggu(): array
    {
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Rani Uji']);
        $mahasiswa->mahasiswa()->create([
            'nama' => 'Rani Uji', 'email' => $mahasiswa->email, 'nim' => 'NIM-' . $mahasiswa->id,
            'no_telepon' => '0812-3456-7890', 'no_wa' => '081111111111', 'perguruan_tinggi' => 'Universitas Uji',
            'program_studi' => 'Informatika', 'jenis_kelamin' => 'Perempuan',
            'alamat_kampus' => 'Alamat Uji', 'semester' => 6, 'dosen_pembimbing' => 'Dosen Uji',
            'foto' => 'foto-profil/rani.jpg',
        ]);
        $pengajuan = $mahasiswa->pengajuan()->create([
            'status' => 'diproses',
            'periode_mulai' => '2027-01-05', 'periode_selesai' => '2027-04-05',
            'link_cv' => 'https://drive.google.com/file/d/cv-uji/view',
            'link_surat' => 'https://drive.google.com/file/d/surat-uji/view',
            'link_proposal' => 'https://drive.google.com/file/d/proposal-uji/view',
        ]);

        return [$mahasiswa, $pengajuan];
    }

    public function test_admin_acceptance_sends_whatsapp_to_the_student(): void
    {
        $this->atur();
        Http::fake(['n8n.test/*' => Http::response(['sent' => true])]);
        [, $pengajuan] = $this->pengajuanMenunggu();
        $tim = TimKerja::create(['nama' => 'Tim Uji', 'divisi_id' => Divisi::create(['nama' => 'Divisi Uji'])->id]);
        $pembimbing = Pembimbing::create(['nama' => 'Pembimbing Uji', 'tim_kerja_id' => $tim->id]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('admin.pengajuan.terima', $pengajuan), [
                'tim_kerja_id' => $tim->id, 'pembimbing_id' => $pembimbing->id, 'jobdesk' => 'Pengolahan data',
            ])->assertSessionHasNoErrors();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r->url() === 'http://n8n.test/webhook/simasta-wa'
            && $r->hasHeader('X-Simasta-Webhook-Key', 'kunci-uji')
            && $r['phone'] === '6281234567890'
            && str_contains($r['text'], 'DITERIMA')
            && str_contains($r['text'], 'Tim Uji')
            && str_contains($r['text'], 'Pembimbing Uji'));
    }

    public function test_admin_rejection_sends_whatsapp_with_reason_to_the_student(): void
    {
        $this->atur();
        Http::fake(['n8n.test/*' => Http::response(['sent' => true])]);
        [, $pengajuan] = $this->pengajuanMenunggu();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('admin.pengajuan.tolak', $pengajuan), [
                'catatan_admin' => 'Kuota periode ini sudah penuh.',
            ])->assertSessionHasNoErrors();

        $this->assertSame('ditolak', $pengajuan->fresh()->status);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r['phone'] === '6281234567890'
            && str_contains($r['text'], 'DITOLAK')
            && str_contains($r['text'], 'Kuota periode ini sudah penuh.'));
    }

    public function test_new_application_message_goes_to_the_admin_number(): void
    {
        $this->atur();
        Http::fake(['n8n.test/*' => Http::response(['sent' => true])]);
        [, $pengajuan] = $this->pengajuanMenunggu();

        WhatsApp::pengajuanBaru($pengajuan->load('user.mahasiswa'), 'Rani Uji');
        $this->app->terminate();

        Http::assertSent(fn (Request $r) => $r['phone'] === '6281230292962'
            && str_contains($r['text'], 'Rani Uji')
            && str_contains($r['text'], 'Universitas Uji')
            && str_contains($r['text'], route('admin.pengajuan.show', $pengajuan->id)));
    }

    public function test_nothing_is_sent_when_n8n_is_not_configured(): void
    {
        $this->atur(false);
        Http::fake();
        [, $pengajuan] = $this->pengajuanMenunggu();

        WhatsApp::pengajuanBaru($pengajuan->load('user.mahasiswa'), 'Rani Uji');
        $this->app->terminate();

        Http::assertNothingSent();
    }

    public function test_n8n_failure_does_not_break_acceptance(): void
    {
        $this->atur();
        Http::fake(['n8n.test/*' => Http::response('error', 500)]);
        [, $pengajuan] = $this->pengajuanMenunggu();
        $tim = TimKerja::create(['nama' => 'Tim Uji', 'divisi_id' => Divisi::create(['nama' => 'Divisi Uji'])->id]);
        $pembimbing = Pembimbing::create(['nama' => 'Pembimbing Uji', 'tim_kerja_id' => $tim->id]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('admin.pengajuan.terima', $pengajuan), [
                'tim_kerja_id' => $tim->id, 'pembimbing_id' => $pembimbing->id, 'jobdesk' => 'Pengolahan data',
            ])->assertRedirect(route('admin.pengajuan.index'));

        $this->assertSame('diterima', $pengajuan->fresh()->status);
    }

    public function test_phone_numbers_are_normalized(): void
    {
        $this->assertSame('6281230292962', WhatsApp::normalisasi('081230292962'));
        $this->assertSame('6281230292962', WhatsApp::normalisasi('+62 812-3029-2962'));
        $this->assertSame('6281230292962', WhatsApp::normalisasi('6281230292962'));
        $this->assertNull(WhatsApp::normalisasi('021-555'));
        $this->assertNull(WhatsApp::normalisasi(null));
    }
}
