<?php

namespace App\Support;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

/** Mencatat kejadian autentikasi ke Log Aktivitas. Password tidak pernah dicatat. */
class AuthEventLogger
{
    public static function register(): void
    {
        Event::listen(function (Login $event): void {
            $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            ThreatDetector::loginSucceeded(request(), $event->user);
            ActivityLogger::log('auth.login', $event->user, 'Masuk ke aplikasi');
        });
        Event::listen(function (Logout $event): void {
            if ($event->user) {
                ActivityLogger::log('auth.logout', $event->user, 'Keluar dari aplikasi');
            }
        });
        Event::listen(function (Failed $event): void {
            ActivityLogger::log('auth.failed', $event->user, 'Login gagal untuk '.Str::limit((string) ($event->credentials['email'] ?? '-'), 150));
            ThreatDetector::loginFailed(request());
        });
        Event::listen(function (Lockout $event): void {
            ActivityLogger::log('auth.lockout', null, 'Login dikunci sementara untuk '.Str::limit((string) $event->request->input('email'), 150));
            ThreatDetector::loginLocked($event->request);
        });
        Event::listen(function (PasswordReset $event): void {
            ActivityLogger::log('auth.password-reset', $event->user, 'Password direset lewat email');
        });
    }
}
