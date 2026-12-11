
<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KartuStokController;
use App\Http\Controllers\MarginController;
use App\Http\Controllers\PenerimaanController;
use App\Http\Controllers\PengadaanController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\ReturController;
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
    Route::get('/dashboard', [DashboardController::class, 'index'])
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

    // TRANSAKSI PENGADAAN
    // READ: Owner, Admin Pengadaan, Gudang, Admin Stok.
    Route::middleware('store.role:1,2,3,4')->group(function () {

        // Daftar pengadaan.
        Route::get('/pengadaan', [PengadaanController::class, 'index'])
            ->name('pengadaan.index');

        // Detail pengadaan.
        Route::get('/pengadaan/{id}', [PengadaanController::class, 'show'])
            ->whereNumber('id')
            ->name('pengadaan.show');
    });

    // CUD: Owner dan Admin Pengadaan.
    Route::middleware('store.role:1,2')->group(function () {

        // Form tambah dan konfirmasi pengadaan.
        Route::get('/pengadaan/create', [PengadaanController::class, 'create'])
            ->name('pengadaan.create');

        Route::post('/pengadaan', [PengadaanController::class, 'store'])
            ->name('pengadaan.store');

        // Tambah barang ke Session.
        Route::post('/pengadaan/keranjang/tambah', [PengadaanController::class, 'addToCart'])
            ->name('pengadaan.cart.add');

        // Ubah jumlah barang dalam Session.
        Route::patch('/pengadaan/keranjang/{idbarang}', [PengadaanController::class, 'updateCart'])
            ->whereNumber('idbarang')
            ->name('pengadaan.cart.update');

        // Hapus satu barang dari Session.
        Route::delete('/pengadaan/keranjang/{idbarang}', [PengadaanController::class, 'removeFromCart'])
            ->whereNumber('idbarang')
            ->name('pengadaan.cart.remove');

        // Kosongkan seluruh Session keranjang.
        Route::delete('/pengadaan/keranjang', [PengadaanController::class, 'clearCart'])
            ->name('pengadaan.cart.clear');

        // Tambah barang pada pengadaan yang sudah tersimpan.
        Route::post('/pengadaan/{id}/detail', [PengadaanController::class, 'storeDetail'])
            ->whereNumber('id')
            ->name('pengadaan.detail.store');

        // Ubah jumlah detail pengadaan.
        Route::patch('/pengadaan/{id}/detail/{detail}', [PengadaanController::class, 'updateDetail'])
            ->whereNumber(['id', 'detail'])
            ->name('pengadaan.detail.update');

        // Hapus detail pengadaan.
        Route::delete('/pengadaan/{id}/detail/{detail}', [PengadaanController::class, 'destroyDetail'])
            ->whereNumber(['id', 'detail'])
            ->name('pengadaan.detail.destroy');

        // Hapus seluruh pengadaan.
        Route::delete('/pengadaan/{id}', [PengadaanController::class, 'destroy'])
            ->whereNumber('id')
            ->name('pengadaan.destroy');
    });

    // TRANSAKSI PENERIMAAN
    // READ: Owner, Admin Pengadaan, Staff Gudang, Admin Stok.
    Route::middleware('store.role:1,2,3,4')->group(function () {

        // Daftar penerimaan.
        Route::get('/penerimaan', [PenerimaanController::class, 'index'])
            ->name('penerimaan.index');

        // Detail penerimaan.
        Route::get('/penerimaan/{id}', [PenerimaanController::class, 'show'])
            ->whereNumber('id')
            ->name('penerimaan.show');
    });

    // CUD: Owner dan Staff Gudang.
    Route::middleware('store.role:1,3')->group(function () {

        // Form penerimaan dan konfirmasi transaksi.
        Route::get('/penerimaan/create', [PenerimaanController::class, 'create'])
            ->name('penerimaan.create');

        Route::post('/penerimaan', [PenerimaanController::class, 'store'])
            ->name('penerimaan.store');

        // Tambah barang sementara ke Session.
        Route::post('/penerimaan/keranjang/tambah', [PenerimaanController::class, 'addToCart'])
            ->name('penerimaan.cart.add');

        // Ubah jumlah dan harga barang di Session.
        Route::patch('/penerimaan/keranjang/{idbarang}', [PenerimaanController::class, 'updateCart'])
            ->whereNumber('idbarang')
            ->name('penerimaan.cart.update');

        // Hapus satu barang dari Session.
        Route::delete('/penerimaan/keranjang/{idbarang}', [PenerimaanController::class, 'removeFromCart'])
            ->whereNumber('idbarang')
            ->name('penerimaan.cart.remove');

        // Kosongkan semua barang sementara.
        Route::delete('/penerimaan/keranjang', [PenerimaanController::class, 'clearCart'])
            ->name('penerimaan.cart.clear');

        // Edit detail penerimaan melalui SP.
        Route::patch('/penerimaan/{id}/detail/{detail}', [PenerimaanController::class, 'updateDetail'])
            ->whereNumber(['id', 'detail'])
            ->name('penerimaan.detail.update');

        // Hapus detail penerimaan melalui SP.
        Route::delete('/penerimaan/{id}/detail/{detail}', [PenerimaanController::class, 'destroyDetail'])
            ->whereNumber(['id', 'detail'])
            ->name('penerimaan.detail.destroy');

        // Hapus seluruh penerimaan melalui SP.
        Route::delete('/penerimaan/{id}', [PenerimaanController::class, 'destroy'])
            ->whereNumber('id')
            ->name('penerimaan.destroy');
    });

    // TRANSAKSI PENJUALAN
    // READ: Owner, Admin Stok, dan Kasir.
    Route::middleware('store.role:1,4,5')->group(function () {

        // Daftar penjualan.
        Route::get('/penjualan', [PenjualanController::class, 'index'])
            ->name('penjualan.index');

        // Cetak nota penjualan.
        Route::get('/penjualan/{id}/nota', [PenjualanController::class, 'nota'])
            ->whereNumber('id')
            ->name('penjualan.nota');

        // Detail penjualan (read-only).
        Route::get('/penjualan/{id}', [PenjualanController::class, 'show'])
            ->whereNumber('id')
            ->name('penjualan.show');
    });

    // CREATE: Owner dan Kasir.
    Route::middleware('store.role:1,5')->group(function () {

        // Halaman kasir.
        Route::get('/penjualan/create', [PenjualanController::class, 'create'])
            ->name('penjualan.create');

        // Konfirmasi dan simpan penjualan.
        Route::post('/penjualan', [PenjualanController::class, 'store'])
            ->name('penjualan.store');

        // Klik kartu produk untuk tambah satu unit.
        Route::post('/penjualan/keranjang/tambah', [PenjualanController::class, 'addToCart'])
            ->name('penjualan.cart.add');

        // Ubah jumlah sebelum konfirmasi.
        Route::patch('/penjualan/keranjang/{idbarang}', [PenjualanController::class, 'updateCart'])
            ->whereNumber('idbarang')
            ->name('penjualan.cart.update');

        // Hapus barang dari keranjang.
        Route::delete('/penjualan/keranjang/{idbarang}', [PenjualanController::class, 'removeFromCart'])
            ->whereNumber('idbarang')
            ->name('penjualan.cart.remove');

        // Batalkan seluruh keranjang.
        Route::delete('/penjualan/keranjang', [PenjualanController::class, 'clearCart'])
            ->name('penjualan.cart.clear');
    });

    // TRANSAKSI RETUR
    // READ: Owner, Admin Pengadaan, Staff Gudang, Admin Stok.
    Route::middleware('store.role:1,2,3,4')->group(function () {

        // Daftar Retur.
        Route::get('/retur', [ReturController::class, 'index'])
            ->name('retur.index');

        // Detail Retur.
        Route::get('/retur/{id}', [ReturController::class, 'show'])
            ->whereNumber('id')
            ->name('retur.show');
    });

    // CUD: Owner dan Staff Gudang.
    Route::middleware('store.role:1,3')->group(function () {

        // Form Tambah Retur.
        Route::get('/retur/create', [ReturController::class, 'create'])
            ->name('retur.create');

        // Konfirmasi Retur.
        Route::post('/retur', [ReturController::class, 'store'])
            ->name('retur.store');

        // Tambah barang ke keranjang sementara.
        Route::post('/retur/keranjang/tambah', [ReturController::class, 'addToCart'])
            ->name('retur.cart.add');

        // Ubah jumlah dan alasan di keranjang.
        Route::patch('/retur/keranjang/{iddetail}', [ReturController::class, 'updateCart'])
            ->whereNumber('iddetail')
            ->name('retur.cart.update');

        // Hapus satu barang dari keranjang.
        Route::delete('/retur/keranjang/{iddetail}', [ReturController::class, 'removeFromCart'])
            ->whereNumber('iddetail')
            ->name('retur.cart.remove');

        // Kosongkan keranjang sementara.
        Route::delete('/retur/keranjang', [ReturController::class, 'clearCart'])
            ->name('retur.cart.clear');

        // Ubah detail Retur tersimpan.
        Route::patch('/retur/{id}/detail/{detail}', [ReturController::class, 'updateDetail'])
            ->whereNumber(['id', 'detail'])
            ->name('retur.detail.update');

        // Hapus detail Retur tersimpan.
        Route::delete('/retur/{id}/detail/{detail}', [ReturController::class, 'destroyDetail'])
            ->whereNumber(['id', 'detail'])
            ->name('retur.detail.destroy');

        // Hapus seluruh transaksi Retur.
        Route::delete('/retur/{id}', [ReturController::class, 'destroy'])
            ->whereNumber('id')
            ->name('retur.destroy');
    });

    // Kartu Stok 
    Route::get('/kartu-stok', [KartuStokController::class, 'index'])
        ->middleware('store.role:1,2,3,4,5')
        ->name('kartu-stok.index');
});
