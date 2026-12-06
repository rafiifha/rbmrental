<?php

use App\Http\Controllers\AktivitasController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KalenderController;
use App\Http\Controllers\KondisiController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MobilController;
use App\Http\Controllers\PengembalianController;
use App\Http\Controllers\PetugasController;
use App\Http\Controllers\SewaController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('customer/cek-telpon', [CustomerController::class, 'cekTelpon'])->name('customer.cek-telpon');
    Route::resource('customer', CustomerController::class)->except('show', 'destroy');

    Route::get('mobil/cek-plat', [MobilController::class, 'cekPlat'])->name('mobil.cek-plat');
    Route::post('mobil/{mobil}/servis', [MobilController::class, 'servis'])->name('mobil.servis');
    Route::resource('mobil', MobilController::class)->except('show', 'destroy')->parameters(['mobil' => 'mobil']);

    Route::get('sewa/ketersediaan', [SewaController::class, 'ketersediaan'])->name('sewa.ketersediaan');
    Route::resource('sewa', SewaController::class)->except('show', 'destroy')->parameters(['sewa' => 'sewa']);
    Route::post('sewa/{sewa}/serahkan', [SewaController::class, 'serahkan'])->name('sewa.serahkan');
    Route::post('sewa/{sewa}/batal', [SewaController::class, 'batal'])->name('sewa.batal');
    Route::post('sewa/{sewa}/email', [SewaController::class, 'kirimEmail'])->name('sewa.email')->middleware('throttle:20,1');
    Route::get('kalender', KalenderController::class)->name('kalender');
    Route::get('sewa/{sewa}/kondisi', [KondisiController::class, 'show'])->name('kondisi.show');
    Route::post('sewa/{sewa}/kondisi', [KondisiController::class, 'store'])->name('kondisi.store');
    Route::delete('kondisi/{foto}', [KondisiController::class, 'destroy'])->name('kondisi.destroy');
    Route::get('sewa/{sewa}/kembali', [PengembalianController::class, 'create'])->name('pengembalian.create');
    Route::post('sewa/{sewa}/kembali', [PengembalianController::class, 'store'])->name('pengembalian.store');

    Route::get('laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('laporan/csv', [LaporanController::class, 'csv'])->name('laporan.csv');
    Route::get('laporan/{sewa}/nota', [LaporanController::class, 'pdf'])->name('laporan.pdf');

    Route::get('akun/password', [PetugasController::class, 'editPassword'])->name('password.edit');
    Route::put('akun/password', [PetugasController::class, 'updatePassword'])->name('password.update');

    // Khusus admin: kelola petugas, pengaturan email, dan hapus data master.
    Route::middleware('admin')->group(function () {
        Route::get('aktivitas', AktivitasController::class)->name('aktivitas');
        Route::get('petugas', [PetugasController::class, 'index'])->name('petugas.index');
        Route::post('petugas', [PetugasController::class, 'store'])->name('petugas.store');
        Route::put('petugas/{petugas}/peran', [PetugasController::class, 'updatePeran'])->name('petugas.peran');
        Route::delete('petugas/{petugas}', [PetugasController::class, 'destroy'])->name('petugas.destroy');
        Route::post('petugas/tes-email', [PetugasController::class, 'tesEmail'])->name('petugas.tes-email')->middleware('throttle:5,1');
        Route::delete('customer/{customer}', [CustomerController::class, 'destroy'])->name('customer.destroy');
        Route::post('customer/{customer}/blacklist', [CustomerController::class, 'blacklist'])->name('customer.blacklist');
        Route::delete('customer/{customer}/blacklist', [CustomerController::class, 'hapusBlacklist'])->name('customer.blacklist.hapus');
        Route::delete('mobil/{mobil}', [MobilController::class, 'destroy'])->name('mobil.destroy');
        Route::delete('sewa/{sewa}', [SewaController::class, 'destroy'])->name('sewa.destroy');
    });
});
