<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\BranchPriceController;
use App\Http\Controllers\CashSessionController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', 'branch.active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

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

    // Pembayaran & Sesi Kasir
    Route::post('/orders/{order}/payments', [PaymentController::class, 'store'])->name('orders.payments.store');
    Route::post('/payments/{payment}/void', [PaymentController::class, 'void'])->name('payments.void');
    Route::get('/cash-sessions', [CashSessionController::class, 'index'])->name('cash-sessions.index');
    Route::post('/cash-sessions/open', [CashSessionController::class, 'open'])->name('cash-sessions.open');
    Route::post('/cash-sessions/{cashSession}/close', [CashSessionController::class, 'close'])->name('cash-sessions.close');

    // Laporan & Ekspor CSV
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

    // Komplain Pelanggan (Private Photo Storage)
    Route::get('/complaints', [ComplaintController::class, 'index'])->name('complaints.index');
    Route::post('/complaints', [ComplaintController::class, 'store'])->name('complaints.store');
    Route::patch('/complaints/{complaint}', [ComplaintController::class, 'update'])->name('complaints.update');
    Route::get('/complaints/{complaint}/photo', [ComplaintController::class, 'photo'])->name('complaints.photo');

    // Audit Log & Manajemen Pengguna
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::resource('users', UserController::class)->except(['show', 'destroy']);

    // Profil Pengguna
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
