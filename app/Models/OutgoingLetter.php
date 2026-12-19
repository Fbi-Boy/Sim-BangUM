<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use App\Models\Concerns\HasDocuments;
use App\Models\Concerns\SearchesLetters;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class OutgoingLetter extends Model
{
    use Archivable, HasDocuments, SearchesLetters;

    const ARCHIVE_READY_STATUS = 'sent';

    const STATUS_LABELS = [
        'draft' => 'Draft',
        'submitted' => 'Menunggu Persetujuan',
        'returned' => 'Perlu Diperbaiki',
        'approved' => 'Disetujui, Belum Dikirim',
        'sent' => 'Terkirim',
    ];

    /** Status yang masih boleh diubah isinya oleh admin persuratan. */
    const EDITABLE_STATUSES = ['draft', 'returned'];

    protected $fillable = [
        'register_year', 'agenda_sequence', 'official_letter_number', 'letter_date',
        'subject', 'recipient_name', 'incoming_letter_id', 'body_summary', 'creating_unit_id', 'created_by_user_id',
        'submitted_at', 'reviewed_by_user_id', 'reviewed_at', 'review_note', 'sent_at', 'status',
    ];

    protected $casts = [
        'letter_date' => 'date',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'sent_at' => 'datetime',
    ];

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function reviewedBy()
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    /** Surat masuk yang dibalas. */
    public function incomingLetter()
    {
        return $this->belongsTo(IncomingLetter::class);
    }

    public function agendaNumber(): string
    {
        return $this->register_year.'/'.str_pad((string) $this->agenda_sequence, 4, '0', STR_PAD_LEFT);
    }

    public function isEditable(): bool
    {
        return in_array($this->status, self::EDITABLE_STATUSES, true);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? Str::headline($this->status);
    }

    public function statusBadge(): string
    {
        return match ($this->status) {
            'submitted' => 'badge-warning',
            'returned' => 'badge-danger',
            'approved' => 'badge-info',
            'sent' => 'badge-success',
            default => 'badge-muted',
        };
    }
}
