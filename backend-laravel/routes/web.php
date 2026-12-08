<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\SerModelController;
use Illuminate\Support\Facades\Route;

// Route::get('/', function () {
//     return view('welcome');
// });

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('login');
});

// Autentikasi Admin
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Panel Admin (Dilindungi Middleware Auth + Admin)
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // CRUD Model AI (Multi-file .keras / .h5)
    Route::resource('models', SerModelController::class)->parameters([
        'models' => 'serModel',
    ])->except(['show']);
    Route::patch('/models/{serModel}/toggle-active', [SerModelController::class, 'toggleActive'])
        ->name('models.toggle-active');
    Route::delete('/models/{serModel}/files/{file}', [SerModelController::class, 'destroyFile'])
        ->name('models.files.destroy');

    // Riwayat Pengenalan Emosi Tunggal
    Route::get('/histories/single', [DashboardController::class, 'singleHistories'])
        ->name('histories.single');
    Route::delete('/histories/single/{singlePrediction}', [DashboardController::class, 'destroySingleHistory'])
        ->name('histories.single.destroy');

    // Riwayat Analisis Banyak Audio (Batch)
    Route::get('/histories/batch', [DashboardController::class, 'batchHistories'])
        ->name('histories.batch');
    Route::get('/histories/batch/{batchEvaluation}', [DashboardController::class, 'showBatchDetail'])
        ->name('histories.batch.show');
    Route::delete('/histories/batch/{batchEvaluation}', [DashboardController::class, 'destroyBatchHistory'])
        ->name('histories.batch.destroy');
});
