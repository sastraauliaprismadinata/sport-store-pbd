
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

// Mengarahkan halaman utama ke Dashboard.
Route::redirect('/', '/dashboard');

// Menampilkan halaman Login.
Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

// Memproses Login.
Route::post('/login', [AuthController::class, 'login'])
    ->name('login.submit');

// Seluruh halaman dalam grup ini wajib Login.
Route::middleware('store.login')->group(function () {

    // Dashboard bisa diakses oleh semua role.
    Route::view('/dashboard', 'dashboard.index')
        ->middleware('store.role:1,2,3,4,5')
        ->name('dashboard');

    // Logout menggunakan method POST.
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');
});
