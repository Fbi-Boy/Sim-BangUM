<?php

use App\Http\Controllers\Admin\Fasilitas\RoomBookingController;
use App\Http\Controllers\Admin\Fasilitas\RoomController;
use Illuminate\Support\Facades\Route;

Route::resource('rooms', RoomController::class)->except(['show', 'destroy']);
Route::post('rooms/{room}/reopen', [RoomController::class, 'reopen'])->name('rooms.reopen');
Route::get('schedule', [RoomController::class, 'schedule'])->name('schedule.index');
Route::get('bookings', [RoomBookingController::class, 'index'])->name('bookings.index');
Route::get('bookings/{booking}', [RoomBookingController::class, 'show'])->name('bookings.show');
Route::post('bookings/{booking}/prepare', [RoomBookingController::class, 'prepare'])->name('bookings.prepare');
Route::post('bookings/{booking}/move', [RoomBookingController::class, 'move'])->name('bookings.move');
Route::post('bookings/{booking}/complete', [RoomBookingController::class, 'complete'])->name('bookings.complete');
Route::post('bookings/{booking}/reject', [RoomBookingController::class, 'reject'])->name('bookings.reject');
