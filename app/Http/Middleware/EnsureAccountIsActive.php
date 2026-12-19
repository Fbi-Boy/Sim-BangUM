<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Akun tanpa role aktif (misalnya masa berlakunya habis) harus diaktifkan Super Admin dulu. */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->hasActiveRole()) {
            return $next($request);
        }

        abort_if($request->expectsJson(), 403, 'Akun belum diaktifkan.');

        return response()->view('auth.pending', [], 403);
    }
}
