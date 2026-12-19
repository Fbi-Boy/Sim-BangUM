<?php

use App\Http\Controllers\Admin\Arsip\ArchiveClassificationController;
use App\Http\Controllers\Admin\Arsip\ArchiveRecordController;
use Illuminate\Support\Facades\Route;

Route::resource('classifications', ArchiveClassificationController::class)->only(['index', 'store', 'update']);

Route::get('ready-letters', [ArchiveRecordController::class, 'ready'])->name('ready-letters.index');
Route::resource('records', ArchiveRecordController::class)->except('destroy');
Route::post('records/{record}/dispose', [ArchiveRecordController::class, 'dispose'])->name('records.dispose');
Route::get('records/{record}/download/{document}', [ArchiveRecordController::class, 'download'])->name('records.download');
Route::delete('records/{record}/documents/{document}', [ArchiveRecordController::class, 'deleteDocument'])->name('records.documents.delete');
