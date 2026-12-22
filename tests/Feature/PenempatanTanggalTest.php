<?php

namespace Tests\Feature;

use App\Models\Divisi;
use App\Models\Pembimbing;
use App\Models\Pengajuan;
use App\Models\TimKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Admin tidak lagi mengisi tanggal aktual: tombol Mulai/Selesaikan Magang
 * mengikuti tanggal rencana, atau hari ini bila rencana belum tiba.
 */
class PenempatanTanggalTest extends TestCase
{
    use RefreshDatabase;

    private function pengajuan(string $mulai, string $selesai): Pengajuan
    {
        $mhs = User::factory()->create(['role' => 'mahasiswa']);
        $divisi = Divisi::create(['nama' => 'Divisi Uji'])->id;

        return $mhs->pengajuan()->create([
            'status' => 'diterima', 'status_pelaksanaan' => 'belum_mulai',
            'periode_mulai' => $mulai, 'periode_selesai' => $selesai,
            'tim_kerja_id' => TimKerja::create(['nama' => 'Tim Uji', 'divisi_id' => $divisi])->id,
            'pembimbing_id' => Pembimbing::create(['nama' => 'Pembimbing Uji', 'divisi_id' => $divisi])->id,
            'jobdesk' => 'Entri data',
        ]);
    }

    private function jalankan(Pengajuan $p, string $mulaiPada, string $selesaiPada): array
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->travelTo($mulaiPada);
        $this->patch(route('admin.penempatan.mulai', $p))->assertSessionHasNoErrors();
        $this->assertSame('berlangsung', $p->fresh()->status_pelaksanaan);
        $this->get(route('admin.penempatan.index'))->assertOk()
            ->assertSee('Selesaikan Magang')->assertDontSee('Aktual')->assertDontSee('tanggal_selesai_aktual');

        $this->travelTo($selesaiPada);
        $this->patch(route('admin.penempatan.selesai', $p))->assertSessionHasNoErrors();
        $p = $p->fresh();
        $this->assertSame('selesai', $p->status_pelaksanaan);

        return [$p->tanggal_mulai_aktual->toDateString(), $p->tanggal_selesai_aktual->toDateString()];
    }

    public function test_tombol_yang_diklik_terlambat_tetap_mengikuti_rencana(): void
    {
        $p = $this->pengajuan('2026-11-02', '2027-01-29');

        $this->assertSame(['2026-11-02', '2027-01-29'], $this->jalankan($p, '2026-11-10 09:00', '2027-02-05 09:00'));
    }

    public function test_mulai_atau_selesai_lebih_awal_memakai_hari_ini(): void
    {
        $p = $this->pengajuan('2026-11-02', '2027-01-29');

        $this->assertSame(['2026-10-28', '2027-01-15'], $this->jalankan($p, '2026-10-28 09:00', '2027-01-15 09:00'));
    }
}
