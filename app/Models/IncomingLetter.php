<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use App\Models\Concerns\SearchesLetters;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class IncomingLetter extends Model
{
    use Archivable, SearchesLetters;

    const CONFIDENTIALITY_LABELS = ['internal' => 'Biasa', 'confidential' => 'Rahasia'];

    const URGENCY_LABELS = ['normal' => 'Biasa', 'urgent' => 'Segera', 'very_urgent' => 'Sangat Segera'];

    protected $fillable = [
        'register_year', 'agenda_sequence', 'external_letter_number', 'letter_date',
        'received_at', 'sender_name', 'sender_organization', 'subject', 'summary',
        'confidentiality', 'urgency', 'received_channel', 'recipient_unit_id',
        'registered_by_user_id', 'status', 'directed_to_user_id', 'forwarded_at', 'completed_at',
    ];

    protected $casts = [
        'letter_date' => 'date',
        'received_at' => 'datetime',
        'forwarded_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function recipientUnit()
    {
        return $this->belongsTo(OrganizationalUnit::class, 'recipient_unit_id');
    }

    public function registeredBy()
    {
        return $this->belongsTo(User::class, 'registered_by_user_id');
    }

    public function documents()
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    // Status surat
    const STATUS_REGISTERED = 'registered';            // baru dicatat admin

    const STATUS_AWAITING_DIRECTION = 'awaiting_direction'; // diteruskan ke Kabag, menunggu disposisi

    const STATUS_IN_PROCESS = 'in_process';            // sudah didisposisikan, sedang ditindaklanjuti

    const STATUS_COMPLETED = 'completed';              // disposisi teratas sudah disetujui

    const STATUS_ARCHIVED = 'archived';                // diserahkan ke petugas arsip

    const ARCHIVE_READY_STATUS = self::STATUS_ARCHIVED;

    const STATUS_LABELS = [
        'registered' => 'Baru Dicatat',
        'awaiting_direction' => 'Menunggu Disposisi Kabag',
        'in_process' => 'Sedang Ditindaklanjuti',
        'completed' => 'Selesai',
        'archived' => 'Diserahkan ke Arsip',
    ];

    public function agendaNumber(): string
    {
        return $this->register_year.'/'.str_pad((string) $this->agenda_sequence, 4, '0', STR_PAD_LEFT);
    }

    /** Data surat masih boleh diperbaiki admin persuratan. */
    public function isEditable(): bool
    {
        return ! in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_ARCHIVED], true);
    }

    /** Surat keluar yang membalas surat ini. */
    public function replies()
    {
        return $this->hasMany(OutgoingLetter::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? Str::headline($this->status);
    }

    public function statusBadge(): string
    {
        return match ($this->status) {
            'registered' => 'badge-warning',
            'awaiting_direction', 'in_process' => 'badge-info',
            'completed', 'archived' => 'badge-success',
            default => 'badge-muted',
        };
    }

    /** Surat yang menunggu disposisi pertama dari user ini. */
    public function scopeAwaitingDispositionBy($query, User $user)
    {
        return $query->where('status', self::STATUS_AWAITING_DIRECTION)
            ->when(! $user->hasRole('super_admin'), fn ($q) => $q->where(fn ($q) => $q
                ->where('directed_to_user_id', $user->id)
                ->orWhereNull('directed_to_user_id')));
    }

    public function directedTo()
    {
        return $this->belongsTo(User::class, 'directed_to_user_id');
    }

    public function topDispositions()
    {
        return $this->hasMany(LetterDisposition::class)->whereNull('parent_disposition_id');
    }

    /** Surat selesai jika punya disposisi teratas dan semuanya approved (yang dibatalkan diabaikan). */
    public function allTopDispositionsApproved(): bool
    {
        $top = $this->topDispositions()->where('status', '!=', LetterDisposition::STATUS_CANCELLED)->get();

        return $top->isNotEmpty() && $top->every(fn ($d) => in_array($d->status, LetterDisposition::DONE_STATUSES));
    }

    public function dispositions()
    {
        return $this->hasMany(LetterDisposition::class);
    }
}
