<?php

namespace App\Support;

use App\Models\User;

/** Pemeriksaan pengaturan keamanan aplikasi yang sedang berjalan. */
class SecurityPosture
{
    /** @return list<array{label: string, ok: bool, advice: string}> */
    public static function checks(): array
    {
        $superAdmins = User::whereNull('deactivated_at')->whereHas('roles', fn ($q) => $q->where('code', 'super_admin'))->count();
        $idle = User::withStatus('active')->where('created_at', '<', now()->subDays(90))->where(fn ($q) => $q->whereNull('last_login_at')->orWhere('last_login_at', '<', now()->subDays(90)))->count();
        $check = fn (string $label, bool $ok, string $advice) => compact('label', 'ok', 'advice');

        return [
            $check('Pesan error teknis disembunyikan', ! config('app.debug'), 'Di server, isi APP_DEBUG=false supaya isi kode tidak terlihat orang lain.'),
            $check('Alamat memakai HTTPS', str_starts_with((string) config('app.url'), 'https://'), 'Pasang sertifikat SSL dan isi APP_URL dengan https.'),
            $check('Cookie hanya dikirim lewat HTTPS', (bool) config('session.secure'), 'Setelah HTTPS aktif, isi SESSION_SECURE_COOKIE=true.'),
            $check('Isi sesi dienkripsi', (bool) config('session.encrypt'), 'Isi SESSION_ENCRYPT=true.'),
            $check('Password punya masa berlaku', (int) config('auth.password_max_days') > 0, 'Isi AUTH_PASSWORD_MAX_DAYS, misalnya 180.'),
            $check('Email reset password terkirim', ! in_array(config('mail.default'), ['log', 'array'], true), 'Email masih ditulis ke file log. Isi pengaturan MAIL_ dengan server email.'),
            $check('Jumlah Super Admin dibatasi', $superAdmins <= 3, "Ada {$superAdmins} Super Admin. Cukup 2 atau 3 orang."),
            $check('Tidak ada akun menganggur', $idle === 0, "Ada {$idle} akun tidak dipakai lebih dari 90 hari. Nonaktifkan yang tidak perlu."),
        ];
    }
}
