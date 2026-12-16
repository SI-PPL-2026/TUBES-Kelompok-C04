<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IngredientController;
use App\Http\Controllers\OutletDashboardController;
use App\Http\Controllers\OutletStockRequestController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\StockInController;
use App\Http\Controllers\StockMonitoringController;
use App\Http\Controllers\StockOutController;
use App\Http\Controllers\StockRequestController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/', fn (Request $request) => redirect()->route($request->user()->dashboardRouteName()));

    Route::middleware('role:purchasing')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::get('/suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');

        Route::get('/ingredients', [IngredientController::class, 'index'])->name('ingredients.index');
        Route::get('/ingredients/create', [IngredientController::class, 'create'])->name('ingredients.create');
        Route::post('/ingredients', [IngredientController::class, 'store'])->name('ingredients.store');
        Route::get('/ingredients/{ingredient}/edit', [IngredientController::class, 'edit'])->name('ingredients.edit');
        Route::put('/ingredients/{ingredient}', [IngredientController::class, 'update'])->name('ingredients.update');
        Route::delete('/ingredients/{ingredient}', [IngredientController::class, 'destroy'])->name('ingredients.destroy');

        Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
        Route::get('/purchase-orders/create', [PurchaseOrderController::class, 'create'])->name('purchase-orders.create');
        Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])->name('purchase-orders.store');
        Route::get('/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'show'])->name('purchase-orders.show');
        Route::get('/purchase-orders/{purchaseOrder}/edit', [PurchaseOrderController::class, 'edit'])->name('purchase-orders.edit');
        Route::put('/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'update'])->name('purchase-orders.update');
        Route::post('/purchase-orders/{purchaseOrder}/cancel', [PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');
        Route::post('/purchase-orders/{purchaseOrder}/receive', [PurchaseOrderController::class, 'receive'])->name('purchase-orders.receive');

        // PBI 7: Create Bahan Masuk (Penerimaan Barang dari Supplier)
        Route::get('/stock-ins', [StockInController::class, 'index'])->name('stock-ins.index');
        Route::get('/stock-ins/create', [StockInController::class, 'create'])->name('stock-ins.create');
        Route::post('/stock-ins', [StockInController::class, 'store'])->name('stock-ins.store');
        Route::get('/stock-ins/{stockIn}/edit', [StockInController::class, 'edit'])->name('stock-ins.edit');
        Route::put('/stock-ins/{stockIn}', [StockInController::class, 'update'])->name('stock-ins.update');

        // PBI 8: Create Bahan Keluar (Pengambilan Bahan oleh Outlet)
        Route::get('/stock-outs', [StockOutController::class, 'index'])->name('stock-outs.index');
        Route::get('/stock-outs/create', [StockOutController::class, 'create'])->name('stock-outs.create');
        Route::post('/stock-outs', [StockOutController::class, 'store'])->name('stock-outs.store');

        // S2PBI#4: Persetujuan (ACC/Tolak) Request Outlet oleh Purchasing
        Route::get('/stock-requests', [StockRequestController::class, 'index'])->name('stock-requests.index');
        Route::get('/stock-requests/{stockRequest}', [StockRequestController::class, 'show'])->name('stock-requests.show');
        Route::post('/stock-requests/{stockRequest}/approve', [StockRequestController::class, 'approve'])->name('stock-requests.approve');
        Route::post('/stock-requests/{stockRequest}/reject', [StockRequestController::class, 'reject'])->name('stock-requests.reject');

        // PBI 9: Read Stok Bahan (Daftar Stok & Ketersediaan Gudang)
        Route::get('/stocks', [StockMonitoringController::class, 'index'])->name('stocks.index');

        // PBI 10: Read Stok Minimum (Bahan di Bawah Batas Minimum)
        Route::get('/stocks/minimum', [StockMonitoringController::class, 'minimum'])->name('stocks.minimum');
        Route::get('/stock-outs/{stockOut}/edit', [StockOutController::class, 'edit'])->name('stock-outs.edit');
        Route::put('/stock-outs/{stockOut}', [StockOutController::class, 'update'])->name('stock-outs.update');

        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
    });

    Route::middleware('role:outlet')->prefix('outlet')->name('outlet.')->group(function () {
        Route::get('/dashboard', OutletDashboardController::class)->name('dashboard');

        // S2PBI#3: Create & Read Request Stok Bahan Baku oleh Outlet
        Route::get('/requests', [OutletStockRequestController::class, 'index'])->name('requests.index');
        Route::get('/requests/create', [OutletStockRequestController::class, 'create'])->name('requests.create');
        Route::post('/requests', [OutletStockRequestController::class, 'store'])->name('requests.store');
        Route::get('/requests/{stockRequest}', [OutletStockRequestController::class, 'show'])->name('requests.show');
    });
});