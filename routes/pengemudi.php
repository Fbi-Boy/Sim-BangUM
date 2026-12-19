<?php

use App\Http\Controllers\Pengemudi\ExpenseController;
use App\Http\Controllers\Pengemudi\TaskController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:pengemudi,super_admin'])->prefix('pengemudi')->name('pengemudi.')->group(function () {
    Route::get('tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::get('tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::post('tasks/{task}/confirm', [TaskController::class, 'confirm'])->name('tasks.confirm');
    Route::post('tasks/{task}/decline', [TaskController::class, 'decline'])->name('tasks.decline');
    Route::post('tasks/{task}/depart', [TaskController::class, 'depart'])->name('tasks.depart');
    Route::post('tasks/{task}/return', [TaskController::class, 'returnTrip'])->name('tasks.return');
    Route::get('tasks/{task}/letter', [TaskController::class, 'letter'])->name('tasks.letter');
    Route::get('expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::post('expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::get('expenses/{expense}/documents/{document}', [ExpenseController::class, 'download'])->name('expenses.documents.download');
});
