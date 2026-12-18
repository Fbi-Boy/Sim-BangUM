<?php

use App\Http\Controllers\Shared\DashboardController;
use App\Http\Controllers\Shared\LetterDocumentController;
use App\Http\Controllers\Shared\ReportController;
use App\Http\Controllers\Shared\RequestDocumentController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', [
    DashboardController::class,
    'index',
])->name('dashboard');

Route::get('/reports', [
    ReportController::class,
    'index',
])
    ->name('reports.index')
    ->middleware('role:super_admin,kepala_bagian,kasubbag,auditor');

Route::get('/dashboard/test-admin', function () {
    return 'OK admin';
})->middleware('role:super_admin');

// Unduh lampiran surat masuk untuk semua yang terlibat dalam disposisinya
Route::get('/letters/{incomingLetter}/documents/{document}/download', [LetterDocumentController::class, 'download'])
    ->name('letters.documents.download');

// Unduh lampiran hasil pekerjaan disposisi
Route::get('/dispositions/{disposition}/documents/{document}/download', [LetterDocumentController::class, 'downloadResult'])
    ->name('dispositions.documents.download');

// Unduh lampiran pengajuan pegawai
Route::get('/requests/documents/{document}/download', [RequestDocumentController::class, 'download'])
    ->name('requests.documents.download');
