<?php

use App\Http\Controllers\Shared\DashboardController;
use App\Http\Controllers\Shared\LetterDocumentController;
use App\Http\Controllers\Shared\ProfileController;
use App\Http\Controllers\Shared\ReportController;
use App\Http\Controllers\Shared\RequestDocumentController;
use App\Http\Controllers\Shared\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', [
    DashboardController::class,
    'index',
])->name('dashboard');

// Pencarian data di bar atas
Route::get('/search', SearchController::class)->middleware('throttle:60,1')->name('search');

Route::prefix('profile')->name('profile.')->group(function () {
    Route::get('/', [ProfileController::class, 'edit'])->name('edit');
    Route::put('/', [ProfileController::class, 'update'])->name('update');
    Route::get('/photo/{user}', [ProfileController::class, 'photo'])->name('photo');
});

Route::get('/reports', [
    ReportController::class,
    'index',
])
    ->name('reports.index')
    ->middleware('role:super_admin,kepala_bagian,kasubbag,auditor');

// Unduh lampiran surat masuk untuk semua yang terlibat dalam disposisinya
Route::get('/letters/{incomingLetter}/documents/{document}/download', [LetterDocumentController::class, 'download'])
    ->name('letters.documents.download');

// Unduh lampiran hasil pekerjaan disposisi
Route::get('/dispositions/{disposition}/documents/{document}/download', [LetterDocumentController::class, 'downloadResult'])
    ->name('dispositions.documents.download');

// Unduh lampiran pengajuan pegawai
Route::get('/requests/documents/{document}/download', [RequestDocumentController::class, 'download'])
    ->name('requests.documents.download');

// Unduh lampiran surat keluar
Route::get('/outgoing-letters/{outgoingLetter}/documents/{document}/download', [LetterDocumentController::class, 'downloadOutgoing'])
    ->middleware('role:super_admin,admin_persuratan,kepala_bagian,auditor')
    ->name('outgoing-letters.documents.download');
