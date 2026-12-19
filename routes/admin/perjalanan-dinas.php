<?php

use App\Http\Controllers\Admin\PerjalananDinas\TravelRequestController;
use Illuminate\Support\Facades\Route;

Route::get('requests', [TravelRequestController::class, 'index'])->name('requests.index');
Route::get('requests/{travelRequest}', [TravelRequestController::class, 'show'])->name('requests.show');
Route::post('requests/{travelRequest}/verify', [TravelRequestController::class, 'verify'])->name('requests.verify');
Route::post('requests/{travelRequest}/return', [TravelRequestController::class, 'return'])->name('requests.return');
