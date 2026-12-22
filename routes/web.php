<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DivisiController;
use App\Http\Controllers\Admin\LaporanController as AdminLaporanController;
use App\Http\Controllers\Admin\LogbookController as AdminLogbookController;
use App\Http\Controllers\Admin\MahasiswaController;
use App\Http\Controllers\Admin\NotifikasiController as AdminNotifikasiController;
use App\Http\Controllers\Admin\PembimbingController;
use App\Http\Controllers\Admin\PenempatanController;
use App\Http\Controllers\Admin\PengajuanController as AdminPengajuanController;
use App\Http\Controllers\Admin\PenilaianController as AdminPenilaianController;
use App\Http\Controllers\Admin\SertifikatController as AdminSertifikatController;
use App\Http\Controllers\Admin\SuratKeteranganController as AdminSuratKeteranganController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\Mahasiswa\DokumenController;
use App\Http\Controllers\Mahasiswa\LogbookController as MahasiswaLogbookController;
use App\Http\Controllers\Mahasiswa\NotifikasiController as MahasiswaNotifikasiController;
use App\Http\Controllers\Mahasiswa\PengajuanDraftController;
use App\Http\Controllers\Mahasiswa\PenilaianController as MahasiswaPenilaianController;
use App\Http\Controllers\Mahasiswa\SuratKeteranganController as MahasiswaSuratKeteranganController;
use App\Http\Controllers\PengajuanController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PUBLIK
|--------------------------------------------------------------------------
*/

Route::view('/', 'home');

