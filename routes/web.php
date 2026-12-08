<?php

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\BuktiKerjaController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\GajiMasterController;
use App\Http\Controllers\JadwalSalinController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\KlienLokasiController;
use App\Http\Controllers\LokasiGeocodingController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\RegistrationApprovalController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/daftar', [RegisterController::class, 'create'])->name('daftar');
    Route::post('/daftar', [RegisterController::class, 'store'])->middleware('throttle:5,10')->name('daftar.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/ganti-password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/ganti-password', [PasswordController::class, 'update'])->name('password.update');

    // Pengguna dengan password awal harus menggantinya sebelum membuka halaman lain.
    Route::middleware('password.changed')->group(function () {
        // Semua halaman dan hak aksesnya didefinisikan di config/menu.php
        foreach (config('menu') as $slug => $page) {
            if ($page['custom'] ?? false) {
                continue; // route-nya ditulis sendiri di bawah
            }

            Route::get("/$slug", PageController::class)->name($slug)->middleware("page:$slug");
        }

        // Data Karyawan: /tambah harus didaftarkan sebelum /{employee}
        Route::controller(EmployeeController::class)->prefix('karyawan')->group(function () {
            Route::middleware('page:karyawan,kelola')->group(function () {
                Route::get('/tambah', 'create')->name('karyawan.create');
                Route::post('/', 'store')->name('karyawan.store');
                Route::get('/{employee}/ubah', 'edit')->name('karyawan.edit');
                Route::put('/{employee}', 'update')->name('karyawan.update');
                Route::patch('/{employee}/status', 'toggleStatus')->name('karyawan.status');
            });

            Route::middleware('page:karyawan')->group(function () {
                Route::get('/', 'index')->name('karyawan');
                Route::get('/{employee}', 'show')->whereNumber('employee')->name('karyawan.show');
            });
        });

        // Satu halaman untuk mengelola klien beserta lokasi penempatannya.
        Route::get('/klien-lokasi', [KlienLokasiController::class, 'index'])
            ->middleware('page:klien-lokasi')->name('klien-lokasi');

        // Pencarian alamat hanya dapat digunakan pengelola data lokasi.
        Route::get('/lokasi/geocode', LokasiGeocodingController::class)
            ->middleware('page:lokasi,kelola')->name('lokasi.geocode');

        // Absensi, formulir modul, dan aksi persetujuan
        Route::post('/absensi/check-in', [AbsensiController::class, 'checkIn'])->middleware('page:absensi-saya,ajukan')->name('absensi.checkin');
        Route::post('/absensi/check-out', [AbsensiController::class, 'checkOut'])->middleware('page:absensi-saya,ajukan')->name('absensi.checkout');
        Route::post('/absensi/verifikasi-massal', [AbsensiController::class, 'verifyAll'])->middleware('page:pemantauan-absensi')->name('absensi.verifikasi-massal');
        Route::post('/jadwal/salin', JadwalSalinController::class)->middleware('page:jadwal,kelola')->name('jadwal.salin');

        Route::controller(ModuleController::class)->group(function () {
            Route::get('/form/{slug}/tambah', 'create')->name('form.create');
            Route::post('/form/{slug}', 'store')->name('form.store');
            Route::get('/form/{slug}/{id}/ubah', 'edit')->whereNumber('id')->name('form.edit');
            Route::put('/form/{slug}/{id}', 'update')->whereNumber('id')->name('form.update');
            Route::post('/aksi/{slug}/{id}/{action}', 'act')->whereNumber('id')->name('aksi');
            Route::get('/lampiran/{table}/{id}', 'attachment')->whereNumber('id')->name('lampiran');
        });

        // Bukti pengerjaan per jam
        Route::get('/bukti-kerja', [BuktiKerjaController::class, 'index'])->middleware('page:bukti-kerja')->name('bukti-kerja');
        Route::post('/bukti-kerja', [BuktiKerjaController::class, 'store'])->middleware(['page:bukti-kerja,ajukan', 'throttle:30,1'])->name('bukti-kerja.simpan');
        Route::get('/bukti-kerja/foto/{id}', [BuktiKerjaController::class, 'foto'])->whereNumber('id')->middleware('page:bukti-kerja')->name('bukti-kerja.foto');

        // Notifikasi
        Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi');
        Route::get('/notifikasi/{id}/buka', [NotifikasiController::class, 'buka'])->whereNumber('id')->name('notifikasi.buka');
        Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');

        // Persetujuan pendaftaran akun
        Route::middleware('page:pengguna,kelola')->group(function () {
            Route::post('/pengguna/{user}/setujui', [RegistrationApprovalController::class, 'approve'])->name('pengguna.setujui');
            Route::post('/pengguna/{user}/tolak', [RegistrationApprovalController::class, 'reject'])->name('pengguna.tolak');
        });

        // Penggajian
        Route::get('/slip-saya', [PayrollController::class, 'saya'])->middleware('page:slip-saya')->name('slip-saya');
        Route::get('/penggajian/{id}/slip/{item}', [PayrollController::class, 'slip'])->whereNumber(['id', 'item'])->name('penggajian.slip');
        Route::middleware('page:penggajian')->prefix('penggajian')->group(function () {
            Route::get('/', [PayrollController::class, 'index'])->name('penggajian');
            Route::get('/{id}', [PayrollController::class, 'show'])->whereNumber('id')->name('penggajian.show');
            Route::get('/{id}/csv', [PayrollController::class, 'csv'])->whereNumber('id')->name('penggajian.csv');
            Route::post('/{id}/setujui', [PayrollController::class, 'setujui'])->whereNumber('id')->name('penggajian.setujui');
            Route::post('/{id}/tolak', [PayrollController::class, 'tolak'])->whereNumber('id')->name('penggajian.tolak');
            Route::post('/{id}/buka-ulang', [PayrollController::class, 'bukaUlang'])->whereNumber('id')->name('penggajian.buka-ulang');
            Route::middleware('page:penggajian,kelola')->group(function () {
                Route::post('/', [PayrollController::class, 'store'])->name('penggajian.store');
                Route::post('/{id}/hitung', [PayrollController::class, 'hitung'])->whereNumber('id')->name('penggajian.hitung');
                Route::post('/{id}/ajukan', [PayrollController::class, 'ajukan'])->whereNumber('id')->name('penggajian.ajukan');
                Route::post('/{id}/bayar', [PayrollController::class, 'bayar'])->whereNumber('id')->name('penggajian.bayar');
                Route::post('/{id}/item/{item}/potongan', [PayrollController::class, 'potongan'])->whereNumber(['id', 'item'])->name('penggajian.potongan');
            });
        });
        Route::get('/profil-gaji', [GajiMasterController::class, 'profil'])->middleware('page:profil-gaji')->name('profil-gaji');
        Route::post('/profil-gaji/{employee}', [GajiMasterController::class, 'simpanProfil'])->whereNumber('employee')->middleware('page:profil-gaji,kelola')->name('profil-gaji.simpan');
        Route::get('/aturan-gaji', [GajiMasterController::class, 'aturan'])->middleware('page:aturan-gaji')->name('aturan-gaji');
        Route::post('/aturan-gaji/tarif/{location}', [GajiMasterController::class, 'simpanTarif'])->whereNumber('location')->middleware('page:aturan-gaji,kelola')->name('aturan-gaji.tarif');

        // Laporan dan pengaturan
        Route::get('/laporan', [LaporanController::class, 'operasional'])->middleware('page:laporan')->name('laporan');
        Route::get('/laporan-gaji', [LaporanController::class, 'gaji'])->middleware('page:laporan-gaji')->name('laporan-gaji');
        Route::middleware('page:pengaturan,kelola')->group(function () {
            Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan');
            Route::post('/pengaturan', [PengaturanController::class, 'simpan'])->name('pengaturan.simpan');
            Route::post('/pengaturan/shift', [PengaturanController::class, 'simpanShift'])->name('pengaturan.shift.simpan');
            Route::post('/pengaturan/shift/{id}', [PengaturanController::class, 'simpanShift'])->whereNumber('id')->name('pengaturan.shift.ubah');
            Route::delete('/pengaturan/shift/{id}', [PengaturanController::class, 'hapusShift'])->whereNumber('id')->name('pengaturan.shift.hapus');
        });

        Route::get('/riwayat-aktivitas', AuditLogController::class)
            ->middleware('page:riwayat-aktivitas')->name('riwayat-aktivitas');

        Route::controller(UserController::class)->prefix('pengguna')->group(function () {
            Route::middleware('page:pengguna,kelola')->group(function () {
                Route::get('/tambah', 'create')->name('pengguna.create');
                Route::post('/', 'store')->name('pengguna.store');
                Route::get('/{user}/ubah', 'edit')->name('pengguna.edit');
                Route::put('/{user}', 'update')->name('pengguna.update');
                Route::patch('/{user}/status', 'toggleStatus')->name('pengguna.status');
                Route::put('/{user}/password', 'resetPassword')->name('pengguna.password');
            });

            Route::get('/', 'index')->middleware('page:pengguna')->name('pengguna');
        });
    });
});
