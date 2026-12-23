<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegistrationController;
use App\Http\Controllers\AuthenticatedRouteController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\LaporanObatBermasalahController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - MedStock.id
|--------------------------------------------------------------------------
*/

// Halaman utama MedStock.id
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : app(GuestController::class)->index();
})->name('guest.home');

// Rute Autentikasi Tamu
Route::middleware('guest')->group(function () {

    // Login
    Route::get('/login', [LoginController::class, 'showLoginForm'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.attempt');

    // Pendaftaran Akun
    Route::get('/register', [RegistrationController::class, 'create'])
        ->name('register');

    Route::post('/register', [RegistrationController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('register.store');
});

// Rute Terotentikasi
Route::middleware('auth')->group(function () {
    AuthenticatedRouteController::register();

    /*
    |--------------------------------------------------------------------------
    | PBI-18: Pelaporan Obat Bermasalah dan Retur (KEL-32)
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:admin,dinkes,faskes,penyedia')->group(function () {
        Route::get('/laporan-obat-bermasalah', [LaporanObatBermasalahController::class, 'index'])
            ->name('laporan-bermasalah.index');

        Route::get('/laporan-obat-bermasalah/{id}', [LaporanObatBermasalahController::class, 'show'])
            ->whereNumber('id')
            ->name('laporan-bermasalah.show');
    });
});
