<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Jejak aktivitas. Hanya bisa ditambah, tidak bisa diubah atau dihapus lewat aplikasi. */
class ActivityLog extends Model
{
    /** Nama bagian => awalan kode aksi. */
    const MODULES = [
        'Login dan password' => ['auth'], 'Administrasi' => ['user', 'role', 'log'], 'Keamanan Siber' => ['security'], 'Persetujuan' => ['approval'], 'Persuratan' => ['letter'], 'Arsip' => ['archive'],
        'Inventaris' => ['asset', 'asset_loan', 'inventory_category', 'stock_request', 'supply_item'], 'BMD' => ['bmd'], 'Kendaraan' => ['vehicle', 'driver'],
        'Keuangan' => ['cash'], 'Fasilitas' => ['room'], 'Protokol' => ['event'], 'Perjalanan Dinas' => ['travel'],
    ];

    private const VERBS = [
        'login' => 'Masuk', 'logout' => 'Keluar', 'failed' => 'Login gagal', 'lockout' => 'Login dikunci', 'password-changed' => 'Mengganti password', 'password-reset' => 'Mereset password',
        'created' => 'Menambah', 'recorded' => 'Mencatat', 'stored' => 'Menambah berkas', 'updated' => 'Mengubah', 'corrected' => 'Mengoreksi', 'roles-updated' => 'Mengubah role', 'profile-updated' => 'Memperbarui profil',
        'deleted' => 'Menghapus', 'document-deleted' => 'Menghapus berkas', 'disposed' => 'Memusnahkan', 'archived' => 'Mengarsipkan', 'submitted' => 'Mengajukan', 'verified' => 'Memeriksa',
        'approved' => 'Menyetujui', 'rejected' => 'Menolak', 'declined' => 'Menolak', 'cancelled' => 'Membatalkan', 'returned' => 'Mengembalikan', 'report_returned' => 'Mengembalikan LPJ',
        'reported' => 'Mengirim laporan', 'settled' => 'Menerima LPJ', 'paid' => 'Membayar', 'issued' => 'Menyerahkan', 'confirmed' => 'Menerima tugas', 'departed' => 'Berangkat',
        'completed' => 'Menyelesaikan', 'forwarded' => 'Meneruskan', 'sent' => 'Mengirim', 'prepared' => 'Menyiapkan', 'moved' => 'Memindahkan', 'reopened' => 'Membuka kembali',
        'stock' => 'Mengubah stok', 'deactivated' => 'Menonaktifkan akun', 'activated' => 'Mengaktifkan akun', 'exported' => 'Mengunduh log', 'incident' => 'Menetapkan insiden', 'handled' => 'Menutup kejadian', 'false_alarm' => 'Menandai bukan ancaman', 'blocked' => 'Memblokir IP', 'unblocked' => 'Membuka blokir IP', 'data' => 'Data contoh',
    ];

    public $timestamps = false;

    protected $fillable = ['actor_user_id', 'action', 'subject_type', 'subject_id', 'old_values', 'new_values', 'description', 'ip_address', 'user_agent', 'created_at'];

    protected $casts = ['old_values' => 'array', 'new_values' => 'array', 'created_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /** @param  array<string, ?string>  $filters  module, q, from, to */
    public function scopeFiltered(Builder $query, array $filters): Builder
    {
        $prefixes = self::MODULES[$filters['module'] ?? ''] ?? [];
        $term = trim((string) ($filters['q'] ?? ''));

        return $query
            ->when($prefixes, fn ($q) => $q->where(function ($q) use ($prefixes) {
                foreach ($prefixes as $prefix) {
                    $q->orWhere('action', 'like', $prefix.'.%');
                }
            }))
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('description', 'like', "%{$term}%")->orWhere('ip_address', 'like', "{$term}%")
                ->orWhereHas('actor', fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"))))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('created_at', '>=', $from.' 00:00:00'))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('created_at', '<=', $to.' 23:59:59'));
    }

    public function moduleLabel(): string
    {
        $prefix = Str::before($this->action, '.');

        return collect(self::MODULES)->search(fn ($prefixes) => in_array($prefix, $prefixes, true)) ?: 'Sistem';
    }

    public function verb(): string
    {
        $verb = Str::afterLast($this->action, '.');

        return self::VERBS[$verb] ?? Str::headline($verb);
    }

    public function isWarning(): bool
    {
        return in_array($this->action, ['auth.failed', 'auth.lockout'], true);
    }

    public function actorName(): string
    {
        return $this->actor?->name ?? ($this->isWarning() ? 'Belum masuk' : 'Sistem');
    }

    /** @return array<string, array{string, string}> nama kolom => [sebelum, sesudah] */
    public function changes(): array
    {
        $text = fn ($value) => is_array($value) ? (implode(', ', array_map(fn ($item) => is_scalar($item) ? (string) $item : json_encode($item), $value)) ?: '-') : (string) ($value ?? '-');
        $keys = array_keys(($this->old_values ?? []) + ($this->new_values ?? []));

        return collect($keys)->mapWithKeys(fn ($key) => [$key => [$text($this->old_values[$key] ?? null), $text($this->new_values[$key] ?? null)]])->filter(fn ($pair) => $pair[0] !== $pair[1])->all();
    }
}
