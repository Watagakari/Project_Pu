<?php

use App\Http\Controllers\Admin\AkunController;
use App\Http\Controllers\Admin\AplikasiController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\BerkasController;
use App\Http\Controllers\DaftarController;
use App\Http\Controllers\MasukController;
use App\Http\Controllers\Pic;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\SandiController;
use App\Http\Controllers\User;
use Illuminate\Support\Facades\Route;

Route::get('/', BerandaController::class)->name('beranda');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [MasukController::class, 'tampil'])->name('masuk');
    Route::post('/masuk', [MasukController::class, 'masuk'])->middleware('throttle:30,1');
    Route::get('/daftar', [DaftarController::class, 'tampil'])->name('daftar');
    Route::post('/daftar', [DaftarController::class, 'simpan'])->middleware('throttle:akun');
    Route::get('/lupa-sandi', [SandiController::class, 'lupa'])->name('password.request');
    Route::post('/lupa-sandi', [SandiController::class, 'kirim'])->middleware('throttle:akun')->name('password.email');
    Route::get('/atur-sandi/{token}', [SandiController::class, 'atur'])->name('password.reset');
    Route::post('/atur-sandi', [SandiController::class, 'simpan'])->middleware('throttle:akun')->name('password.update');
});

Route::middleware(['auth', 'peran'])->group(function () {
    Route::post('/keluar', [MasukController::class, 'keluar'])->name('keluar');
    Route::post('/profil/diri', [ProfilController::class, 'simpanDiri'])->name('profil.diri');
    Route::post('/profil/sandi', [ProfilController::class, 'gantiSandi'])->middleware('throttle:akun')->name('profil.sandi');
    Route::get('/berkas/foto/{user}', [BerkasController::class, 'foto'])->name('foto');
});

Route::middleware(['auth', 'peran:user'])->group(function () {
    Route::get('/daftar/berhasil', [DaftarController::class, 'berhasil'])->name('daftar.berhasil');
    Route::get('/profil', [ProfilController::class, 'tampil'])->name('user.profil');

    Route::get('/laporan', [User\LaporanController::class, 'index'])->name('user.laporan');
    Route::get('/laporan/buat', [User\ChatController::class, 'tampil'])->name('user.buat');
    Route::post('/laporan/buat/mulai', [User\ChatController::class, 'mulai'])->middleware('throttle:chat')->name('user.chat.mulai');
    Route::post('/laporan/buat/pesan', [User\ChatController::class, 'pesan'])->middleware('throttle:chat')->name('user.chat.pesan');
    Route::post('/laporan/buat/kirim', [User\ChatController::class, 'kirim'])->middleware('throttle:chat')->name('user.chat.kirim');
    Route::get('/laporan/{keluhan}', [User\LaporanController::class, 'show'])->name('user.detail');
});

Route::middleware(['auth', 'peran:pic'])->prefix('pic')->name('pic.')->group(function () {
    Route::get('/laporan', [Pic\LaporanController::class, 'index'])->name('laporan');
    Route::get('/laporan/{keluhan}', [Pic\LaporanController::class, 'show'])->name('detail');
    Route::post('/laporan/{keluhan}/diskusi', [Pic\DiskusiPicController::class, 'store'])->name('diskusi.store');
    Route::post('/laporan/{keluhan}/tanggapan', [Pic\TanggapanController::class, 'store'])->name('tanggapan.store');
    Route::put('/tanggapan/{tanggapan}', [Pic\TanggapanController::class, 'update'])->name('tanggapan.update');
    Route::delete('/tanggapan/{tanggapan}', [Pic\TanggapanController::class, 'destroy'])->name('tanggapan.destroy');
    Route::get('/profil', [ProfilController::class, 'tampil'])->name('profil');
});

Route::middleware(['auth', 'peran:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/laporan/bulanan', [DashboardController::class, 'bulanan'])->name('bulanan');
    Route::get('/laporan/per-aplikasi', [DashboardController::class, 'perAplikasi'])->name('per-aplikasi');
    Route::get('/laporan/tahunan', [DashboardController::class, 'tahunan'])->name('tahunan');

    Route::get('/akun', [AkunController::class, 'index'])->name('akun');
    Route::post('/akun', [AkunController::class, 'store'])->name('akun.store');
    Route::put('/akun/{user}', [AkunController::class, 'update'])->name('akun.update');
    Route::post('/akun/{user}/sandi', [AkunController::class, 'sandi'])->name('akun.sandi');
    Route::post('/akun/{user}/status', [AkunController::class, 'status'])->name('akun.status');

    Route::get('/aplikasi', [AplikasiController::class, 'index'])->name('aplikasi');
    Route::post('/aplikasi', [AplikasiController::class, 'store'])->name('aplikasi.store');
    Route::put('/aplikasi/{aplikasi}', [AplikasiController::class, 'update'])->name('aplikasi.update');
    Route::get('/profil', [ProfilController::class, 'tampil'])->name('profil');
});
