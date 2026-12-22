<?php

namespace Tests\Feature;

use App\Http\Controllers\Mahasiswa\LogbookController;
use App\Models\Logbook;
use App\Models\User;
use App\Services\PresensiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogbookPresensiTest extends TestCase
{
    use RefreshDatabase;

    private PresensiService $presensi;

    protected function setUp(): void
    {
        parent::setUp();

        // Pengganti schema presensi: data diisi langsung oleh tiap pengujian.
        $this->presensi = new class extends PresensiService {
            public array $absensi = [];
            public array $izin = [];
            public array $libur = [];

            protected function ambilHariLibur(string $mulai, string $akhir): iterable
            {
                return array_filter($this->libur, fn ($r) => $r->tanggal >= $mulai && $r->tanggal <= $akhir);
            }

            protected function ambilAbsensi(array $userIds, string $mulai, string $akhir): iterable
            {
                return array_filter($this->absensi, fn ($r) => in_array($r->simasta_user_id, $userIds)
                    && $r->tanggal >= $mulai && $r->tanggal <= $akhir);
            }

            protected function ambilIzin(array $userIds, string $mulai, string $akhir): iterable
            {
                return array_filter($this->izin, fn ($r) => in_array($r->simasta_user_id, $userIds)
                    && $r->tanggal_mulai <= $akhir && $r->tanggal_selesai >= $mulai);
            }
        };

        $this->app->instance(PresensiService::class, $this->presensi);
    }

    private function mahasiswa(): User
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
            'tanggal_mulai_aktual' => today()->startOfMonth()->subMonth(),
        ]);

        return $user->fresh();
    }

    private function absen(User $user, string $tanggal): void
    {
        $this->presensi->absensi[] = (object) [
            'simasta_user_id' => $user->id, 'tanggal' => $tanggal,
            'jam_masuk' => '07:31:00', 'jam_pulang' => null, 'status' => 'hadir',
        ];
    }

    private function isian(array $ubah = []): array
    {
        $isian = $ubah + [
            'tanggal' => today()->toDateString(),
            'kegiatan' => 'Melakukan perbaikan data sensus data 2026 dan membuat publikasi',
            'capaian' => 'Publikasi dan file Excel',
            'link_bukti' => 'https://onedrive.live.com/bukti-kegiatan',
        ];
        // Tanggal selesai wajib; kegiatan satu hari memakai tanggal yang sama.
        $isian['tanggal_selesai'] ??= $isian['tanggal'];

        return $isian;
    }

    public function test_logbook_opens_only_after_checking_in(): void
    {
        config(['services.presensi.wajib_absen' => true]);
        $this->travelTo('2026-12-16 09:00:00'); // hari kerja, agar tidak gagal saat dijalankan di akhir pekan
        $student = $this->mahasiswa();

        $this->actingAs($student)->get('/mahasiswa/logbook')->assertOk()->assertSee('belum absen masuk hari ini');
        $this->post(route('mahasiswa.logbook.simpan'), $this->isian())->assertSessionHasErrors('tanggal');
        $this->assertDatabaseCount('logbooks', 0);

        $this->absen($student, today()->toDateString());
        $this->post(route('mahasiswa.logbook.simpan'), $this->isian())->assertSessionHasNoErrors();

        $logbook = Logbook::sole();
        $this->assertSame(Logbook::DISETUJUI, $logbook->status);
        $this->get('/mahasiswa/logbook')->assertOk()->assertSee('Melakukan perbaikan data sensus');
    }

    public function test_unreadable_presensi_blocks_logbook_when_required(): void
    {
        config(['services.presensi.wajib_absen' => true]);
        $this->app->forgetInstance(PresensiService::class); // pakai service asli: schema presensi tidak ada di SQLite

        $this->actingAs($this->mahasiswa())->get('/mahasiswa/logbook')->assertOk()->assertSee('Data presensi tidak dapat dibaca');
        $this->post(route('mahasiswa.logbook.simpan'), $this->isian())->assertSessionHasErrors('tanggal');
        $this->assertDatabaseCount('logbooks', 0);
    }

    public function test_fields_need_five_characters_and_accept_any_web_link(): void
    {
        $this->actingAs($this->mahasiswa());

        $this->post(route('mahasiswa.logbook.simpan'), $this->isian(['kegiatan' => 'abc', 'capaian' => 'ab']))
            ->assertSessionHasErrors(['kegiatan', 'capaian']);
        $this->post(route('mahasiswa.logbook.simpan'), $this->isian(['link_bukti' => 'javascript:alert(1)']))
            ->assertSessionHasErrors('link_bukti');
        $this->assertDatabaseCount('logbooks', 0);

        $this->post(route('mahasiswa.logbook.simpan'), $this->isian(['link_bukti' => 'http://github.com/rani/tugas']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('logbooks', 1);
    }

    public function test_one_entry_can_cover_several_days_and_days_can_hold_several_entries(): void
    {
        $student = $this->mahasiswa();
        $mulai = today()->subDays(2)->toDateString();
        $this->actingAs($student);

        $this->post(route('mahasiswa.logbook.simpan'), $this->isian(['tanggal' => $mulai, 'tanggal_selesai' => today()->toDateString()]))
            ->assertSessionHasNoErrors();

        $logbook = Logbook::sole();
        $this->assertCount(3, $logbook->daftarTanggal());

        // Kegiatan lain pada hari yang sudah terisi tetap boleh (bar bertumpuk).
        $kemarin = today()->subDay()->toDateString();
        $this->post(route('mahasiswa.logbook.simpan'), $this->isian(['tanggal' => $kemarin, 'kegiatan' => 'Rapat evaluasi tim']))
            ->assertSessionHasNoErrors();
        $this->post(route('mahasiswa.logbook.simpan'), $this->isian(['tanggal' => today()->toDateString(), 'tanggal_selesai' => $mulai]))
            ->assertSessionHasErrors('tanggal_selesai');
        $this->assertDatabaseCount('logbooks', 2);

        $hari = collect($this->get('/mahasiswa/logbook')->assertOk()->viewData('kalender'))->flatten(1)->firstWhere('tanggal', $kemarin);
        $this->assertCount(2, $hari['logbooks']);

        // Batas kegiatan aktif per hari.
        for ($i = 2; $i < LogbookController::MAKS_PER_HARI; $i++) {
            $this->post(route('mahasiswa.logbook.simpan'), $this->isian(['tanggal' => $kemarin]))->assertSessionHasNoErrors();
        }
        $this->post(route('mahasiswa.logbook.simpan'), $this->isian(['tanggal' => $kemarin]))->assertSessionHasErrors('tanggal');
    }

    public function test_unfinished_activity_can_be_continued_from_the_dropdown(): void
    {
        $student = $this->mahasiswa();
        $this->actingAs($student);
        $kemarin = today()->subDay()->toDateString();

        $this->post(route('mahasiswa.logbook.simpan'), $this->isian(['tanggal' => $kemarin, 'berlanjut' => '1']))
            ->assertSessionHasNoErrors();
        $awal = Logbook::sole();
        $this->assertTrue($awal->berlanjut);

        // Muncul di pilihan "Lanjutkan kegiatan yang belum selesai".
        $this->get('/mahasiswa/logbook')->assertOk()->assertSee('Lanjutkan kegiatan yang belum selesai');

        // Tidak bisa melanjutkan pada tanggal yang sama atau sebelumnya.
        $this->post(route('mahasiswa.logbook.simpan'), $this->isian(['tanggal' => $kemarin, 'lanjutan_dari' => $awal->id]))
            ->assertSessionHasErrors('lanjutan_dari');

        $this->post(route('mahasiswa.logbook.simpan'), $this->isian(['lanjutan_dari' => $awal->id, 'capaian' => 'Progres hari kedua']))
            ->assertSessionHasNoErrors()->assertSessionHas('tanggal_tersimpan', today()->toDateString());

        $lanjutan = Logbook::latest('id')->first();
        $this->assertSame($awal->id, (int) $lanjutan->lanjutan_dari);
        $this->assertFalse($lanjutan->berlanjut);
        $this->assertFalse($awal->fresh()->berlanjut);

        // Masih bisa menambah kegiatan lain dengan topik berbeda di hari yang sama.
        $this->post(route('mahasiswa.logbook.simpan'), $this->isian(['kegiatan' => 'Rapat koordinasi tim']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('logbooks', 3);
        $this->get('/mahasiswa/logbook')->assertOk()->assertDontSee('Lanjutkan kegiatan yang belum selesai');
    }

    public function test_admin_rejects_approves_and_deletes_and_student_can_refill(): void
    {
        $student = $this->mahasiswa();
        $this->actingAs($student)->post(route('mahasiswa.logbook.simpan'), $this->isian());
        $logbook = Logbook::sole();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post(route('admin.logbook.tolak', $logbook), ['catatan_admin' => ''])->assertSessionHasErrors('catatan_admin');
        $this->post(route('admin.logbook.tolak', $logbook), ['catatan_admin' => 'Bukti tidak sesuai'])->assertSessionHasNoErrors();
        $this->assertSame(Logbook::DITOLAK, $logbook->fresh()->status);

        $this->post(route('admin.logbook.setujui', $logbook))->assertSessionHasNoErrors();
        $this->assertSame(Logbook::DISETUJUI, $logbook->fresh()->status);

        $this->post(route('admin.logbook.tolak', $logbook), ['catatan_admin' => 'Bukti tidak sesuai']);

        // Mahasiswa mengisi ulang logbook yang ditolak: entri lama diganti.
        $this->actingAs($student)->post(route('mahasiswa.logbook.simpan'), $this->isian(['kegiatan' => 'Perbaikan isian kegiatan', 'ganti_id' => $logbook->id]))
            ->assertSessionHasNoErrors();
        $baru = Logbook::sole();
        $this->assertSame('Perbaikan isian kegiatan', $baru->kegiatan);
        $this->assertSame(Logbook::DISETUJUI, $baru->status);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->delete(route('admin.logbook.hapus', $baru))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('logbooks', 0);
    }

    public function test_approved_wfh_day_opens_logbook(): void
    {
        config(['services.presensi.wajib_absen' => true]);
        $student = $this->mahasiswa();
        // Bentuk baris yang ditulis presensi saat Admin menyetujui WFH: tanpa jam, mode wfh.
        $this->presensi->absensi[] = (object) [
            'simasta_user_id' => $student->id, 'tanggal' => today()->toDateString(),
            'jam_masuk' => null, 'jam_pulang' => null, 'status' => 'hadir', 'mode' => 'wfh',
        ];

        $this->actingAs($student)->get('/mahasiswa/logbook')->assertOk()->assertSee('Hadir (WFH)');
        $this->post(route('mahasiswa.logbook.simpan'), $this->isian())->assertSessionHasNoErrors();
        $this->assertDatabaseCount('logbooks', 1);
    }

    public function test_national_holidays_follow_presensi_calendar(): void
    {
        config(['services.presensi.wajib_absen' => true]);
        $this->travelTo('2026-12-28 09:00:00');
        $student = $this->mahasiswa();
        $this->presensi->libur[] = (object) ['tanggal' => '2026-12-25', 'keterangan' => '[Kalender Indonesia] Hari Raya Natal'];
        $this->absen($student, '2026-12-24');
        $this->absen($student, '2026-12-28');
        $this->actingAs($student);

        $hari = collect($this->get('/mahasiswa/logbook')->assertOk()->assertSee('Hari Raya Natal')->viewData('kalender'))
            ->flatten(1)->firstWhere('tanggal', '2026-12-25');
        $this->assertSame(['kode' => 'libur', 'label' => 'Hari Raya Natal'], array_slice($hari['presensi'], 0, 2));
        $this->assertFalse($hari['bisa_isi']);

        // Rentang yang melewati tanggal merah dan akhir pekan tidak menuntut absen di hari libur.
        $this->post(route('mahasiswa.logbook.simpan'), $this->isian(['tanggal' => '2026-12-24', 'tanggal_selesai' => '2026-12-28']))
            ->assertSessionHasNoErrors();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.logbook.index', ['bulan' => 12, 'tahun' => 2026]))
            ->assertOk()->assertSee('title="Hari Raya Natal"', false);
        $this->get(route('admin.logbook.show', $student))->assertOk()->assertSee('Libur');
    }

    public function test_admin_monitoring_shows_attendance_with_logbook(): void
    {
        $student = $this->mahasiswa();
        $kemarin = today()->subDay();
        while ($kemarin->isWeekend()) {
            $kemarin->subDay();
        }

        $this->presensi->izin[] = (object) [
            'simasta_user_id' => $student->id, 'tanggal_mulai' => $kemarin->toDateString(),
            'tanggal_selesai' => $kemarin->toDateString(), 'jenis' => 'sakit',
            'keterangan' => 'Demam', 'status_persetujuan' => 'disetujui',
        ];
        $bulan = ['bulan' => $kemarin->month, 'tahun' => $kemarin->year];

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.logbook.index', $bulan))
            ->assertOk()->assertSee('Rani Uji · ' . $kemarin->toDateString() . ' · Sakit', false)
            ->assertDontSee('Data presensi belum dapat dibaca');
        // Tab Presensi sudah dihapus; rekap H/I/S/A tampil di kolom akhir tabel Logbook.
        $this->get(route('admin.logbook.index', $bulan + ['tampilan' => 'presensi']))
            ->assertOk()->assertSee('H / I / S / A')->assertSee('title="Sakit">1</span>', false)
            ->assertDontSee('Rekap Presensi Mahasiswa')->assertDontSee('bi-fingerprint');
        $this->get(route('admin.logbook.show', $student))->assertOk();
    }
}
