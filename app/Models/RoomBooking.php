<?php

namespace App\Models;

use App\Models\Concerns\HasDocuments;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomBooking extends Model
{
    use HasDocuments;

    const STATUS_LABELS = [
        'submitted' => 'Menunggu Persetujuan',
        'approved' => 'Perlu Disiapkan',
        'ready' => 'Siap Dipakai',
        'completed' => 'Selesai',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
    ];

    /** "check" bukan status tersimpan: jadwalnya sudah lewat tetapi ruangan belum diperiksa. */
    const FILTER_LABELS = ['check' => 'Perlu Diperiksa'] + self::STATUS_LABELS;

    /** Booking yang sudah memegang jadwal ruangan. */
    const HOLDING_STATUSES = ['approved', 'ready'];

    protected $fillable = [
        'booking_number', 'room_id', 'requester_user_id', 'purpose', 'attendee_count', 'starts_at', 'ends_at', 'status', 'rejection_reason', 'needs',
        'approved_by', 'approved_at', 'prepared_by_user_id', 'prepared_at', 'completed_by_user_id', 'completed_at', 'return_condition', 'completion_notes', 'move_note',
    ];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'approved_at' => 'datetime', 'prepared_at' => 'datetime', 'completed_at' => 'datetime'];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public static function nextNumber(): string
    {
        return sprintf('RB-%d-%04d', now()->year, self::whereYear('created_at', now()->year)->lockForUpdate()->count() + 1);
    }

    public function scopeHolding(Builder $query): Builder
    {
        return $query->whereIn('status', self::HOLDING_STATUSES);
    }

    public function scopeOverlapping(Builder $query, CarbonInterface $start, CarbonInterface $end): Builder
    {
        return $query->where('starts_at', '<', $end)->where('ends_at', '>', $start);
    }

    public function scopeWithStatus(Builder $query, ?string $status): Builder
    {
        return match (true) {
            $status === 'check' => $query->holding()->where('ends_at', '<=', now()),
            $status === 'approved', $status === 'ready' => $query->where('status', $status)->where('ends_at', '>', now()),
            isset(self::STATUS_LABELS[$status]) => $query->where('status', $status),
            default => $query,
        };
    }

    /** Booking lain yang sudah memegang ruangan ini pada jadwal yang sama. */
    public function conflict(?int $roomId = null): ?self
    {
        return self::where('room_id', $roomId ?? $this->room_id)->whereKeyNot($this->id)->holding()->overlapping($this->starts_at, $this->ends_at)->first();
    }

    public function isHolding(): bool
    {
        return in_array($this->status, self::HOLDING_STATUSES, true);
    }

    public function needsCheck(): bool
    {
        return $this->isHolding() && $this->ends_at->isPast();
    }

    /** Pemohon boleh membatalkan sendiri selama jadwalnya belum mulai. */
    public function canBeCancelledByRequester(): bool
    {
        return ($this->status === 'submitted' || $this->isHolding()) && $this->starts_at->isFuture();
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->needsCheck() => self::FILTER_LABELS['check'],
            $this->status === 'ready' && $this->starts_at->isPast() => 'Sedang Dipakai',
            $this->status === 'submitted' && $this->ends_at->isPast() => 'Terlewat',
            default => self::STATUS_LABELS[$this->status] ?? $this->status,
        };
    }

    public function statusBadge(): string
    {
        return match (true) {
            $this->needsCheck() => 'badge-danger',
            default => ['submitted' => 'badge-warning', 'approved' => 'badge-info', 'ready' => 'badge-success', 'completed' => 'badge-muted', 'rejected' => 'badge-danger', 'cancelled' => 'badge-danger'][$this->status] ?? 'badge-muted',
        };
    }

    public function schedule(): string
    {
        return $this->starts_at->format('d-m-Y H:i').' s/d '.$this->ends_at->format($this->starts_at->isSameDay($this->ends_at) ? 'H:i' : 'd-m-Y H:i');
    }
}
