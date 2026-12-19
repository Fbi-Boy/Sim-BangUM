<?php

use App\Http\Controllers\Admin\Persuratan\IncomingLetterController;
use App\Http\Controllers\Admin\Persuratan\OutgoingLetterController;
use Illuminate\Support\Facades\Route;

Route::resource('incoming-letters', IncomingLetterController::class)->except('destroy');
Route::post('incoming-letters/{incomingLetter}/forward', [IncomingLetterController::class, 'forwardToHead'])->name('incoming-letters.forward');
Route::post('incoming-letters/{incomingLetter}/archive', [IncomingLetterController::class, 'archive'])->name('incoming-letters.archive');
Route::get('incoming-letters/{incomingLetter}/documents/{document}/download', [IncomingLetterController::class, 'downloadDocument'])->name('incoming-letters.documents.download');
Route::delete('incoming-letters/{incomingLetter}/documents/{document}', [IncomingLetterController::class, 'deleteDocument'])->name('incoming-letters.documents.delete');

Route::resource('outgoing-letters', OutgoingLetterController::class)->except('destroy');
Route::post('outgoing-letters/{outgoingLetter}/submit', [OutgoingLetterController::class, 'submit'])->name('outgoing-letters.submit');
Route::post('outgoing-letters/{outgoingLetter}/send', [OutgoingLetterController::class, 'send'])->name('outgoing-letters.send');
Route::delete('outgoing-letters/{outgoingLetter}/documents/{document}', [OutgoingLetterController::class, 'deleteDocument'])->name('outgoing-letters.documents.delete');
