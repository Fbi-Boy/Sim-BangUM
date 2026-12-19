<?php

namespace Database\Seeders;

use App\Models\BlockedIp;
use App\Models\SecurityThreat;
use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Seeder;

/**
 * Menu Keamanan Siber: kejadian mencurigakan dengan semua jenis, risiko, dan status, serta alamat IP yang diblokir.
 * Alamat IP-nya dari rentang khusus dokumentasi (RFC 5737), jadi tidak ada komputer sungguhan yang ikut terblokir.
 */
class KeamananSeeder extends Seeder
{
    use SeedsDemoData;

    private const AGENTS = ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0', 'Mozilla/5.0 (X11; Linux x86_64) Firefox/133.0', 'curl/8.9.1', 'python-requests/2.32'];

    /** [jenis, role pengguna atau null, halaman, bukti, jumlah, status]. */
    private const THREATS = [
        ['injection', null, 'GET /login', 'Pola SQL di alamat', 4, 'open'],
        ['password_spraying', null, 'POST /login', '12 akun berbeda dicoba dalam 10 menit', 12, 'open'],
        ['brute_force', 'pegawai', 'POST /login', 'Login dikunci untuk akun pegawai', 3, 'open'],
        ['scanning', null, 'GET /wp-admin', 'Mencari file atau halaman rahasia', 18, 'open'],
        ['access_denied', 'pegawai', 'GET /admin/users', null, 2, 'open'],
        ['suspicious_login', 'admin_persuratan', 'POST /login', '6 kali gagal dalam 30 menit sebelum berhasil', 1, 'incident'],
        ['injection', null, 'GET /admin/persuratan/incoming-letters', 'Pola skrip di q', 7, 'incident'],
        ['access_denied', 'pengemudi', 'GET /admin/roles', null, 3, 'false_alarm'],
        ['new_location', 'super_admin', 'POST /login', null, 1, 'handled'],
        ['brute_force', 'kasubbag', 'POST /login', 'Login dikunci untuk akun kasubbag', 2, 'handled'],
        ['scanning', null, 'GET /.env', 'Mencari file atau halaman rahasia', 25, 'handled'],
        ['password_spraying', null, 'POST /login', '9 akun berbeda dicoba dalam 10 menit', 9, 'handled'],
        ['injection', 'pegawai', 'GET /admin/inventaris/assets', 'Pola SQL di q', 1, 'false_alarm'],
        ['access_denied', 'petugas_arsip', 'GET /admin/keuangan/cash-requests', null, 1, 'handled'],
        ['scanning', null, 'GET /phpmyadmin', '30 halaman tidak ditemukan dalam satu menit', 31, 'handled'],
        ['suspicious_login', 'bendahara', 'POST /login', '5 kali gagal dalam 30 menit sebelum berhasil', 1, 'handled'],
        ['brute_force', 'auditor', 'POST /login', 'Login dikunci untuk akun auditor', 1, 'false_alarm'],
        ['new_location', 'super_admin', 'POST /login', null, 1, 'false_alarm'],
    ];

    /** Catatan penanganan menurut status. */
    private const NOTES = [
        'incident' => 'Alamat IP diblokir dan password akun terkait sudah direset. Data masih diperiksa.',
        'handled' => 'Sudah dikonfirmasi ke pemilik akun dan alamat IP dipantau seminggu.',
        'false_alarm' => 'Pengguna salah ketik atau salah membuka menu.',
    ];

    public function run(): void
    {
        if ($this->skipInProduction()) {
            return;
        }
        foreach (self::THREATS as $i => [$type, $role, $target, $evidence, $hits, $status]) {
            $last = now()->subHours(5 + $i * 37);
            $severity = SecurityThreat::TYPES[$type][1];
            $isHandled = $status !== 'open';
            $this->createOnce(SecurityThreat::class, ['type' => $type, 'ip_address' => $this->ip($i)], [
                // Kejadian yang terus berulang naik satu tingkat, sama seperti ThreatDetector.
                'severity' => $hits >= 10 ? ['low' => 'medium', 'medium' => 'high', 'high' => 'high'][$severity] : $severity,
                'status' => $status, 'user_id' => $role ? $this->person($role, $i)->id : null, 'target' => $target, 'evidence' => $evidence, 'user_agent' => self::AGENTS[$i % 4], 'hits' => $hits,
                'first_seen_at' => $last->copy()->subMinutes($hits * 3), 'last_seen_at' => $last,
                'impact' => $status === 'incident' ? 'Satu akun sempat berisiko. Tidak ditemukan data yang berubah.' : null, 'handling_note' => self::NOTES[$status] ?? null,
                'handled_by' => $isHandled ? $this->person('super_admin', $i)->id : null, 'handled_at' => $isHandled ? $last->copy()->addHours(3) : null,
            ], $last);
        }

        foreach ([1 => ['Menebak password ke banyak akun', 168], 3 => ['Memindai halaman rahasia', null], 6 => ['Percobaan injeksi berulang', null], 10 => ['Memindai halaman rahasia', 24]] as $i => [$reason, $hours]) {
            $this->createOnce(BlockedIp::class, ['ip_address' => $this->ip($i)], ['reason' => $reason, 'blocked_by' => $this->person('super_admin', $i)->id, 'expires_at' => $hours ? now()->addHours($hours) : null], now()->subHours(4));
        }
        $this->command?->info('Keamanan Siber: '.SecurityThreat::count().' kejadian, '.BlockedIp::count().' IP diblokir.');
    }

    private function ip(int $i): string
    {
        return ['203.0.113.', '198.51.100.', '192.0.2.'][$i % 3].(20 + $i * 7);
    }
}
