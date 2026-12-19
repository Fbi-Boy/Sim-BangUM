<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VehicleAssignment extends Model
{
    protected $fillable = ['vehicle_request_id', 'vehicle_id', 'driver_user_id', 'assigned_by_user_id', 'planned_start_at', 'planned_end_at', 'actual_start_at', 'actual_end_at', 'odometer_start', 'odometer_end', 'return_notes', 'return_condition', 'decline_reason', 'status'];

    protected $casts = ['planned_start_at' => 'datetime', 'planned_end_at' => 'datetime', 'actual_start_at' => 'datetime', 'actual_end_at' => 'datetime'];

    const STATUS_LABELS = ['assigned' => ['Baru', 'info'], 'confirmed' => ['Dikonfirmasi', 'info'], 'departed' => ['Dalam Perjalanan', 'warning'], 'returned' => ['Selesai', 'success'], 'overdue' => ['Terlambat Kembali', 'danger'], 'declined' => ['Ditolak Pengemudi', 'danger'], 'cancelled' => ['Dibatalkan', 'danger']];

    /** Mobil belum kembali setelah jadwal selesai. Dihitung, tidak disimpan. */
    public function isOverdue(): bool
    {
        return $this->status === 'departed' && $this->planned_end_at->isPast();
    }

    /** Jarak tempuh, atau null bila perjalanan belum selesai. */
    public function distance(): ?float
    {
        return $this->odometer_end === null ? null : (float) $this->odometer_end - (float) $this->odometer_start;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->isOverdue() ? 'overdue' : $this->status][0] ?? ucfirst($this->status);
    }

    public function statusTone(): string
    {
        return self::STATUS_LABELS[$this->isOverdue() ? 'overdue' : $this->status][1] ?? 'muted';
    }

    /** Hanya tugas yang permohonannya sudah disetujui dan ditugaskan. */
    public function scopeReleased($q)
    {
        return $q->whereHas('request', fn ($r) => $r->whereIn('status', ['assigned', 'completed']));
    }

    public function request()
    {
        return $this->belongsTo(VehicleRequest::class, 'vehicle_request_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver()
    {
        return $this->belongsTo(User::class, 'driver_user_id');
    }

    public function assigner()
    {
        return $this->belongsTo(User::class, 'assigned_by_user_id');
    }

    public function expenses()
    {
        return $this->hasMany(VehicleExpense::class);
    }

    public function logs()
    {
        return $this->hasMany(VehicleUsageLog::class);
    }
}
