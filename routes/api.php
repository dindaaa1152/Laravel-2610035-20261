<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ProdukController;
use App\Http\Controllers\Api\PelangganController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\BarangMasukController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Endpoint Terproteksi
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::put('/profile', [ProfileController::class, 'updateProfile']);
    Route::put('/profile/password', [ProfileController::class, 'updatePassword']);
    Route::post('/profile/photo', [ProfileController::class, 'updatePhoto']);

    Route::get('/produk/referensi', [ProdukController::class, 'referensi']);
    Route::post('/kategori', [ProdukController::class, 'storeKategori']);
    Route::post('/satuan', [ProdukController::class, 'storeSatuan']);

    Route::get('/produk', [ProdukController::class, 'index']);
    Route::post('/produk', [ProdukController::class, 'store']);
    Route::get('/produk/{produk}', [ProdukController::class, 'show']);
    Route::put('/produk/{produk}', [ProdukController::class, 'update']);
    Route::delete('/produk/{produk}', [ProdukController::class, 'destroy']);

    Route::apiResource('pelanggan', PelangganController::class);
    Route::apiResource('supplier', SupplierController::class);

    Route::get('/barang-masuk/referensi', [BarangMasukController::class, 'referensi']);
    Route::get('/barang-masuk', [BarangMasukController::class, 'index']);
    Route::post('/barang-masuk', [BarangMasukController::class, 'store']);
    Route::get('/barang-masuk/{barangMasuk}', [BarangMasukController::class, 'show']);
    Route::delete('/barang-masuk/{barangMasuk}', [BarangMasukController::class, 'destroy']);

    Route::post('/logout', [AuthController::class, 'logout']);
});