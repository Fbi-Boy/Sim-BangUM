<?php

use App\Http\Controllers\Pejabat\ApprovalInboxController;
use App\Http\Controllers\Pejabat\DispositionController;
use App\Http\Controllers\Pejabat\DispositionReviewController;
use App\Http\Controllers\Pejabat\OutgoingLetterApprovalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:super_admin,kepala_bagian,kasubbag'])
    ->prefix('pejabat')
    ->name('pejabat.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Approval Inbox
        |--------------------------------------------------------------------------
        */
        Route::get('/approvals', [ApprovalInboxController::class, 'index'])
            ->name('approvals.index');

        Route::post('/approvals/{type}/{id}', [ApprovalInboxController::class, 'decide'])
            ->name('approvals.decide');

        /*
        |--------------------------------------------------------------------------
        | Disposition Reviews
        |--------------------------------------------------------------------------
        */
        Route::prefix('reviews')
            ->name('reviews.')
            ->group(function () {

                Route::get('/', [DispositionReviewController::class, 'index'])
                    ->name('index');

                Route::get('/{disposition}', [DispositionReviewController::class, 'show'])
                    ->name('show');

                Route::post('/{disposition}/approve', [DispositionReviewController::class, 'approve'])
                    ->name('approve');

                Route::post('/{disposition}/reject', [DispositionReviewController::class, 'reject'])
                    ->name('reject');
            });
        /*
    |--------------------------------------------------------------------------
    | Disposisi (Kabag: dari surat masuk, Kabag/Kasubbag: teruskan ke bawahan)
    |--------------------------------------------------------------------------
    */
        Route::prefix('dispositions')
            ->name('dispositions.')
            ->group(function () {
                Route::get('/', [DispositionController::class, 'index'])
                    ->name('index');
                Route::get('/letters/{incomingLetter}/create', [DispositionController::class, 'createFromLetter'])
                    ->name('letters.create');
                Route::post('/letters/{incomingLetter}', [DispositionController::class, 'storeFromLetter'])
                    ->name('letters.store');
                Route::get('/{disposition}/forward', [DispositionController::class, 'createFromParent'])
                    ->name('forward.create');
                Route::post('/{disposition}/forward', [DispositionController::class, 'storeFromParent'])
                    ->name('forward.store');
                Route::post('/{disposition}/cancel', [DispositionController::class, 'cancel'])
                    ->name('cancel');
            });

        // Persetujuan surat keluar hanya oleh Kepala Bagian (dan Super Admin)
        Route::middleware('role:super_admin,kepala_bagian')
            ->prefix('outgoing-letters')
            ->name('outgoing-letters.')
            ->group(function () {
                Route::get('/', [OutgoingLetterApprovalController::class, 'index'])->name('index');
                Route::get('/{outgoingLetter}', [OutgoingLetterApprovalController::class, 'show'])->name('show');
                Route::post('/{outgoingLetter}', [OutgoingLetterApprovalController::class, 'decide'])->name('decide');
            });
    });
