<?php

use App\Http\Controllers\Admin\Persuratan\DispositionTrackingController;
use App\Http\Controllers\Pegawai\AssetLoanRequestController;
use App\Http\Controllers\Pegawai\MyDispositionController;
use App\Http\Controllers\Pegawai\RoomBookingRequestController;
use App\Http\Controllers\Pegawai\StockRequestController;
use App\Http\Controllers\Pegawai\TravelRequestController;
use App\Http\Controllers\Pegawai\VehicleRequestController;
use App\Support\DispositionHierarchy;
use Illuminate\Support\Facades\Route;

Route::prefix('pegawai')->name('pegawai.')->group(function () {
    Route::resource('asset-loans', AssetLoanRequestController::class)->only(['index', 'create', 'store', 'show']);
    Route::resource('vehicle-requests', VehicleRequestController::class)->only(['index', 'create', 'store', 'show']);
    Route::resource('room-bookings', RoomBookingRequestController::class)->only(['index', 'create', 'store', 'show']);
    Route::resource('stock-requests', StockRequestController::class)->only(['index', 'create', 'store', 'show']);
    Route::resource('travel-requests', TravelRequestController::class)->only(['index', 'create', 'store', 'show']);
});

// Pantau Disposisi (didaftarkan sebelum /dispositions/{disposition})
Route::get('/dispositions/tracking', [DispositionTrackingController::class, 'index'])
    ->middleware('role:super_admin,admin_persuratan,kepala_bagian')
    ->name('disposition-tracking');

// Disposisi Saya: semua role yang bisa menerima disposisi (lihat DispositionHierarchy::RECEIVER_ROLES)
Route::middleware('role:'.implode(',', DispositionHierarchy::RECEIVER_ROLES))
    ->prefix('dispositions')->name('dispositions.')->group(function () {

        Route::get('/', [MyDispositionController::class, 'index'])->name('index');
        Route::get('/history', [MyDispositionController::class, 'history'])->name('history');
        Route::get('/{disposition}', [MyDispositionController::class, 'show'])->name('show');
        Route::post('/{disposition}/update', [MyDispositionController::class, 'updateStatus'])->name('update');
        Route::post('/{disposition}/submit', [MyDispositionController::class, 'submitResult'])->name('submit');
    });
