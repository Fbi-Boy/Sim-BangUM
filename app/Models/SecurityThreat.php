<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Kejadian mencurigakan. Kejadian sejenis dari alamat yang sama digabung selama belum ditangani. */
class SecurityThreat extends Model
{
    /** jenis => [nama, risiko awal, langkah penanganan] */
    const TYPES = [
        'injection' => ['Percobaan injeksi', 'high', 'Periksa apakah pengirimnya pengguna biasa yang salah ketik. Kalau bukan, blokir alamat IP-nya dan cek data di halaman yang dituju.'],
        'password_spraying' => ['Tebak password ke banyak akun', 'high', 'Blokir alamat IP-nya, lalu reset password akun yang sempat berhasil masuk dari alamat itu.'],
        'suspicious_login' => ['Berhasil masuk setelah banyak gagal', 'high', 'Hubungi pemilik akun. Kalau bukan dia yang masuk, reset password atau nonaktifkan akunnya.'],
        'brute_force' => ['Tebak password satu akun', 'medium', 'Tanyakan ke pemilik akun apakah lupa password. Kalau bukan, blokir alamat IP-nya.'],
        'scanning' => ['Pemindaian celah', 'medium', 'Biasanya robot otomatis. Blokir alamat IP-nya kalau berulang.'],
        'access_denied' => ['Membuka halaman tanpa hak', 'low', 'Cek role pengguna. Kalau memang perlu, beri role yang sesuai. Kalau tidak, ingatkan.'],
        'new_location' => ['Super Admin masuk dari alamat baru', 'low', 'Pastikan ke pemilik akun bahwa memang dia yang masuk.'],
    ];

    const SEVERITIES = ['high' => 'Tinggi', 'medium' => 'Sedang', 'low' => 'Rendah'];

    const STATUSES = ['open' => 'Perlu diperiksa', 'incident' => 'Insiden ditangani', 'handled' => 'Selesai', 'false_alarm' => 'Bukan ancaman'];

    const UNRESOLVED = ['open', 'incident'];

    protected $guarded = ['id'];

    protected $casts = ['first_seen_at' => 'datetime', 'last_seen_at' => 'datetime', 'handled_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function scopeUnresolved(Builder $query): Builder
    {
        return $query->whereIn('status', self::UNRESOLVED);
    }

    public function label(): string
    {
        return self::TYPES[$this->type][0] ?? $this->type;
    }

    public function advice(): string
    {
        return self::TYPES[$this->type][2] ?? '';
    }

    public function isResolved(): bool
    {
        return ! in_array($this->status, self::UNRESOLVED, true);
    }
}
