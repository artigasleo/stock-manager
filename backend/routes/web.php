<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CashClosingController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NfceController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SellerController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/reports/detail', [ReportController::class, 'detail'])->name('reports.detail');
    Route::get('/reports/sales', [ReportController::class, 'salesIndex'])->name('reports.sales.index');
    Route::get('/reports/sales/export', [ReportController::class, 'salesExport'])->name('reports.sales.export');
    Route::get('/reports/sales/export-by-product', [ReportController::class, 'salesExportByProduct'])->name('reports.sales.exportByProduct');
    Route::get('/reports/products', [ReportController::class, 'productsIndex'])->name('reports.products.index');
    Route::get('/reports/products/export', [ReportController::class, 'productsExport'])->name('reports.products.export');

    Route::resource('units', UnitController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('suppliers', SupplierController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('customers', CustomerController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('sellers', SellerController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('estoque', ProductController::class)
        ->names('products')
        ->parameters(['estoque' => 'product'])
        ->only(['index', 'store', 'update', 'destroy']);
    Route::post('/estoque/import', [ProductController::class, 'import'])->name('products.import');
    Route::get('/estoque/import/template', [ProductController::class, 'template'])->name('products.import.template');
    Route::get('/estoque/export', [ProductController::class, 'export'])->name('products.export');

    Route::resource('movimentacoes', StockMovementController::class)
        ->names('stock')
        ->only(['index', 'store']);
    Route::resource('purchases', PurchaseController::class)->only(['index', 'store']);
    Route::post('/purchases/import', [PurchaseController::class, 'import'])->name('purchases.import');

    Route::resource('sales', SaleController::class)->only(['index', 'store']);
    Route::patch('/sales/{sale}/status', [SaleController::class, 'updateStatus'])->name('sales.updateStatus');
    Route::patch('/sales/{sale}/customer', [SaleController::class, 'updateCustomer'])->name('sales.updateCustomer');
    Route::post('/sales/{sale}/nfce', [SaleController::class, 'emitNfce'])->name('sales.nfce.emit');
    Route::get('/sales/{sale}/nfce/danfe', [SaleController::class, 'danfe'])->name('sales.nfce.danfe');
    Route::get('/nfce/export', [NfceController::class, 'export'])->name('nfce.export');

    Route::get('/caixa', [CashClosingController::class, 'index'])->name('cashClosings.index');
    Route::post('/caixa/abertura', [CashClosingController::class, 'openCash'])->name('cashClosings.openCash');
    Route::post('/caixa', [CashClosingController::class, 'store'])->name('cashClosings.store');

    Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('roles', RoleController::class)->only(['index', 'store', 'update', 'destroy']);
});
