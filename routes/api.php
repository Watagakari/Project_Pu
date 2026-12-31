<?php

use App\Http\Controllers\Admin\AkunController as AdminAkunController;
use App\Http\Controllers\Admin\AplikasiController as AdminAplikasiController;
use App\Http\Controllers\Api\AdminMasterController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\DiskusiPicController;
use App\Http\Controllers\Api\KeluhanController;
use App\Http\Controllers\Api\N8nController;
use App\Http\Controllers\BerkasController;
use App\Http\Controllers\Pic\TanggapanController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:akun')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware(['auth:sanctum', 'peran'])->group(function (): void {
    Route::get('/me', [AuthController::class, 'me']);
    Route::patch('/me', [AuthController::class, 'updateMe']);
    Route::post('/me/password', [AuthController::class, 'updatePassword'])->middleware('throttle:akun');
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/foto/{user}', [BerkasController::class, 'foto'])->name('api.foto');
});
Route::post('/conversations', [ConversationController::class, 'store'])->middleware('throttle:chat');
Route::get('/aplikasi', [ConversationController::class, 'applications']);
Route::get('/conversations', [ConversationController::class, 'index']);
Route::get('/conversations/{conversation}', [ConversationController::class, 'show']);
Route::post('/conversations/{conversation}/messages', [ConversationController::class, 'message'])->middleware('throttle:chat');
Route::post('/conversations/{conversation}/confirm', [ConversationController::class, 'confirm']);

Route::get('/keluhan', [KeluhanController::class, 'index']);
Route::get('/keluhan/{keluhan}', [KeluhanController::class, 'show']);

Route::middleware(['auth:sanctum', 'peran'])->group(function (): void {
    Route::get('/keluhan/{keluhan}/diskusi', [DiskusiPicController::class, 'index'])->middleware('peran:pic');
    Route::post('/keluhan/{keluhan}/diskusi', [DiskusiPicController::class, 'store'])->middleware('peran:pic');
    Route::post('/keluhan/{keluhan}/tanggapan', [TanggapanController::class, 'store'])->middleware('peran:pic');
    Route::put('/tanggapan/{tanggapan}', [TanggapanController::class, 'update'])->middleware('peran:pic');
    Route::delete('/tanggapan/{tanggapan}', [TanggapanController::class, 'destroy'])->middleware('peran:pic');
});

Route::prefix('admin')->middleware(['auth:sanctum', 'peran:admin'])->group(function (): void {
    Route::get('/users', [AdminMasterController::class, 'users']);
    Route::get('/dashboard', [AdminMasterController::class, 'dashboard']);
    Route::put('/keluhan/{keluhan}/status', [AdminMasterController::class, 'updateStatus']);
    Route::post('/users', [AdminAkunController::class, 'store']);
    Route::put('/users/{user}', [AdminAkunController::class, 'update']);
    Route::post('/users/{user}/status', [AdminAkunController::class, 'status']);
    Route::post('/users/{user}/password-link', [AdminAkunController::class, 'sandi']);
    Route::get('/aplikasi', [AdminMasterController::class, 'aplikasi']);
    Route::post('/aplikasi', [AdminAplikasiController::class, 'store']);
    Route::put('/aplikasi/{aplikasi}', [AdminAplikasiController::class, 'update']);
});

Route::prefix('n8n')->middleware(['n8n', 'throttle:api'])->group(function (): void {
    Route::get('/keluhan/open', [N8nController::class, 'open']);
    Route::post('/wa-logs', [N8nController::class, 'log']);
    Route::patch('/wa-logs/{waLog}', [N8nController::class, 'updateLog']);
    Route::post('/keluhan/{keluhan}/tanggapan', [N8nController::class, 'tanggapi']);
});
