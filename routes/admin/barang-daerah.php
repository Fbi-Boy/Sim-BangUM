<?php

use App\Http\Controllers\Admin\BarangDaerah\BmdAssetController;
use App\Http\Controllers\Admin\BarangDaerah\BmdReportController;
use Illuminate\Support\Facades\Route;

Route::resource('assets', BmdAssetController::class)->except('destroy');
Route::post('assets/{asset}/transactions', [BmdAssetController::class, 'storeTransaction'])->name('assets.transactions.store');
Route::get('assets/{asset}/documents/{document}', [BmdAssetController::class, 'download'])->name('assets.documents.download');

Route::get('room-cards', [BmdReportController::class, 'roomCard'])->name('room-cards.index');
Route::get('reports', [BmdReportController::class, 'index'])->name('reports.index');
Route::get('reports/export', [BmdReportController::class, 'export'])->name('reports.export');
