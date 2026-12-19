<?php

namespace App\Models;

use App\Models\Concerns\HasDocuments;
use Illuminate\Database\Eloquent\Model;

class AssetLoan extends Model
{
    use HasDocuments;

    /** "overdue" tidak disimpan: pinjaman yang belum kembali setelah batas waktunya. */
    const STATUS_LABELS = [
        'submitted' => 'Menunggu Persetujuan',
        'approved' => 'Siap Diserahkan',
        'issued' => 'Dipinjam',
        'overdue' => 'Terlambat',
        'returned' => 'Dikembalikan',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
    ];

    protected $fillable = [
        'loan_number', 'asset_id', 'requester_user_id', 'starts_at', 'expected_return_at', 'purpose', 'status',
        'issued_at', 'returned_at', 'return_condition', 'return_note',
    ];

    protected $casts = ['starts_at' => 'datetime', 'expected_return_at' => 'datetime', 'issued_at' => 'datetime', 'returned_at' => 'datetime'];

    /** Tabel peminjaman tidak menyimpan alasan, jadi diambil dari catatan keputusan terakhir. */
    public function getRejectionReasonAttribute(): ?string
    {
        return ApprovalLog::where('subject_type', self::class)->where('subject_id', $this->id)
            ->whereIn('decision', ['rejected', 'cancelled'])->latest('id')->value('note');
    }

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_user_id');
    }

    public function scopeWithStatus($query, ?string $status)
    {
        return match (true) {
            $status === 'overdue' => $query->where('status', 'issued')->where('expected_return_at', '<', now()),
            $status === 'issued' => $query->where('status', 'issued')->where('expected_return_at', '>=', now()),
            isset(self::STATUS_LABELS[$status]) => $query->where('status', $status),
            default => $query,
        };
    }

    public function isOverdue(): bool
    {
        return $this->status === 'issued' && $this->expected_return_at->isPast();
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->isOverdue() ? 'overdue' : $this->status] ?? $this->status;
    }

    public function statusBadge(): string
    {
        return match ($this->isOverdue() ? 'overdue' : $this->status) {
            'submitted' => 'badge-warning',
            'approved', 'issued' => 'badge-info',
            'returned' => 'badge-success',
            'overdue', 'rejected', 'cancelled' => 'badge-danger',
            default => 'badge-muted',
        };
    }
}
