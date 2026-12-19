<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\BlockedIp;
use App\Models\SecurityThreat;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/** Mengenali kejadian mencurigakan dari permintaan dan login. Gagal mencatat tidak boleh mengganggu pengguna. */
class ThreatDetector
{
    private const INJECTION_PATTERNS = [
        'SQL' => '/\bunion\s+(all\s+)?select\b|[\'"]\s*(or|and)\s+[\'"]?\w+[\'"]?\s*=\s*[\'"]?\w|;\s*(drop|alter|truncate)\s+table\b|\b(sleep|benchmark|pg_sleep)\s*\(\s*\d|\binformation_schema\b/i',
        'skrip' => '/<\s*script\b|\bon(error|load|click|mouseover|focus)\s*=\s*[\'"]?\s*\w+\s*\(|\bjavascript\s*:/i',
        'akses file' => '/(\.\.[\/\\\\]){2,}|\/etc\/passwd|php:\/\/(input|filter)/i',
        'perintah sistem' => '/[;|`]\s*(cat\s+\/|(wget|curl)\s+\S*\/\/|bash\s+-|whoami\b|powershell\s+-)|\$\{jndi:/i',
    ];

    private const SCANNED_PATHS = '/(^|\/)(\.env|\.git|\.aws|\.ssh|wp-(admin|login|content|includes)|xmlrpc\.php|phpmyadmin|pma|adminer|cgi-bin|vendor\/phpunit|shell\.php|config\.(php|json|yml)|backup\.(sql|zip))/i';

    /** Isi yang tidak boleh ikut dibaca maupun dicatat. */
    private const SECRET_FIELDS = ['password', 'password_confirmation', 'current_password', 'token', '_token'];

    public static function isBlocked(?string $ip): bool
    {
        return (bool) rescue(fn () => $ip && BlockedIp::active()->where('ip_address', $ip)->exists(), false, false);
    }

    public static function inspect(Request $request, int $status): void
    {
        $user = auth()->hasUser() ? auth()->user() : null;
        if ($found = self::findInjection($request)) {
            self::record('injection', $request, $user, $found);
        }
        if (preg_match(self::SCANNED_PATHS, $request->path())) {
            self::record('scanning', $request, $user, 'Mencari file atau halaman rahasia');
        } elseif ($status === 404 && RateLimiter::hit('not-found|'.$request->ip(), 60) === 30) {
            self::record('scanning', $request, $user, '30 halaman tidak ditemukan dalam satu menit');
        }
        if ($status === 403 && $user) {
            self::record('access_denied', $request, $user);
        }
    }

    public static function loginFailed(Request $request): void
    {
        rescue(function () use ($request) {
            $accounts = ActivityLog::where('action', 'auth.failed')->where('ip_address', $request->ip())->where('created_at', '>=', now()->subMinutes(10))->distinct()->count('description');
            if ($accounts >= 5) {
                self::record('password_spraying', $request, null, "{$accounts} akun dicoba dalam 10 menit");
            }
        });
    }

    public static function loginLocked(Request $request): void
    {
        self::record('brute_force', $request, User::firstWhere('email', (string) $request->input('email')), 'Login dikunci untuk '.Str::limit((string) $request->input('email'), 150));
    }

    /** Dipanggil sebelum login ini dicatat ke log aktivitas. */
    public static function loginSucceeded(Request $request, User $user): void
    {
        rescue(function () use ($request, $user) {
            $history = ActivityLog::where('subject_type', User::class)->where('subject_id', $user->id);
            $failed = (clone $history)->where('action', 'auth.failed')->where('created_at', '>=', now()->subMinutes(30))->count();
            if ($failed >= 5) {
                self::record('suspicious_login', $request, $user, "{$failed} kali gagal dalam 30 menit sebelum berhasil");
            }
            $logins = $history->where('action', 'auth.login');
            if ($user->hasRole('super_admin') && (clone $logins)->exists() && ! $logins->where('ip_address', $request->ip())->exists()) {
                self::record('new_location', $request, $user);
            }
        });
    }

    public static function record(string $type, Request $request, ?User $user = null, ?string $evidence = null): void
    {
        rescue(function () use ($type, $request, $user, $evidence) {
            $threat = SecurityThreat::unresolved()->where('type', $type)->where('ip_address', $request->ip())->where('user_id', $user?->id)->where('last_seen_at', '>=', now()->subDay())->first();
            $details = ['target' => Str::limit($request->method().' /'.ltrim($request->path(), '/'), 290), 'evidence' => $evidence ? Str::limit($evidence, 290) : null, 'user_agent' => Str::limit((string) $request->userAgent(), 290), 'last_seen_at' => now()];
            $severity = SecurityThreat::TYPES[$type][1];
            if (! $threat) {
                SecurityThreat::create($details + ['type' => $type, 'severity' => $severity, 'ip_address' => $request->ip(), 'user_id' => $user?->id, 'first_seen_at' => now()]);

                return;
            }
            $hits = $threat->hits + 1;
            // Kejadian yang terus berulang naik satu tingkat.
            $threat->update($details + ['hits' => $hits, 'severity' => $hits >= 10 ? ['low' => 'medium', 'medium' => 'high', 'high' => 'high'][$severity] : $severity]);
        });
    }

    /** Hanya nama isian dan potongan yang cocok yang dicatat, bukan seluruh isinya. */
    private static function findInjection(Request $request): ?string
    {
        $values = ['alamat' => rawurldecode($request->path())] + Arr::dot($request->except(self::SECRET_FIELDS));
        foreach ($values as $field => $value) {
            if (! is_string($value) || strlen($value) < 4) {
                continue;
            }
            foreach (self::INJECTION_PATTERNS as $kind => $pattern) {
                if (preg_match($pattern, substr($value, 0, 10000), $match)) {
                    return Str::limit("Pola {$kind} di {$field}: ".mb_scrub($match[0]), 200);
                }
            }
        }

        return null;
    }
}
