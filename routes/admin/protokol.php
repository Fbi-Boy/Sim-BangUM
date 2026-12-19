<?php

use App\Http\Controllers\Admin\Protokol\EventAgendaController;
use App\Http\Controllers\Admin\Protokol\EventController;
use App\Http\Controllers\Admin\Protokol\EventGuestController;
use App\Http\Controllers\Admin\Protokol\EventTaskController;
use Illuminate\Support\Facades\Route;

Route::resource('events', EventController::class)->except('destroy');
Route::get('events/{event}/print', [EventController::class, 'print'])->name('events.print');
Route::post('events/{event}/cancel', [EventController::class, 'cancel'])->name('events.cancel');
Route::post('events/{event}/complete', [EventController::class, 'complete'])->name('events.complete');
Route::post('events/{event}/agendas', [EventAgendaController::class, 'store'])->name('events.agendas.store');
Route::post('events/{event}/agendas/fill', [EventAgendaController::class, 'fill'])->name('events.agendas.fill');
Route::delete('events/{event}/agendas/{agenda}', [EventAgendaController::class, 'destroy'])->name('events.agendas.destroy');
Route::post('events/{event}/guests', [EventGuestController::class, 'store'])->name('events.guests.store');
Route::put('events/{event}/guests/{guest}', [EventGuestController::class, 'update'])->name('events.guests.update');
Route::delete('events/{event}/guests/{guest}', [EventGuestController::class, 'destroy'])->name('events.guests.destroy');
Route::post('events/{event}/tasks', [EventTaskController::class, 'store'])->name('events.tasks.store');
Route::post('events/{event}/tasks/{task}/complete', [EventTaskController::class, 'complete'])->name('events.tasks.complete');
Route::delete('events/{event}/tasks/{task}', [EventTaskController::class, 'destroy'])->name('events.tasks.destroy');
