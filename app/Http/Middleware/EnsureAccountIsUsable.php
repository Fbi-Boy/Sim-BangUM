<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Akun nonaktif langsung dikeluarkan. Password sementara atau kedaluwarsa harus diganti, lalu akun baru melengkapi profil, sebelum memakai aplikasi. */
class EnsureAccountIsUsable
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user?->deactivated_at) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Akun ini sudah dinonaktifkan. Hubungi Super Admin.']);
        }
        if ($user?->needsNewPassword() && ! $request->routeIs('password.edit', 'password.update', 'logout')) {
            abort_if($request->expectsJson(), 403, 'Ganti password dulu.');

            return redirect()->route('password.edit')->with('error', $user->must_change_password ? 'Ganti password sementara dulu sebelum memakai aplikasi.' : 'Masa berlaku password sudah habis. Buat password baru.');
        }

        if ($user?->must_complete_profile && ! $request->routeIs('profile.*', 'password.edit', 'password.update', 'translate.batch', 'logout')) {
            abort_if($request->expectsJson(), 403, 'Lengkapi profil dulu.');

            return redirect()->route('profile.edit');
        }

        return $next($request);
    }
}
