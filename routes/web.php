<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Mengarahkan halaman utama ke Dashboard.
Route::redirect('/', '/dashboard');

// Menampilkan Dashboard sementara tanpa Controller.
Route::view('/dashboard', 'dashboard.index')
    ->name('dashboard');
