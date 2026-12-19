<?php

use App\Http\Controllers\Admin\Inventaris\AssetController;
use App\Http\Controllers\Admin\Inventaris\AssetLoanController;
use App\Http\Controllers\Admin\Inventaris\CategoryController;
use App\Http\Controllers\Admin\Inventaris\StockRequestController;
use App\Http\Controllers\Admin\Inventaris\SupplyItemController;
use Illuminate\Support\Facades\Route;

Route::resource('assets', AssetController::class)->except('destroy');

Route::resource('loans', AssetLoanController::class)->only(['index', 'show']);
Route::post('loans/{loan}/issue', [AssetLoanController::class, 'issue'])->name('loans.issue');
Route::post('loans/{loan}/cancel', [AssetLoanController::class, 'cancel'])->name('loans.cancel');
Route::post('loans/{loan}/return', [AssetLoanController::class, 'return'])->name('loans.return');

Route::resource('supply-items', SupplyItemController::class)->except('destroy');
Route::post('supply-items/{supply_item}/stock', [SupplyItemController::class, 'updateStock'])->name('supply-items.stock');

Route::get('stock-requests', [StockRequestController::class, 'index'])->name('stock-requests.index');
Route::post('stock-requests/{stockRequest}/issue', [StockRequestController::class, 'issue'])->name('stock-requests.issue');
Route::post('stock-requests/{stockRequest}/reject', [StockRequestController::class, 'reject'])->name('stock-requests.reject');

Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
Route::post('categories/{type}', [CategoryController::class, 'store'])->whereIn('type', ['asset', 'supply'])->name('categories.store');
Route::put('categories/{type}/{id}', [CategoryController::class, 'update'])->whereIn('type', ['asset', 'supply'])->whereNumber('id')->name('categories.update');
