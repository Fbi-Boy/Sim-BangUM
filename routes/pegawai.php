<?php

use App\Http\Controllers\Admin\Persuratan\DispositionTrackingController;
use App\Http\Controllers\Pegawai\AssetLoanRequestController;
use App\Http\Controllers\Pegawai\CashRequestController;
use App\Http\Controllers\Pegawai\MyDispositionController;
use App\Http\Controllers\Pegawai\MyEventTaskController;
use App\Http\Controllers\Pegawai\RoomBookingRequestController;
use App\Http\Controllers\Pegawai\StockRequestController;
use App\Http\Controllers\Pegawai\TravelRequestController;
use App\Http\Controllers\Pegawai\VehicleRequestController;
use App\Support\DispositionHierarchy;
use Illuminate\Support\Facades\Route;

Route::prefix('pegawai')->name('pegawai.')->group(function () {
    Route::resource('asset-loans', AssetLoanRequestController::class)->only(['index', 'create', 'store', 'show'])->middleware("can:submit-request,'asset-loans'");
    Route::resource('vehicle-requests', VehicleRequestController::class)->only(['index', 'create', 'store', 'show'])->middleware("can:submit-request,'vehicle-requests'");
    Route::resource('room-bookings', RoomBookingRequestController::class)->only(['index', 'create', 'store', 'show'])->middleware("can:submit-request,'room-bookings'");
    Route::post('room-bookings/{roomBooking}/cancel', [RoomBookingRequestController::class, 'cancel'])->middleware("can:submit-request,'room-bookings'")->name('room-bookings.cancel');
    Route::resource('stock-requests', StockRequestController::class)->only(['index', 'create', 'store', 'show'])->middleware("can:submit-request,'stock-requests'");
    Route::middleware("can:submit-request,'travel-requests'")->group(function () {
        Route::resource('travel-requests', TravelRequestController::class)->except('destroy');
        Route::post('travel-requests/{travelRequest}/report', [TravelRequestController::class, 'report'])->name('travel-requests.report');
        Route::post('travel-requests/{travelRequest}/cancel', [TravelRequestController::class, 'cancel'])->name('travel-requests.cancel');
    });
    Route::middleware("can:submit-request,'cash-requests'")->group(function () {
        Route::resource('cash-requests', CashRequestController::class)->only(['index', 'store']);
        Route::post('cash-requests/{cashRequest}/report', [CashRequestController::class, 'report'])->name('cash-requests.report');
    });
});

// Surat tugas, SPD, dan kuitansi: peserta, pejabat, admin perjalanan dinas, bendahara, dan auditor
Route::get('/travel-requests/{travelRequest}/print', [TravelRequestController::class, 'print'])->name('travel-requests.print');

// Tugas kegiatan protokol: setiap petugas hanya melihat tugasnya sendiri
Route::get('/event-tasks', [MyEventTaskController::class, 'index'])->name('event-tasks.index');
Route::post('/event-tasks/{task}/complete', [MyEventTaskController::class, 'complete'])->name('event-tasks.complete');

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
