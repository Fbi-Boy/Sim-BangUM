<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pencarian dan filter tabel selalu berupa teks. Alamat seperti ?q[]=x diabaikan supaya halaman tidak error. */
class IgnoreArrayFilters
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        foreach (['q', 'status', 'filter', 'tab'] as $name) {
            if (is_array($request->query->all()[$name] ?? null)) {
                $request->query->remove($name);
            }
        }

        return $next($request);
    }
}
