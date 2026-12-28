<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IngredientController;
use App\Http\Controllers\OutletDashboardController;
use App\Http\Controllers\OutletOrderController;
use App\Http\Controllers\OutletOrderRequestController;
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

        Route::get('/outlet-orders', [OutletOrderController::class, 'index'])->name('outlet-orders.index');
        Route::get('/outlet-orders/{outletOrder}', [OutletOrderController::class, 'show'])->name('outlet-orders.show');
        Route::post('/outlet-orders/{outletOrder}/approve', [OutletOrderController::class, 'approve'])->name('outlet-orders.approve');
        Route::post('/outlet-orders/{outletOrder}/decline', [OutletOrderController::class, 'decline'])->name('outlet-orders.decline');
        Route::post('/outlet-orders/{outletOrder}/pickup', [OutletOrderController::class, 'pickup'])->name('outlet-orders.pickup');

        Route::get('/ingredients', [IngredientController::class, 'index'])->name('ingredients.index');
        Route::get('/ingredients/create', [IngredientController::class, 'create'])->name('ingredients.create');
        Route::post('/ingredients', [IngredientController::class, 'store'])->name('ingredients.store');
        Route::get('/ingredients/{ingredient}/edit', [IngredientController::class, 'edit'])->name('ingredients.edit');
        Route::put('/ingredients/{ingredient}', [IngredientController::class, 'update'])->name('ingredients.update');
        Route::delete('/ingredients/{ingredient}', [IngredientController::class, 'destroy'])->name('ingredients.destroy');

        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::get('/suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');

        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
    });

    Route::middleware('role:outlet')->prefix('outlet')->name('outlet.')->group(function () {
        Route::get('/dashboard', OutletDashboardController::class)->name('dashboard');
        Route::get('/orders/create', [OutletOrderRequestController::class, 'create'])->name('orders.create');
        Route::post('/orders', [OutletOrderRequestController::class, 'store'])->name('orders.store');
        Route::get('/orders/{outletOrder}', [OutletOrderRequestController::class, 'show'])->name('orders.show');
    });
});
