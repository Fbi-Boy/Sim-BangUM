<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    const TYPE_LABELS = ['meeting' => 'Ruang rapat', 'auditorium' => 'Aula', 'reception' => 'Ruang tamu', 'other' => 'Lainnya'];

    const STATUS_LABELS = ['active' => 'Bisa Dibooking', 'maintenance' => 'Perawatan', 'retired' => 'Tidak Dipakai Lagi'];

    protected $fillable = ['room_code', 'name', 'capacity', 'room_type', 'status', 'usage_notes', 'location', 'facilities'];

    public function bookings(): HasMany
    {
        return $this->hasMany(RoomBooking::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function statusBadge(): string
    {
        return ['active' => 'badge-success', 'maintenance' => 'badge-warning', 'retired' => 'badge-danger'][$this->status] ?? 'badge-muted';
    }
}
