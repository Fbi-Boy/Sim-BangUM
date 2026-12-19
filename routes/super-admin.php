<?php

use App\Http\Controllers\SuperAdmin\ActivityLogController;
use App\Http\Controllers\SuperAdmin\RoleController;
use App\Http\Controllers\SuperAdmin\SecurityController;
use App\Http\Controllers\SuperAdmin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:super_admin'])
    ->prefix('admin')->name('super-admin.')
    ->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        Route::get('activity-log', [ActivityLogController::class, 'index'])->name('activity-log.index');
        Route::get('activity-log/export', [ActivityLogController::class, 'export'])->name('activity-log.export');

        Route::prefix('security')->name('security.')->controller(SecurityController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('blocked-ips', 'block')->name('block');
            Route::delete('blocked-ips/{blockedIp}', 'unblock')->name('unblock');
            Route::get('{threat}', 'show')->name('show');
            Route::put('{threat}', 'update')->name('update');
            Route::get('{threat}/report', 'report')->name('report');
        });

        Route::middleware('password.confirm')->group(function () {
            Route::resource('users', UserController::class)->only(['create', 'store', 'edit', 'update']);
            Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
            Route::post('users/{user}/deactivate', [UserController::class, 'deactivate'])->name('users.deactivate');
            Route::post('users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');
            Route::resource('roles', RoleController::class)->only(['edit', 'update', 'destroy']);
        });
    });
