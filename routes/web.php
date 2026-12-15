<?php

use App\Http\Controllers\EmployeeMngmnt;
use App\Http\Controllers\PosController;
use App\Http\Controllers\SalesMngmnt;
use App\Http\Controllers\ProductMngmnt;
use App\Http\Controllers\StockMngmnt;
use App\Http\Controllers\SupplierMngmnt;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});



// Stock Purchase Routes
/*
Route::get('/stock', [StockMngmnt::class, 'index'])->name('stock.index');
Route::post('/stock/deliveries', [StockMngmnt::class, 'storeDelivery'])->name('stock.deliveries.store');
*/

// ==========================================
// MODULE 1: PRODUCT CATALOG (/products)
// ==========================================
// 
Route::resource('products', ProductMngmnt::class);

Route::get('/trash', [ProductMngmnt::class, 'trash'])
    ->name('trash');

Route::patch('/products/{id}/restore', [ProductMngmnt::class, 'restore'])
    ->name('products.restore');

Route::delete('/products/{id}/force-delete', [ProductMngmnt::class, 'forceDelete'])
    ->name('products.forceDelete');

// ==========================================
// MODULE 2: POS TERMINAL (/pos)
// ==========================================
// 
Route::prefix('pos')->name('pos.')->group(function () {
    Route::get('/', [PosController::class, 'pos'])->name('index');
    Route::post('/cart/add', [PosController::class, 'addToCart'])->name('cart.add');
    Route::delete('/cart/remove/{productId}', [PosController::class, 'removeFromCart'])->name('cart.remove');
    Route::delete('/cart/clear', [PosController::class, 'clearCart'])->name('cart.clear');
    Route::post('/checkout', [PosController::class, 'checkout'])->name('checkout');
});

// ==========================================
// MODULE 3: SALES VIEW (/sales) sam
// ==========================================
Route::prefix('sales')->name('sales.')->group(function () {
    Route::get('/', [SalesMngmnt::class, 'index'])->name('index');
    Route::post('/store', [SalesMngmnt::class, 'store'])->name('store');
});

// ==========================================
// MODULE 4: STOCK RECEIVING (/purchases)
// ==========================================
// 
Route::prefix('purchases')->name('stock.')->group(function () {
    Route::get('/', [StockMngmnt::class, 'index'])->name('index');
    Route::post('/deliveries', [StockMngmnt::class, 'storeDelivery'])->name('deliveries.store');
});
// ==========================================
// MODULE 5: PERSONNEL & SUPPLIERS (/employees /suppliers)
// ==========================================
Route::prefix('employees')->name('employees.')->group(function () {
    Route::get('/', [EmployeeMngmnt::class, 'index'])->name('index');
    Route::post('/store', [EmployeeMngmnt::class, 'store'])->name('store');
    Route::put('/update/{id}', [EmployeeMngmnt::class, 'update'])->name('update');
    Route::patch('/deactivate/{id}', [EmployeeMngmnt::class, 'deactivate'])->name('deactivate');
    Route::patch('/restore/{id}', [EmployeeMngmnt::class, 'restore'])->name('restore');
});

Route::prefix('suppliers')->name('suppliers.')->group(function () {
    Route::get('/', [SupplierMngmnt::class, 'index'])->name('index');
    Route::post('/store', [SupplierMngmnt::class, 'store'])->name('store');
    Route::put('/update/{id}', [SupplierMngmnt::class, 'update'])->name('update');
    Route::patch('/deactivate/{id}', [SupplierMngmnt::class, 'deactivate'])->name('deactivate');
    Route::patch('/restore/{id}', [SupplierMngmnt::class, 'restore'])->name('restore');
});
