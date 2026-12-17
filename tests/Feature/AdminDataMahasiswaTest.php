<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDataMahasiswaTest extends TestCase
{
    use RefreshDatabase;

    private function mahasiswa(string $nama, ?string $status = null, ?string $pelaksanaan = null): User
    {
        $user = User::factory()->create(['role' => 'mahasiswa', 'name' => $nama]);
        $user->mahasiswa()->create([
            'nama' => $nama, 'email' => $user->email, 'nim' => 'NIM-' . $user->id,
            'no_telepon' => '081111111111', 'perguruan_tinggi' => 'Universitas Uji',
            'program_studi' => 'Informatika', 'jenis_kelamin' => 'Perempuan',
            'alamat_kampus' => 'Alamat Uji', 'semester' => 6, 'dosen_pembimbing' => 'Dosen Uji',
        ]);
        if ($status) {
            $user->pengajuan()->create(array_filter([
                'status' => $status, 'status_pelaksanaan' => $pelaksanaan,
                'periode_mulai' => '2027-01-05', 'periode_selesai' => '2027-04-05',
            ]));
        }

        return $user;
    }

    public function test_data_mahasiswa_hanya_berisi_mahasiswa_yang_diterima(): void
    {
        $this->mahasiswa('Belum Daftar Uji');
        $this->mahasiswa('Menunggu Uji', 'diproses');
        $this->mahasiswa('Ditolak Uji', 'ditolak');
        $this->mahasiswa('BelumMulai Uji', 'diterima', 'belum_mulai');
        $this->mahasiswa('Aktif Uji', 'diterima', 'berlangsung');
        $this->mahasiswa('Selesai Uji', 'diterima', 'selesai');

        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.mahasiswa.index'))
            ->assertOk()
            ->assertSeeInOrder(['Belum Mulai Magang', 'Aktif Magang', 'Selesai Magang', 'Total Mahasiswa Magang'])
            ->assertSee('3 mahasiswa')
            ->assertSee('BelumMulai Uji')->assertSee('Aktif Uji')->assertSee('Selesai Uji')
            ->assertDontSee('Belum Daftar Uji')->assertDontSee('Menunggu Uji')->assertDontSee('Ditolak Uji')
            ->assertDontSee('Tambah Mahasiswa')
            ->assertDontSee('Dalam Pengajuan');

        $this->get(route('admin.mahasiswa.index', ['status' => 'berlangsung']))
            ->assertOk()->assertSee('Aktif Uji')->assertDontSee('Selesai Uji')->assertSee('1 mahasiswa');

        // Tautan lama (status=ditolak) tidak error dan tidak menampilkan yang ditolak.
        $this->get(route('admin.mahasiswa.index', ['status' => 'ditolak']))
            ->assertOk()->assertDontSee('Ditolak Uji')->assertSee('3 mahasiswa');

        // Verifikasi Magang: Total Pengajuan di kolom terakhir dan menghitung semua pengajuan.
        $this->get(route('admin.pengajuan.index'))
            ->assertOk()
            ->assertSeeInOrder(['Menunggu Verifikasi', 'Diterima', 'Ditolak', 'Total Pengajuan']);
    }
}
