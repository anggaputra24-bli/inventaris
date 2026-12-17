<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockTransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Kelola data master: khusus admin.
    // (Didaftarkan sebelum route items.show supaya /items/create tidak tertangkap sebagai {item}.)
    Route::middleware('admin')->group(function () {
        Route::resource('categories', CategoryController::class)->except('show');
        Route::resource('items', ItemController::class)->except(['index', 'show']);
        Route::resource('users', UserController::class)->except('show');
    });

    // Lihat barang: admin & staf.
    Route::resource('items', ItemController::class)->only(['index', 'show']);

    // Transaksi barang masuk/keluar: admin & staf. Tidak ada edit/hapus supaya riwayat tetap utuh;
    // koreksi dilakukan dengan transaksi kebalikannya.
    Route::resource('transactions', StockTransactionController::class)->only(['index', 'create', 'store']);

    // Export laporan. Admin & staf sama-sama boleh: ini hanya membaca data,
    // dan staf gudang memang yang paling sering butuh cetak daftar stok opname.
    Route::get('/laporan/barang', [ReportController::class, 'items'])->name('reports.items');
    Route::get('/laporan/transaksi', [ReportController::class, 'transactions'])->name('reports.transactions');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__.'/auth.php';
