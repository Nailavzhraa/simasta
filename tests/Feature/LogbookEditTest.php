<?php

namespace Tests\Feature;

use App\Models\Logbook;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogbookEditTest extends TestCase
{
    use RefreshDatabase;

    private function mahasiswa(string $nama, string $pelaksanaan = 'berlangsung'): User
    {
        $user = User::factory()->create(['role' => 'mahasiswa', 'name' => $nama]);
        $user->mahasiswa()->create([
            'nama' => $nama, 'email' => $user->email, 'nim' => 'NIM-' . $user->id,
            'no_telepon' => '081234567890', 'perguruan_tinggi' => 'Universitas Uji',
            'program_studi' => 'Informatika', 'jenis_kelamin' => 'Perempuan',
            'alamat_kampus' => 'Alamat Uji', 'semester' => 6, 'dosen_pembimbing' => 'Dosen Uji', 'foto' => 'foto-profil/uji.jpg',
        ]);
        $user->pengajuan()->create([
            'status' => 'diterima', 'status_pelaksanaan' => $pelaksanaan,
            'tanggal_mulai_aktual' => today()->subMonth(),
        ]);

        return $user->fresh();
    }

    private function logbook(User $user, string $status = 'disetujui'): Logbook
    {
        return Logbook::create([
            'user_id' => $user->id, 'pengajuan_id' => $user->pengajuan->id,
            'tanggal' => today()->subDays(3), 'tanggal_selesai' => null,
            'kegiatan' => 'Kegiatan awal', 'capaian' => 'Capaian awal', 'link_bukti' => 'https://example.com/awal',
            'status' => $status, 'catatan_admin' => $status === 'ditolak' ? 'Bukti kurang' : null,
        ]);
    }

    private function isian(): array
    {
        return ['kegiatan' => 'Kegiatan sudah diperbaiki', 'capaian' => 'Capaian sudah diperbaiki', 'link_bukti' => 'https://example.com/baru'];
    }

    public function test_mahasiswa_bisa_mengedit_logbook_sendiri_tanpa_mengubah_tanggal(): void
    {
        $rani = $this->mahasiswa('Rani Uji');
        $lb = $this->logbook($rani);
        $tanggal = $lb->tanggal->toDateString();

        $this->actingAs($rani)
            ->put(route('mahasiswa.logbook.ubah', $lb), $this->isian() + ['tanggal' => today()->toDateString()])
            ->assertRedirect()
            ->assertSessionHas('success');

        $lb->refresh();
        $this->assertSame('Kegiatan sudah diperbaiki', $lb->kegiatan);
        $this->assertSame('https://example.com/baru', $lb->link_bukti);
        $this->assertSame($tanggal, $lb->tanggal->toDateString());
        $this->assertSame(Logbook::DISETUJUI, $lb->status);
    }

    public function test_edit_logbook_ditolak_mengembalikan_status_disetujui(): void
    {
        $rani = $this->mahasiswa('Rani Uji');
        $lb = $this->logbook($rani, Logbook::DITOLAK);

        $this->actingAs($rani)->put(route('mahasiswa.logbook.ubah', $lb), $this->isian())->assertRedirect();

        $lb->refresh();
        $this->assertSame(Logbook::DISETUJUI, $lb->status);
        $this->assertNull($lb->catatan_admin);
    }

    public function test_tidak_bisa_mengedit_logbook_milik_orang_lain(): void
    {
        $rani = $this->mahasiswa('Rani Uji');
        $budi = $this->mahasiswa('Budi Lain');
        $lb = $this->logbook($budi);

        $this->actingAs($rani)->put(route('mahasiswa.logbook.ubah', $lb), $this->isian())->assertForbidden();
        $this->assertSame('Kegiatan awal', $lb->fresh()->kegiatan);
    }

    public function test_validasi_dan_magang_selesai_menolak_edit(): void
    {
        $rani = $this->mahasiswa('Rani Uji');
        $lb = $this->logbook($rani);

        $this->actingAs($rani)
            ->put(route('mahasiswa.logbook.ubah', $lb), ['kegiatan' => '', 'capaian' => 'ok', 'link_bukti' => 'bukan-tautan'])
            ->assertSessionHasErrors(['kegiatan', 'capaian', 'link_bukti']);

        $selesai = $this->mahasiswa('Sari Selesai', 'selesai');
        $lbSelesai = $this->logbook($selesai);
        $this->actingAs($selesai)->put(route('mahasiswa.logbook.ubah', $lbSelesai), $this->isian())->assertSessionHasErrors('kegiatan');
        $this->assertSame('Kegiatan awal', $lbSelesai->fresh()->kegiatan);
    }

    public function test_rentang_kegiatan_bisa_diperpanjang_lewat_edit(): void
    {
        $rani = $this->mahasiswa('Rani Uji');
        $lb = $this->logbook($rani); // tanggal = 3 hari lalu, satu hari

        $baru = today()->subDays(2)->toDateString();
        $this->actingAs($rani)
            ->put(route('mahasiswa.logbook.ubah', $lb), $this->isian() + ['tanggal_selesai' => $baru])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $lb->refresh();
        $this->assertSame($baru, $lb->tanggal_selesai->toDateString());
        $this->assertCount(2, $lb->daftarTanggal());

        // Tidak boleh sebelum tanggal mulai atau melewati hari ini.
        $this->actingAs($rani)
            ->put(route('mahasiswa.logbook.ubah', $lb), $this->isian() + ['tanggal_selesai' => today()->subDays(5)->toDateString()])
            ->assertSessionHasErrors('tanggal_selesai');
        $this->actingAs($rani)
            ->put(route('mahasiswa.logbook.ubah', $lb), $this->isian() + ['tanggal_selesai' => today()->addDay()->toDateString()])
            ->assertSessionHasErrors('tanggal_selesai');
        $this->assertSame($baru, $lb->fresh()->tanggal_selesai->toDateString());

        // Dipersingkat lagi jadi satu tanggal.
        $mulai = $lb->tanggal->toDateString();
        $this->actingAs($rani)
            ->put(route('mahasiswa.logbook.ubah', $lb), $this->isian() + ['tanggal_selesai' => $mulai])
            ->assertSessionHasNoErrors();
        $this->assertNull($lb->fresh()->tanggal_selesai);
        $this->assertCount(1, $lb->fresh()->daftarTanggal());
    }

    public function test_bar_lanjutan_yang_menempel_digabung_jadi_satu(): void
    {
        $hari = function (string $tgl, array $lbs) {
            return ['tanggal' => $tgl, 'logbooks' => $lbs, 'akhir_pekan' => false, 'libur' => false];
        };
        $a = ['id' => 1, 'tanggal' => '2026-12-07', 'tanggal_selesai' => null, 'rangkaian' => 1, 'sambung_ke' => true, 'berlanjut' => false];
        $b = ['id' => 2, 'tanggal' => '2026-12-08', 'tanggal_selesai' => null, 'rangkaian' => 1, 'sambung_dari' => true, 'berlanjut' => false];
        $minggu = [
            $hari('2026-12-06', []), $hari('2026-12-07', [$a]), $hari('2026-12-08', [$b]),
            $hari('2026-12-09', []), $hari('2026-12-10', []), $hari('2026-12-11', []), $hari('2026-12-12', []),
        ];

        $bar = \App\Http\Controllers\Mahasiswa\LogbookController::barMingguan([$minggu])[0]['bar'];

        $this->assertCount(1, $bar);
        $this->assertSame(2, $bar[0]['kolom']);
        $this->assertSame(2, $bar[0]['lebar']);
        $this->assertTrue($bar[0]['judul']);
    }

    public function test_mahasiswa_bisa_menghapus_logbook_sendiri_saja(): void
    {
        $rani = $this->mahasiswa('Rani Uji');
        $budi = $this->mahasiswa('Budi Lain');
        $milikRani = $this->logbook($rani);
        $milikBudi = $this->logbook($budi);

        $this->actingAs($rani)->delete(route('mahasiswa.logbook.hapus', $milikBudi))->assertForbidden();
        $this->assertNotNull($milikBudi->fresh());

        $this->actingAs($rani)->delete(route('mahasiswa.logbook.hapus', $milikRani))
            ->assertRedirect()->assertSessionHas('success');
        $this->assertNull($milikRani->fresh());

        $selesai = $this->mahasiswa('Sari Selesai', 'selesai');
        $lb = $this->logbook($selesai);
        $this->actingAs($selesai)->delete(route('mahasiswa.logbook.hapus', $lb))->assertSessionHasErrors('kegiatan');
        $this->assertNotNull($lb->fresh());
    }

    public function test_hapus_merapikan_rangkaian_kegiatan_berlanjut(): void
    {
        $rani = $this->mahasiswa('Rani Uji');
        $buat = fn (int $hariLalu, ?int $induk, bool $berlanjut) => Logbook::create([
            'user_id' => $rani->id, 'pengajuan_id' => $rani->pengajuan->id,
            'tanggal' => today()->subDays($hariLalu), 'kegiatan' => 'Rangkaian', 'capaian' => 'Hari ' . $hariLalu,
            'link_bukti' => 'https://example.com/x', 'status' => 'disetujui',
            'berlanjut' => $berlanjut, 'lanjutan_dari' => $induk,
        ]);
        $a = $buat(5, null, false);
        $b = $buat(4, $a->id, false);
        $c = $buat(3, $a->id, false);

        // Isian terakhir dihapus: tanda "belum selesai" tidak dimunculkan lagi (centangnya sudah dihapus).
        $this->actingAs($rani)->delete(route('mahasiswa.logbook.hapus', $c))->assertRedirect();
        $this->assertFalse((bool) $b->fresh()->berlanjut);

        // Kepala rangkaian dihapus: isian berikutnya jadi kepala baru.
        $this->actingAs($rani)->delete(route('mahasiswa.logbook.hapus', $a))->assertRedirect();
        $this->assertNull($b->fresh()->lanjutan_dari);
    }
}
