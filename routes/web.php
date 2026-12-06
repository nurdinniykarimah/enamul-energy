<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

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

    Route::get('/riwayat-aktivitas', AuditLogController::class)
        ->middleware('page:riwayat-aktivitas')->name('riwayat-aktivitas');
});
