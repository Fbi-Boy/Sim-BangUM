<?php

namespace App\Models;

use App\Support\DispositionHierarchy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class LetterDisposition extends Model
{
    protected $fillable = [
        'parent_disposition_id', 'incoming_letter_id', 'from_user_id', 'to_user_id', 'to_unit_id',
        'instruction', 'priority', 'due_at', 'status', 'submitted_at', 'reviewed_at', 'reviewed_by',
    ];

    protected $casts = [
        'due_at' => 'datetime',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    // Status
    const STATUS_ASSIGNED = 'assigned';

    const STATUS_ACCEPTED = 'accepted';

    const STATUS_IN_PROGRESS = 'in_progress';

    const STATUS_DELEGATED = 'delegated';   // diteruskan ke bawahan, menunggu hasil disposisi anak

    const STATUS_SUBMITTED = 'submitted';

    const STATUS_RETURNED = 'returned';

    const STATUS_APPROVED = 'approved';

    const STATUS_CANCELLED = 'cancelled';

    // Statuses yang dianggap "aktif" (tampil di Disposisi Saya)
    const ACTIVE_STATUSES = ['assigned', 'accepted', 'in_progress', 'returned', 'delegated'];

    // Status yang masih bisa dikerjakan sendiri oleh penerima
    const WORKABLE_STATUSES = ['assigned', 'accepted', 'in_progress', 'returned'];

    // Status yang masih boleh diteruskan ke bawahan
    const FORWARDABLE_STATUSES = ['assigned', 'accepted', 'in_progress', 'returned', 'delegated'];

    const SUBMITTED_STATUSES = ['submitted'];

    const CLOSED_STATUSES = ['approved', 'cancelled', 'completed'];

    // 'completed' hanya ada di data lama, sebelum alur review berlaku
    const DONE_STATUSES = ['approved', 'completed'];

    const STATUS_LABELS = [
        'assigned' => 'Baru',
        'accepted' => 'Diterima',
        'in_progress' => 'Dikerjakan',
        'delegated' => 'Diteruskan',
        'submitted' => 'Menunggu Review',
        'returned' => 'Dikembalikan',
        'approved' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'completed' => 'Selesai',
    ];

    public function incomingLetter()
    {
        return $this->belongsTo(IncomingLetter::class);
    }

    public function fromUser()
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function toUser()
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    public function toUnit()
    {
        return $this->belongsTo(OrganizationalUnit::class, 'to_unit_id');
    }

    public function updates()
    {
        return $this->hasMany(LetterDispositionUpdate::class)->latest();
    }

    public function parent()
    {
        return $this->belongsTo(LetterDisposition::class, 'parent_disposition_id');
    }

    public function children()
    {
        return $this->hasMany(LetterDisposition::class, 'parent_disposition_id');
    }

    // Scopes
    public function scopeActive($q)
    {
        return $q->whereIn('status', self::ACTIVE_STATUSES);
    }

    public function scopeSubmitted($q)
    {
        return $q->whereIn('status', self::SUBMITTED_STATUSES);
    }

    public function scopeNotClosed($q)
    {
        return $q->whereNotIn('status', self::CLOSED_STATUSES);
    }

    public function scopeForUser($q, $userId)
    {
        return $q->where('to_user_id', $userId);
    }

    public function scopeFromUser($q, $userId)
    {
        return $q->where('from_user_id', $userId);
    }

    public function scopeTopLevel($q)
    {
        return $q->whereNull('parent_disposition_id');
    }

    public function scopeOverdue($q)
    {
        return $q->notClosed()->whereNotNull('due_at')->where('due_at', '<', now()->startOfDay());
    }

    // Helpers
    public function isClosed()
    {
        return in_array($this->status, self::CLOSED_STATUSES);
    }

    public function isSubmitted()
    {
        return $this->status === self::STATUS_SUBMITTED;
    }

    public function isActive()
    {
        return in_array($this->status, self::ACTIVE_STATUSES);
    }

    public function isWorkable()
    {
        return in_array($this->status, self::WORKABLE_STATUSES);
    }

    public function isForwardable()
    {
        return in_array($this->status, self::FORWARDABLE_STATUSES);
    }

    public function isOverdue()
    {
        return ! $this->isClosed() && $this->due_at && $this->due_at->lt(now()->startOfDay());
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? Str::headline($this->status);
    }

    public function statusTone(): string
    {
        return self::toneFor($this->status);
    }

    public static function toneFor(string $status): string
    {
        return match ($status) {
            'approved', 'completed' => 'success',
            'returned' => 'danger',
            'in_progress' => 'warning',
            'cancelled' => 'muted',
            default => 'info',
        };
    }

    /** Hanya pemberi disposisi atau super admin, selama belum selesai. */
    public function canBeCancelledBy(User $user): bool
    {
        return ! $this->isClosed()
            && (((int) $this->from_user_id === (int) $user->id && DispositionHierarchy::canDispose($user)) || $user->hasRole('super_admin'));
    }

    /** Hasil boleh dilihat pengirim/penerima disposisi ini dan atasan di jenjang atasnya. */
    public function isVisibleTo(User $user): bool
    {
        for ($disposition = $this; $disposition; $disposition = $disposition->parent) {
            if (in_array((int) $user->id, [(int) $disposition->from_user_id, (int) $disposition->to_user_id], true)) {
                return true;
            }
        }

        return $user->hasAnyRole(['super_admin', 'admin_persuratan', 'auditor']);
    }

    /** Disposisi anak yang belum selesai (bukan approved/cancelled). */
    public function hasOpenChildren(): bool
    {
        return $this->children()->whereNotIn('status', self::CLOSED_STATUSES)->exists();
    }

    /** True jika punya anak dan semua anak (selain yang dibatalkan) sudah approved. */
    public function allChildrenApproved(): bool
    {
        $children = $this->children()->where('status', '!=', self::STATUS_CANCELLED)->get();

        return $children->isNotEmpty() && $children->every(fn ($c) => $c->status === self::STATUS_APPROVED);
    }
}
