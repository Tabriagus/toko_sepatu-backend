<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\DetailTransaksiController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application.
| These routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// ==================== ROUTE PRODUK ====================
Route::prefix('produk')->group(function () {
    // CRUD dasar
    Route::get('/', [ProdukController::class, 'index']);           // GET semua produk
    Route::post('/', [ProdukController::class, 'store']);          // POST tambah produk
    Route::get('/{id}', [ProdukController::class, 'show']);        // GET detail produk
    Route::put('/{id}', [ProdukController::class, 'update']);      // PUT update produk
    Route::delete('/{id}', [ProdukController::class, 'destroy']);  // DELETE hapus produk
    
    // Route tambahan
    Route::get('/search/cari', [ProdukController::class, 'search']);           // GET cari produk (query ?q=)
    Route::get('/filter/warna/{warna}', [ProdukController::class, 'filterByWarna']); // GET filter by warna
});

// ==================== ROUTE TRANSAKSI ====================
Route::prefix('transaksi')->group(function () {
    Route::post('/', [TransaksiController::class, 'store']);       // POST buat transaksi baru
    Route::get('/{id}', [TransaksiController::class, 'show']);     // GET detail transaksi
    
    // Route tambahan (jika ingin menambahkan di controller nanti)
    // Route::get('/', [TransaksiController::class, 'index']);     // GET semua transaksi
    // Route::put('/{id}', [TransaksiController::class, 'update']); // PUT update status
    // Route::delete('/{id}', [TransaksiController::class, 'destroy']); // DELETE hapus transaksi
    // Route::get('/user/{user_id}', [TransaksiController::class, 'getByUserId']); // GET by user
});

// ==================== ROUTE DETAIL TRANSAKSI ====================
Route::prefix('detail-transaksi')->group(function () {
    // CRUD dasar
    Route::get('/', [DetailTransaksiController::class, 'index']);              // GET semua detail
    Route::get('/{id}', [DetailTransaksiController::class, 'show']);           // GET detail by ID
    Route::post('/', [DetailTransaksiController::class, 'store']);             // POST tambah detail manual
    Route::put('/{id}', [DetailTransaksiController::class, 'update']);         // PUT update detail
    Route::delete('/{id}', [DetailTransaksiController::class, 'destroy']);     // DELETE hapus detail
    
    // Route khusus
    Route::get('/transaksi/{transaksi_id}', [DetailTransaksiController::class, 'getByTransaksiId']); // GET by transaksi ID
    Route::get('/produk/{produk_id}', [DetailTransaksiController::class, 'getByProdukId']);          // GET by produk ID
});

// ==================== ROUTE LAPORAN & STATISTIK ====================
Route::prefix('laporan')->group(function () {
    Route::get('/penjualan-per-produk', [DetailTransaksiController::class, 'laporanPenjualanPerProduk']);
});

Route::get('/statistik/detail-transaksi', [DetailTransaksiController::class, 'statistik']);

// ==================== CATATAN UNTUK PENGEMBANGAN ====================
// Jika nanti ingin menambahkan autentikasi, gunakan middleware 'auth:sanctum'
// Contoh:
// Route::middleware('auth:sanctum')->group(function () {
//     Route::apiResource('produk', ProdukController::class);
//     // ... route lain yang butuh login
// });