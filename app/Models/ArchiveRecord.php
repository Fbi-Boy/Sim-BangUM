<?php

namespace App\Models;

use App\Models\Concerns\HasDocuments;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class ArchiveRecord extends Model
{
    use HasDocuments;

    /** "due" tidak disimpan: arsip aktif yang batas retensinya sudah lewat. */
    const STATUS_LABELS = [
        'active' => 'Aktif',
        'due' => 'Habis Masa Aktif',
        'permanent' => 'Permanen',
        'destroyed' => 'Dimusnahkan',
    ];

    /** @var array<string, class-string<Model>> */
    const SOURCES = ['incoming' => IncomingLetter::class, 'outgoing' => OutgoingLetter::class];

    protected $fillable = [
        'archive_code', 'archive_classification_id', 'title', 'description', 'source_type', 'source_id',
        'record_date', 'retention_until', 'archive_status', 'physical_location',
        'disposal_reference', 'disposed_at', 'disposed_by_user_id', 'registered_by_user_id',
    ];

    protected $casts = ['record_date' => 'date', 'retention_until' => 'date', 'disposed_at' => 'datetime'];

    public function classification()
    {
        return $this->belongsTo(ArchiveClassification::class, 'archive_classification_id');
    }

    public function registeredBy()
    {
        return $this->belongsTo(User::class, 'registered_by_user_id');
    }

    public function disposedBy()
    {
        return $this->belongsTo(User::class, 'disposed_by_user_id');
    }

    /** Surat asal, bila arsip berasal dari Persuratan. */
    public function source()
    {
        return $this->morphTo();
    }

    public static function nextCode(): string
    {
        $prefix = 'ARS-'.now()->year.'-';
        $last = self::where('archive_code', 'like', $prefix.'%')->latest('id')->value('archive_code');

        return $prefix.str_pad((string) ((int) substr((string) $last, strlen($prefix)) + 1), 4, '0', STR_PAD_LEFT);
    }

    /** Retensi dihitung dari tanggal dokumen, atau tanggal didaftarkan bila kosong. */
    public function refreshRetention(): void
    {
        $months = $this->classification()->value('retention_active_months');
        $start = Carbon::parse($this->record_date ?? $this->created_at ?? now());
        $this->retention_until = $months ? $start->addMonthsNoOverflow((int) $months) : null;
    }

    public function scopeWithStatus($query, ?string $status)
    {
        return match ($status) {
            'active' => $query->where('archive_status', 'active')
                ->where(fn ($q) => $q->whereNull('retention_until')->orWhereDate('retention_until', '>=', today())),
            'due' => $query->where('archive_status', 'active')->whereDate('retention_until', '<', today()),
            'permanent', 'destroyed' => $query->where('archive_status', $status),
            default => $query,
        };
    }

    public function isEditable(): bool
    {
        return $this->archive_status === 'active';
    }

    public function isDue(): bool
    {
        return $this->isEditable() && (bool) $this->retention_until?->lt(today());
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->isDue() ? 'due' : $this->archive_status] ?? $this->archive_status;
    }

    public function statusBadge(): string
    {
        return match ($this->isDue() ? 'due' : $this->archive_status) {
            'active' => 'badge-success',
            'due' => 'badge-warning',
            'permanent' => 'badge-info',
            'destroyed' => 'badge-danger',
            default => 'badge-muted',
        };
    }
}
