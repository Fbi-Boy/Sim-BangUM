<?php

use App\Http\Controllers\Admin\Keuangan\CashRequestController;
use App\Http\Controllers\Admin\Keuangan\VehiclePaymentController;
use Illuminate\Support\Facades\Route;

Route::get('cash-requests', [CashRequestController::class, 'index'])->name('cash-requests.index');
Route::post('cash-requests/{cashRequest}/pay', [CashRequestController::class, 'pay'])->name('cash-requests.pay');
Route::post('cash-requests/{cashRequest}/settle', [CashRequestController::class, 'settle'])->name('cash-requests.settle');
Route::get('vehicle-payments', [VehiclePaymentController::class, 'index'])->name('vehicle-payments.index');
Route::post('vehicle-payments/{expense}/pay', [VehiclePaymentController::class, 'pay'])->name('vehicle-payments.pay');
