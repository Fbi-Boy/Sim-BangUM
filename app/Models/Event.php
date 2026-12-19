<?php

namespace App\Models;

use App\Models\Concerns\HasDocuments;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    use HasDocuments;

    const TYPE_LABELS = ['upacara' => 'Upacara bendera', 'rapat' => 'Rapat', 'kunjungan' => 'Kunjungan tamu dinas', 'lainnya' => 'Acara resmi lain'];

    const STATUS_LABELS = ['submitted' => 'Menunggu Persetujuan', 'approved' => 'Persiapan', 'completed' => 'Selesai', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'];

    /** "report" bukan status tersimpan: acaranya sudah lewat tetapi laporannya belum diisi. */
    const FILTER_LABELS = ['report' => 'Perlu Laporan'] + self::STATUS_LABELS;

    protected $fillable = [
        'event_number', 'title', 'event_type', 'coordinator_user_id', 'starts_at', 'ends_at', 'location', 'description', 'status',
        'basis', 'leader', 'dress_code', 'attendee_count', 'needs', 'room_id', 'room_booking_id',
        'approved_by', 'approved_at', 'rejection_reason', 'actual_attendees', 'report_notes', 'completed_at',
    ];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'approved_at' => 'datetime', 'completed_at' => 'datetime'];

    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coordinator_user_id');
    }

    /** Pembuat kegiatan diperlakukan sebagai pemohon di Inbox Persetujuan. */
    public function requester(): BelongsTo
    {
        return $this->coordinator();
    }

    protected function requesterUserId(): Attribute
    {
        return Attribute::get(fn () => $this->coordinator_user_id);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function roomBooking(): BelongsTo
    {
        return $this->belongsTo(RoomBooking::class);
    }

    public function agendas(): HasMany
    {
        return $this->hasMany(EventAgenda::class)->orderBy('starts_at')->orderBy('sequence_number');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(EventTask::class)->orderBy('due_at')->orderBy('id');
    }

    public function guests(): HasMany
    {
        return $this->hasMany(EventGuest::class)->orderBy('seating_rank')->orderBy('id');
    }

    public function scopeWithStatus(Builder $query, ?string $status): Builder
    {
        return match (true) {
            $status === 'report' => $query->where('status', 'approved')->where('ends_at', '<=', now()),
            $status === 'approved' => $query->where('status', 'approved')->where('ends_at', '>', now()),
            isset(self::STATUS_LABELS[$status]) => $query->where('status', $status),
            default => $query,
        };
    }

    public function needsReport(): bool
    {
        return $this->status === 'approved' && $this->ends_at->isPast();
    }

    /** Data pokok bisa diubah sebelum acara dimulai. */
    public function isEditable(): bool
    {
        return in_array($this->status, ['submitted', 'rejected'], true) || ($this->status === 'approved' && $this->starts_at->isFuture());
    }

    /** Susunan acara, tamu, dan petugas bisa diatur sampai kegiatan selesai. */
    public function isPlannable(): bool
    {
        return in_array($this->status, ['submitted', 'approved'], true);
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->needsReport() => self::FILTER_LABELS['report'],
            $this->status === 'approved' && $this->starts_at->isPast() => 'Sedang Berlangsung',
            default => self::STATUS_LABELS[$this->status] ?? $this->status,
        };
    }

    public function statusBadge(): string
    {
        return $this->needsReport()
            ? 'badge-danger'
            : (['submitted' => 'badge-warning', 'approved' => 'badge-info', 'completed' => 'badge-success', 'rejected' => 'badge-danger', 'cancelled' => 'badge-danger'][$this->status] ?? 'badge-muted');
    }

    public function schedule(): string
    {
        return $this->starts_at->format('d-m-Y H:i').' s/d '.$this->ends_at->format($this->starts_at->isSameDay($this->ends_at) ? 'H:i' : 'd-m-Y H:i');
    }

    /** Mengikuti ruangan terbaru bila admin fasilitas memindahkannya. */
    public function place(): string
    {
        return $this->roomBooking?->room?->name ?? $this->room?->name ?? $this->location ?? '-';
    }

    /** Alasan ruangan kegiatan ini tidak jadi bisa dipakai. */
    public function roomProblem(): ?string
    {
        return $this->status === 'approved' && $this->roomBooking?->status === 'cancelled'
            ? 'Ruangan dibatalkan: '.$this->roomBooking->rejection_reason.'. Ubah data kegiatan untuk memilih tempat lain.'
            : null;
    }

    /** Kegiatan yang disetujui langsung memegang ruangannya, lalu masuk daftar persiapan admin fasilitas. */
    public function reserveRoom(User $official): void
    {
        if (! $this->room_id) {
            return;
        }
        $booking = RoomBooking::create([
            'booking_number' => RoomBooking::nextNumber(), 'room_id' => $this->room_id, 'requester_user_id' => $this->coordinator_user_id,
            'purpose' => mb_substr('Kegiatan: '.$this->title, 0, 250), 'needs' => $this->needs, 'attendee_count' => $this->attendee_count ?? 1,
            'starts_at' => $this->starts_at, 'ends_at' => $this->ends_at, 'status' => 'approved', 'approved_by' => $official->id, 'approved_at' => now(),
        ]);
        $this->update(['room_booking_id' => $booking->id]);
    }

    public function releaseRoom(string $reason): void
    {
        if ($this->roomBooking?->isHolding() && $this->roomBooking->starts_at->isFuture()) {
            $this->roomBooking->update(['status' => 'cancelled', 'rejection_reason' => $reason]);
        }
        $this->update(['room_booking_id' => null]);
        $this->unsetRelation('roomBooking');
    }
}
