<?php

namespace App\Http\Middleware;

use App\Support\ThreatDetector;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Menolak alamat IP yang diblokir dan mencatat permintaan mencurigakan, termasuk ke alamat yang tidak ada. */
class DetectThreats
{
    public function handle(Request $request, Closure $next): Response
    {
        if (ThreatDetector::isBlocked($request->ip())) {
            return response('Akses dari jaringan ini diblokir. Hubungi admin SIM-BU.', 403)->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        $response = $next($request);
        ThreatDetector::inspect($request, $response->getStatusCode());

        return $response;
    }
}
