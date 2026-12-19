<?php

namespace App\Models;

use App\Models\Concerns\HasDocuments;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class VehicleRequest extends Model
{
    use HasDocuments;

    const STATUS_LABELS = [
        'submitted' => 'Menunggu Persetujuan',
        'approved' => 'Perlu Ditugaskan',
        'assigned' => 'Ditugaskan',
        'completed' => 'Selesai',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
    ];

    protected $fillable = ['request_number', 'requester_user_id', 'vehicle_id', 'purpose', 'destination', 'starts_at', 'ends_at', 'passenger_count', 'status', 'rejection_reason'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_user_id');
    }

    public function assignment(): HasOne
    {
        return $this->hasOne(VehicleAssignment::class)->latestOfMany();
    }

    /** Penugasan boleh dibuat, diganti, atau dibatalkan sampai mobil berangkat. */
    public function isAssignable(): bool
    {
        return $this->status === 'approved'
            || ($this->status === 'assigned' && in_array($this->assignment?->status, ['assigned', 'confirmed'], true));
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function statusBadge(): string
    {
        return match ($this->status) {
            'submitted', 'approved' => 'badge-warning',
            'assigned' => 'badge-info',
            'completed' => 'badge-success',
            'rejected', 'cancelled' => 'badge-danger',
            default => 'badge-muted',
        };
    }
}
