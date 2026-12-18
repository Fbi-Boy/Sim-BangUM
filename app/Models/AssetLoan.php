<?php

namespace App\Models;

use App\Models\Concerns\HasDocuments;
use Illuminate\Database\Eloquent\Model;

class AssetLoan extends Model
{
    use HasDocuments;

    protected $fillable = ['loan_number', 'asset_id', 'requester_user_id', 'starts_at', 'expected_return_at', 'purpose', 'status', 'returned_at'];

    protected $casts = ['starts_at' => 'datetime', 'expected_return_at' => 'datetime', 'returned_at' => 'datetime'];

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
}
