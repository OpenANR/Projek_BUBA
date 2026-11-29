<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\KelasController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\MateriController;
use App\Http\Controllers\Api\QuisController;
use App\Http\Middleware\EnsureStudentClassAccess;

/*
|--------------------------------------------------------------------------
| Public Routes (Tanpa Auth)
|--------------------------------------------------------------------------
*/
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:api-login')
    ->name('api.login');

// Lupa password harus tetap bisa diakses tanpa token (untuk pengguna yang
// benar-benar tidak bisa login). Jika request membawa token Sanctum yang sah,
// controller akan mengabaikan email dari body dan memakai email pemilik token.
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])
    ->middleware('throttle:6,1')
    ->name('api.password.email');

/*
|--------------------------------------------------------------------------
| Protected Routes (Khusus yang memiliki Sanctum Token)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    // Auth & Profil dasar
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');

    // Cek status verifikasi & kirim ulang email verifikasi
    Route::get('/email/status', [AuthController::class, 'checkEmailStatus'])->name('api.email.status');
    Route::post('/email/resend', [AuthController::class, 'resendVerificationEmail'])->name('api.email.resend');

    // Fitur Siswa (Wajib terverifikasi & punya akses kelas)
    Route::middleware(['verified', EnsureStudentClassAccess::class])->prefix('siswa')->name('api.siswa.')->group(function () {

        // 1. Kelas & Kategori
        Route::get('/kelas', [KelasController::class, 'pilihKelas']);
        Route::get('/kategori/{kelas_id}', [CategoryController::class, 'pilihKategori']);

        // 2. Materi
        Route::get('/materi', [MateriController::class, 'listMateri']); // parameter via query ?kelas_id=1&kategori_id=2
        Route::get('/materi/{kode_materi}', [MateriController::class, 'showMateri']);

        // 3. Kuis
        Route::get('/kuis', [QuisController::class, 'listKuis']); // ambil soal kuis tanpa kunci jawaban
        Route::post('/kuis/submit', [QuisController::class, 'submitKuis']); // kirim jawaban & hitung nilai

        // 4. Hasil Pengerjaan / Reward
        Route::get('/hasil-kuis', [QuisController::class, 'riwayatHasil']); // lihat bintang & skor
    });
});