/*
|--------------------------------------------------------------------------
| AUTENTIKASI (khusus tamu)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.index')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::view('/register', 'auth.index');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');

    // Login dengan Google
    Route::get('/auth/google/redirect', [GoogleController::class, 'redirect']);
    Route::get('/auth/google/callback', [GoogleController::class, 'callback']);
    Route::get('/auth/google/confirm', [GoogleController::class, 'confirm'])->name('google.confirm');
    Route::post('/auth/google/confirm', [GoogleController::class, 'link'])->middleware('throttle:5,1');

    // Lupa dan reset kata sandi
    Route::get('/forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLinkEmail'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});

// Verifikasi OTP email
Route::get('/verifikasi-otp', [OtpController::class, 'show'])->name('otp.show');
Route::post('/verifikasi-otp', [OtpController::class, 'verify'])->middleware('throttle:10,1')->name('otp.verify');
Route::post('/verifikasi-otp/kirim-ulang', [OtpController::class, 'resend'])->middleware('throttle:3,1')->name('otp.resend');

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| MAHASISWA
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:mahasiswa', \App\Http\Middleware\IngatkanAbsen::class])
    ->prefix('mahasiswa')
    ->name('mahasiswa.')
    ->group(function () {
        // Profil dan notifikasi tetap terbuka sebelum profil lengkap.
        Route::get('/profil', [ProfileController::class, 'show'])->name('profil');
        Route::post('/profil', [ProfileController::class, 'update'])->name('profil.simpan');
        Route::post('/notifikasi/{notificationId}/buka', [MahasiswaNotifikasiController::class, 'buka'])->name('notifikasi.buka');
        Route::post('/notifikasi/baca-semua', [MahasiswaNotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');

        Route::middleware('profil.lengkap')->group(function () {
            Route::view('/dashboard', 'mahasiswa.dashboard')->name('dashboard');
            Route::view('/bantuan', 'mahasiswa.bantuan')->name('bantuan');
            Route::view('/pengumuman', 'mahasiswa.pengumuman')->name('pengumuman');
            Route::redirect('/penempatan', '/mahasiswa/profil#posisi')->name('penempatan');

            // Dokumen dan pengajuan magang
            Route::get('/dokumen', [DokumenController::class, 'index'])->name('dokumen');
            Route::post('/dokumen', [DokumenController::class, 'store'])->name('dokumen.store');
            Route::get('/pengajuan', [PengajuanController::class, 'index'])->name('pengajuan');
            Route::post('/pengajuan', [PengajuanController::class, 'store'])->name('pengajuan.simpan');
            Route::get('/pengajuan/draft', [PengajuanDraftController::class, 'show'])->name('pengajuan.draft.show');
            Route::post('/pengajuan/draft', [PengajuanDraftController::class, 'save'])->middleware('throttle:60,1')->name('pengajuan.draft.save');
            Route::delete('/pengajuan/draft', [PengajuanDraftController::class, 'destroy'])->name('pengajuan.draft.destroy');

            // Fitur yang terbuka setelah magang diterima
            Route::middleware('magang.diterima')->group(function () {
                Route::get('/presensi', fn () => redirect()->away(config('services.presensi.url')))->name('presensi');

                Route::get('/logbook', [MahasiswaLogbookController::class, 'index'])->name('logbook');
                Route::post('/logbook', [MahasiswaLogbookController::class, 'store'])->name('logbook.simpan');
                Route::put('/logbook/{logbook}', [MahasiswaLogbookController::class, 'update'])->whereNumber('logbook')->name('logbook.ubah');
                Route::delete('/logbook/{logbook}', [MahasiswaLogbookController::class, 'destroy'])->whereNumber('logbook')->name('logbook.hapus');
                Route::get('/logbook/laporan', [MahasiswaLogbookController::class, 'laporan'])->name('logbook.laporan');

                Route::get('/penilaian', [MahasiswaPenilaianController::class, 'index'])->name('penilaian');
                Route::get('/penilaian/sertifikat/pdf', [MahasiswaPenilaianController::class, 'sertifikatPdf'])->name('sertifikat.pdf');
                Route::post('/penilaian/template', [MahasiswaPenilaianController::class, 'kirimTemplate'])->name('penilaian.template.kirim');
                Route::get('/penilaian/hasil/{berkas}/unduh', [MahasiswaPenilaianController::class, 'unduhHasil'])->name('penilaian.hasil.unduh');

                Route::get('/surat', [MahasiswaSuratKeteranganController::class, 'index'])->name('surat');
                Route::post('/surat/loa/ajukan', [MahasiswaSuratKeteranganController::class, 'ajukanLoa'])->middleware('throttle:5,1')->name('surat.loa.ajukan');
                Route::get('/surat/loa/pdf', [MahasiswaSuratKeteranganController::class, 'loaPdf'])->name('surat.loa.pdf');
                Route::post('/surat/selesai/ajukan', [MahasiswaSuratKeteranganController::class, 'ajukanSelesai'])->middleware('throttle:5,1')->name('surat.selesai.ajukan');
                Route::get('/surat/selesai/pdf', [MahasiswaSuratKeteranganController::class, 'selesaiPdf'])->name('surat.selesai.pdf');
            });
        });
    });

/*
|--------------------------------------------------------------------------
| PEMBIMBING
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:pembimbing'])
    ->prefix('pembimbing')
    ->name('pembimbing.')
    ->group(function () {
        Route::view('/dashboard', 'pembimbing.dashboard')->name('dashboard');
    });

/*
|--------------------------------------------------------------------------
| ADMIN
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Notifikasi
        Route::post('/notifikasi/{notificationId}/buka', [AdminNotifikasiController::class, 'buka'])->name('notifikasi.buka');
        Route::post('/notifikasi/baca-semua', [AdminNotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');

        // Data mahasiswa: admin.mahasiswa.index, .create, .store, .show, .edit, .update, .destroy
        Route::resource('mahasiswa', MahasiswaController::class);

        // Pengajuan magang: daftar, detail, dan keputusan
        Route::get('/pengajuan', [AdminPengajuanController::class, 'index'])->name('pengajuan.index');
        Route::get('/pengajuan/{pengajuan}', [AdminPengajuanController::class, 'show'])->name('pengajuan.show');
        Route::get('/pengajuan/{pengajuan}/dokumen/{jenis}', [AdminPengajuanController::class, 'dokumen'])->name('pengajuan.dokumen');
        Route::post('/pengajuan/{pengajuan}/verifikasi', [AdminPengajuanController::class, 'verifikasi'])->name('pengajuan.verifikasi');
        Route::post('/pengajuan/{pengajuan}/terima', [AdminPengajuanController::class, 'terima'])->name('pengajuan.terima');
        Route::post('/pengajuan/{pengajuan}/tolak', [AdminPengajuanController::class, 'tolak'])->name('pengajuan.tolak');

        // Penempatan magang
        Route::get('/penempatan', [PenempatanController::class, 'index'])->name('penempatan.index');
        Route::post('/penempatan/{pengajuan}', [PenempatanController::class, 'simpan'])->name('penempatan.simpan');
        Route::patch('/penempatan/{pengajuan}/mulai', [PenempatanController::class, 'mulai'])->name('penempatan.mulai');
        Route::patch('/penempatan/{pengajuan}/selesai', [PenempatanController::class, 'selesai'])->name('penempatan.selesai');

        // Logbook
        Route::get('/logbook', [AdminLogbookController::class, 'index'])->name('logbook.index');
        Route::get('/logbook/mahasiswa/{user}', [AdminLogbookController::class, 'show'])->name('logbook.show');
        Route::post('/logbook/{logbook}/setujui', [AdminLogbookController::class, 'setujui'])->name('logbook.setujui');
        Route::post('/logbook/{logbook}/tolak', [AdminLogbookController::class, 'tolak'])->name('logbook.tolak');
        Route::delete('/logbook/{logbook}', [AdminLogbookController::class, 'hapus'])->name('logbook.hapus');

        // Tim kerja (URL /admin/divisi dipertahankan sebagai pengalihan)
        Route::get('/tim-kerja', [DivisiController::class, 'index'])->name('tim-kerja.index');
        Route::post('/tim-kerja', [DivisiController::class, 'simpanTimKerja'])->name('tim-kerja.simpan');
        Route::put('/tim-kerja/{timKerja}', [DivisiController::class, 'updateTimKerja'])->name('tim-kerja.update');
        Route::delete('/tim-kerja/{timKerja}', [DivisiController::class, 'hapusTimKerja'])->name('tim-kerja.hapus');
        Route::redirect('/divisi', '/admin/tim-kerja')->name('divisi.index');

        // Penilaian, sertifikat, dan surat keterangan (satu halaman bertab)
        Route::get('/penilaian', [AdminPenilaianController::class, 'index'])->name('penilaian.index');
        Route::post('/penilaian/{pengajuan}/hasil', [AdminPenilaianController::class, 'kirimHasil'])->name('penilaian.hasil.kirim');
        Route::get('/penilaian/berkas/{berkas}/template', [AdminPenilaianController::class, 'unduhTemplate'])->name('penilaian.template.unduh');

        Route::post('/sertifikat/{pengajuan}/terbitkan', [AdminSertifikatController::class, 'terbitkan'])->name('sertifikat.terbitkan');
        Route::post('/sertifikat/{pengajuan}/perbarui', [AdminSertifikatController::class, 'perbarui'])->name('sertifikat.perbarui');
        Route::post('/sertifikat/{pengajuan}/pdf', [AdminSertifikatController::class, 'simpanPdf'])->name('sertifikat.pdf.simpan');
        Route::get('/sertifikat/{pengajuan}/pdf', [AdminSertifikatController::class, 'lihatPdf'])->name('sertifikat.pdf');

        Route::get('/surat', fn () => redirect()->route('admin.penilaian.index', ['tab' => 'surat']))->name('surat.index');
        Route::post('/surat/{pengajuan}/loa', [AdminSuratKeteranganController::class, 'simpanLoa'])->name('surat.loa.simpan');
        Route::post('/surat/{pengajuan}/loa/pdf', [AdminSuratKeteranganController::class, 'simpanPdfLoa'])->name('surat.loa.pdf.simpan');
        Route::get('/surat/{pengajuan}/loa/pdf', [AdminSuratKeteranganController::class, 'lihatPdfLoa'])->name('surat.loa.pdf');
        Route::post('/surat/{pengajuan}/selesai', [AdminSuratKeteranganController::class, 'simpanSelesai'])->name('surat.selesai.simpan');
        Route::post('/surat/{pengajuan}/selesai/pdf', [AdminSuratKeteranganController::class, 'simpanPdfSelesai'])->name('surat.selesai.pdf.simpan');
        Route::get('/surat/{pengajuan}/selesai/pdf', [AdminSuratKeteranganController::class, 'lihatPdfSelesai'])->name('surat.selesai.pdf');

        // Laporan akhir (route statis harus sebelum {laporan})
        Route::get('/laporan', [AdminLaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/export/csv', [AdminLaporanController::class, 'exportCsv'])->name('laporan.export');
        Route::get('/laporan/{laporan}', [AdminLaporanController::class, 'show'])->name('laporan.show');
        Route::get('/laporan/{laporan}/unduh', [AdminLaporanController::class, 'unduh'])->name('laporan.unduh');
        Route::post('/laporan/{laporan}/status', [AdminLaporanController::class, 'updateStatus'])->name('laporan.status');

        // Pembimbing lapangan
        Route::get('/pembimbing', [PembimbingController::class, 'index'])->name('pembimbing.index');
        Route::get('/pembimbing/create', [PembimbingController::class, 'create'])->name('pembimbing.create');
        Route::post('/pembimbing', [PembimbingController::class, 'store'])->name('pembimbing.simpan');
        Route::get('/pembimbing/{pembimbing}/edit', [PembimbingController::class, 'edit'])->name('pembimbing.edit');
        Route::match(['put', 'patch'], '/pembimbing/{pembimbing}', [PembimbingController::class, 'update'])->name('pembimbing.update');
        Route::delete('/pembimbing/{pembimbing}', [PembimbingController::class, 'destroy'])->name('pembimbing.hapus');
    });

/*
|--------------------------------------------------------------------------
| PREVIEW TAMPILAN (hanya APP_ENV=local)
|--------------------------------------------------------------------------
| Tidak mengubah database maupun status pengajuan.
*/

