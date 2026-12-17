<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DamagedItemController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StockInController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email')->middleware('throttle:3,1');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.store')->middleware('throttle:3,1');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('role:owner')->group(function () {
        Route::get('/stok', [StockController::class, 'index'])->name('stocks.index');

        // NOTIFIKASI TOP-BAR: khusus owner
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::delete('/notifications/dismiss', [NotificationController::class, 'dismiss'])->name('notifications.dismiss');
    });

    // KASIR: transaksi POS
    Route::middleware('role:kasir')->group(function () {
        Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/create', [TransactionController::class, 'create'])->name('transactions.create');
        Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
        Route::post('/transactions/{transaction}/picked-up', [TransactionController::class, 'markPickedUp'])->name('transactions.mark-picked-up');
    });

    Route::middleware('role:kasir,owner')->group(function () {
        Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
        Route::post('/transactions/{transaction}/paid', [TransactionController::class, 'markPaid'])->name('transactions.mark-paid');
    });

    // PRAMUNIAGA: barang masuk
    Route::middleware('role:pramuniaga')->group(function () {
        Route::get('/stock-ins/create', [StockInController::class, 'create'])->name('stock-ins.create');
        Route::post('/stock-ins', [StockInController::class, 'store'])->name('stock-ins.store');
    });

    Route::middleware('role:pramuniaga,owner')->group(function () {
        Route::get('/stock-ins', [StockInController::class, 'index'])->name('stock-ins.index');
        Route::get('/stock-ins/{stockIn}', [StockInController::class, 'show'])->name('stock-ins.show');
    });

    // PENGIRIMAN: pramuniaga kelola, owner pantau
    Route::middleware('role:pramuniaga,owner')->group(function () {
        Route::get('/deliveries', [DeliveryController::class, 'index'])->name('deliveries.index');
        Route::get('/deliveries/{delivery}', [DeliveryController::class, 'show'])->name('deliveries.show');
    });

    Route::middleware('role:pramuniaga')->group(function () {
        Route::post('/deliveries/{delivery}/status', [DeliveryController::class, 'updateStatus'])->name('deliveries.update-status');
    });

    // LAPORAN: khusus owner
    Route::middleware('role:owner')->group(function () {
        Route::get('/reports/sales', [ReportController::class, 'salesReport'])->name('reports.sales');
        Route::get('/reports/sales/export', [ReportController::class, 'salesExport'])->name('reports.sales.export');
        Route::get('/reports/inventory', [ReportController::class, 'inventoryReport'])->name('reports.inventory');
        Route::get('/reports/inventory/export', [ReportController::class, 'inventoryExport'])->name('reports.inventory.export');
        Route::get('/reports/stock-movements', [ReportController::class, 'stockMovementReport'])->name('reports.stock-movements');
        Route::get('/reports/stock-movements/export', [ReportController::class, 'stockMovementExport'])->name('reports.stock-movements.export');
        Route::get('/reports/deliveries', [ReportController::class, 'deliveryReport'])->name('reports.deliveries');
        Route::get('/reports/deliveries/export', [ReportController::class, 'deliveryExport'])->name('reports.deliveries.export');
    });

    // DATA MASTER: khusus owner
    Route::middleware('role:owner')->group(function () {
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::get('/suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');

        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::patch('/products/{product}/activate', [ProductController::class, 'activate'])->name('products.activate');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        // KELOLA PENGGUNA: khusus owner
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    // RIWAYAT MUTASI: pramuniaga pantau, owner pantau
    Route::middleware('role:owner,pramuniaga')->group(function () {
        Route::get('/stock-movements', [StockMovementController::class, 'index'])->name('stock-movements.index');
        Route::get('/damaged-items', [DamagedItemController::class, 'index'])->name('damaged-items.index');
    });

    // CATAT BARANG RUSAK/HILANG: hanya pramuniaga
    Route::middleware('role:pramuniaga')->group(function () {
        Route::get('/damaged-items/create', [DamagedItemController::class, 'create'])->name('damaged-items.create');
        Route::post('/damaged-items', [DamagedItemController::class, 'store'])->name('damaged-items.store');
    });

    Route::delete('/damaged-items/{damagedItem}', [DamagedItemController::class, 'destroy'])
        ->middleware('role:owner')
        ->name('damaged-items.destroy');
});
