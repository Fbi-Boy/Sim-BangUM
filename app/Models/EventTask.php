<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventTask extends Model
{
    const PRIORITY_LABELS = ['normal' => 'Biasa', 'high' => 'Penting', 'urgent' => 'Mendesak', 'low' => 'Rendah'];

    protected $fillable = ['event_id', 'task_title', 'description', 'assigned_to_user_id', 'due_at', 'priority', 'status', 'completed_at', 'completed_by_user_id', 'result_notes'];

    protected $casts = ['due_at' => 'datetime', 'completed_at' => 'datetime'];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    /** Tugas dari kegiatan yang sudah disetujui atau selesai. Sebelum itu petugas belum perlu bekerja. */
    public function scopeReleasedTo(Builder $query, User $user): Builder
    {
        return $query->where('assigned_to_user_id', $user->id)->whereHas('event', fn ($q) => $q->whereIn('status', ['approved', 'completed']));
    }

    public function isLate(): bool
    {
        return $this->status !== 'completed' && (bool) $this->due_at?->isPast();
    }

    public function complete(User $user, ?string $notes): void
    {
        $this->update(['status' => 'completed', 'completed_at' => now(), 'completed_by_user_id' => $user->id, 'result_notes' => $notes]);
    }
}
