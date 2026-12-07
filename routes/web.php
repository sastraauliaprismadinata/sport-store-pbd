
<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\MarginController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SatuanController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorController;
use Illuminate\Support\Facades\Route;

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

    // DATA MASTER SATUAN
    // READ: semua role.
    Route::get('/satuan', [SatuanController::class, 'index'])
        ->middleware('store.role:1,2,3,4,5')
        ->name('satuan.index');

    // CUD: Owner dan Admin Stok.
    Route::middleware('store.role:1,4')->group(function () {
        Route::get('/satuan/create', [SatuanController::class, 'create'])
            ->name('satuan.create');

        Route::post('/satuan', [SatuanController::class, 'store'])
            ->name('satuan.store');

        Route::get('/satuan/{id}/edit', [SatuanController::class, 'edit'])
            ->whereNumber('id')
            ->name('satuan.edit');

        Route::put('/satuan/{id}', [SatuanController::class, 'update'])
            ->whereNumber('id')
            ->name('satuan.update');

        Route::delete('/satuan/{id}', [SatuanController::class, 'destroy'])
            ->whereNumber('id')
            ->name('satuan.destroy');
    });

    // DATA MASTER VENDOR
    // READ: Owner, Pengadaan, Gudang, dan Admin Stok.
    Route::get('/vendor', [VendorController::class, 'index'])
        ->middleware('store.role:1,2,3,4')
        ->name('vendor.index');

    // CUD: Owner dan Admin Pengadaan.
    Route::middleware('store.role:1,2')->group(function () {

        Route::get('/vendor/create', [VendorController::class, 'create'])
            ->name('vendor.create');

        Route::post('/vendor', [VendorController::class, 'store'])
            ->name('vendor.store');

        Route::get('/vendor/{id}/edit', [VendorController::class, 'edit'])
            ->whereNumber('id')
            ->name('vendor.edit');

        Route::put('/vendor/{id}', [VendorController::class, 'update'])
            ->whereNumber('id')
            ->name('vendor.update');

        Route::delete('/vendor/{id}', [VendorController::class, 'destroy'])
            ->whereNumber('id')
            ->name('vendor.destroy');
    });

    // DATA MASTER ROLE
    // READ dan CUD: hanya Owner.
    Route::middleware('store.role:1')->group(function () {
        Route::get('/role', [RoleController::class, 'index'])
            ->name('role.index');

        Route::get('/role/create', [RoleController::class, 'create'])
            ->name('role.create');

        Route::post('/role', [RoleController::class, 'store'])
            ->name('role.store');

        Route::get('/role/{id}/edit', [RoleController::class, 'edit'])
            ->whereNumber('id')
            ->name('role.edit');

        Route::put('/role/{id}', [RoleController::class, 'update'])
            ->whereNumber('id')
            ->name('role.update');

        Route::delete('/role/{id}', [RoleController::class, 'destroy'])
            ->whereNumber('id')
            ->name('role.destroy');
    });

    // DATA MASTER USER
    // READ dan CUD: hanya Owner.
    Route::middleware('store.role:1')->group(function () {
        Route::get('/user', [UserController::class, 'index'])
            ->name('user.index');

        Route::get('/user/create', [UserController::class, 'create'])
            ->name('user.create');

        Route::post('/user', [UserController::class, 'store'])
            ->name('user.store');

        Route::get('/user/{id}/edit', [UserController::class, 'edit'])
            ->whereNumber('id')
            ->name('user.edit');

        Route::put('/user/{id}', [UserController::class, 'update'])
            ->whereNumber('id')
            ->name('user.update');

        Route::delete('/user/{id}', [UserController::class, 'destroy'])
            ->whereNumber('id')
            ->name('user.destroy');
    });

    // DATA MASTER BARANG
    // READ: semua role boleh melihat Barang.
    Route::get('/barang', [BarangController::class, 'index'])
        ->middleware('store.role:1,2,3,4,5')
        ->name('barang.index');

    // CUD: hanya Owner dan Admin Stok.
    Route::middleware('store.role:1,4')->group(function () {

        // Form tambah.
        Route::get('/barang/create', [BarangController::class, 'create'])
            ->name('barang.create');

        // Simpan barang.
        Route::post('/barang', [BarangController::class, 'store'])
            ->name('barang.store');

        // Form edit.
        Route::get('/barang/{id}/edit', [BarangController::class, 'edit'])
            ->whereNumber('id')
            ->name('barang.edit');

        // Update barang.
        Route::put('/barang/{id}', [BarangController::class, 'update'])
            ->whereNumber('id')
            ->name('barang.update');

        // Hapus barang.
        Route::delete('/barang/{id}', [BarangController::class, 'destroy'])
            ->whereNumber('id')
            ->name('barang.destroy');
    });
    // DATA MASTER MARGIN PENJUALAN
    // Owner, Admin Pengadaan, dan Kasir boleh melihat Margin.
    Route::get('/margin', [MarginController::class, 'index'])
        ->middleware('store.role:1,2,5')
        ->name('margin.index');

    // Hanya Owner boleh mengelola dan mengaktifkan Margin.
    Route::middleware('store.role:1')->group(function () {

        // Form Tambah Margin.
        Route::get('/margin/create', [MarginController::class, 'create'])
            ->name('margin.create');

        // Menyimpan Margin baru.
        Route::post('/margin', [MarginController::class, 'store'])
            ->name('margin.store');

        // Form Edit Margin.
        Route::get('/margin/{id}/edit', [MarginController::class, 'edit'])
            ->whereNumber('id')
            ->name('margin.edit');

        // Menyimpan perubahan Margin.
        Route::put('/margin/{id}', [MarginController::class, 'update'])
            ->whereNumber('id')
            ->name('margin.update');

        // Menghapus Margin.
        Route::delete('/margin/{id}', [MarginController::class, 'destroy'])
            ->whereNumber('id')
            ->name('margin.destroy');

        // Mengaktifkan Margin melalui Stored Procedure.
        Route::post('/margin/{id}/activate', [MarginController::class, 'activate'])
            ->whereNumber('id')
            ->name('margin.activate');
    });
});
