<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegistrationController;
use App\Http\Controllers\AuthenticatedRouteController;
use App\Http\Controllers\GuestController;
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
Route::middleware('auth')->group(fn () => AuthenticatedRouteController::register());