if (app()->environment('local')) {
    Route::get('/preview/{status}', function (string $status) {
        $status === 'reset'
            ? session()->forget('preview_status')
            : session(['preview_status' => $status]);

        return redirect('/mahasiswa/dashboard');
    })->middleware('auth')->where('status', '[a-z_]+');

    Route::middleware(['auth', 'role:mahasiswa'])->prefix('preview/mahasiswa')->name('preview.mahasiswa.')->group(function () {
        $pengajuanContoh = function () {
            $pengajuan = new \App\Models\Pengajuan(['status' => 'diterima']);
            $divisi = new \App\Models\Divisi();
            $divisi->nama = 'Pranata Komputer';
            $pengajuan->setRelation('divisi', $divisi);
            $pengajuan->setRelation('pembimbingRef', null);

            return $pengajuan;
        };

        Route::get('/penilaian', fn () => view('mahasiswa.penilaian', [
            'pengajuan' => $pengajuanContoh(),
            'berkas' => null,
            'sertifikat' => null,
        ]))->name('penilaian');

        Route::get('/logbook', function () use ($pengajuanContoh) {
            $pengajuan = $pengajuanContoh();
            $awalBulan = now()->startOfMonth();

            return view('mahasiswa.logbook', [
                'pengajuan' => $pengajuan,
                'logbooks' => new \Illuminate\Pagination\LengthAwarePaginator([], 0, 10, 1, ['path' => request()->url()]),
                'kegiatanBerjalan' => collect(),
                'statistik' => ['total' => 0, 'disetujui' => 0, 'ditolak' => 0, 'hadir' => null],
                'kalender' => MahasiswaLogbookController::susunKalender($pengajuan, $awalBulan, collect(), [], false),
                'awalBulan' => $awalBulan,
                'presensiTersedia' => false,
                'wajibAbsen' => false,
                'modePreview' => true,
            ]);
        })->name('logbook');
    });
}
