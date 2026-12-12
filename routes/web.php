<?php

use App\Http\Controllers\BranchController;
use App\Http\Controllers\BranchPriceController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', 'branch.active'])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::post('/branch/switch', [BranchController::class, 'switch'])->name('branch.switch');

    // Pelanggan
    Route::resource('customers', CustomerController::class)->except(['show', 'destroy']);

    // Layanan Master
    Route::resource('services', ServiceController::class)->except(['show', 'destroy']);

    // Harga Khusus Cabang
    Route::get('/branch-prices', [BranchPriceController::class, 'index'])->name('branch-prices.index');
    Route::post('/branch-prices', [BranchPriceController::class, 'store'])->name('branch-prices.store');
    Route::put('/branch-prices/{branchPrice}', [BranchPriceController::class, 'update'])->name('branch-prices.update');
    Route::patch('/branch-prices/{branchPrice}/toggle', [BranchPriceController::class, 'toggle'])->name('branch-prices.toggle');

    // Metode Pembayaran
    Route::get('/payment-methods', [PaymentMethodController::class, 'index'])->name('payment-methods.index');
    Route::post('/payment-methods', [PaymentMethodController::class, 'store'])->name('payment-methods.store');
    Route::put('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update'])->name('payment-methods.update');
    Route::patch('/payment-methods/{paymentMethod}/toggle', [PaymentMethodController::class, 'toggle'])->name('payment-methods.toggle');

    // Order / POS
    Route::resource('orders', OrderController::class)->except(['destroy', 'edit', 'update']);
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::get('/orders/{order}/receipt', [OrderController::class, 'receipt'])->name('orders.receipt');

    // Produksi & Serah Terima
    Route::get('/production', [ProductionController::class, 'index'])->name('production.index');
    Route::post('/production/items/{orderItem}/status', [ProductionController::class, 'updateItemStatus'])->name('production.items.status');
    Route::post('/orders/{order}/complete', [ProductionController::class, 'complete'])->name('orders.complete');

    // Profil Pengguna
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
