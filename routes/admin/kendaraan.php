<?php

use App\Http\Controllers\Admin\Kendaraan\DriverController;
use App\Http\Controllers\Admin\Kendaraan\VehicleController;
use App\Http\Controllers\Admin\Kendaraan\VehicleExpenseController;
use App\Http\Controllers\Admin\Kendaraan\VehicleRequestController;
use Illuminate\Support\Facades\Route;

Route::resource('vehicles', VehicleController::class)->except('destroy');
Route::post('vehicles/{vehicle}/expenses', [VehicleExpenseController::class, 'store'])->name('vehicles.expenses.store');
Route::post('vehicles/{vehicle}/documents', [VehicleController::class, 'storeDocument'])->name('vehicles.documents.store');
Route::get('vehicles/{vehicle}/documents/{document}', [VehicleController::class, 'downloadDocument'])->name('vehicles.documents.download');
Route::get('vehicles/{vehicle}/card', [VehicleController::class, 'card'])->name('vehicles.card');
Route::get('expenses', [VehicleExpenseController::class, 'index'])->name('expenses.index');
Route::post('expenses/{expense}/decide', [VehicleExpenseController::class, 'decide'])->name('expenses.decide');
Route::get('expenses/{expense}/documents/{document}', [VehicleExpenseController::class, 'download'])->name('expenses.documents.download');
Route::get('reports', [VehicleExpenseController::class, 'report'])->name('reports.index');
Route::get('requests/{vehicleRequest}/letter', [VehicleRequestController::class, 'letter'])->name('requests.letter');
Route::get('requests', [VehicleRequestController::class, 'index'])->name('requests.index');
Route::get('requests/{vehicleRequest}', [VehicleRequestController::class, 'show'])->name('requests.show');
Route::post('requests/{vehicleRequest}/approve', [VehicleRequestController::class, 'assign'])->name('requests.approve');
Route::post('requests/{vehicleRequest}/reject', [VehicleRequestController::class, 'cancel'])->name('requests.reject');
Route::get('drivers', [DriverController::class, 'index'])->name('drivers.index');
Route::put('drivers/{driver}', [DriverController::class, 'update'])->name('drivers.update');
