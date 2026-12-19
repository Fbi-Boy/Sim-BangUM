<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockedIp extends Model
{
    /** Jam blokir => label. 0 berarti sampai dibuka. */
    const DURATIONS = [1 => '1 jam', 24 => '1 hari', 168 => '7 hari', 0 => 'Sampai dibuka'];

    protected $fillable = ['ip_address', 'reason', 'blocked_by', 'expires_at'];

    protected $casts = ['expires_at' => 'datetime'];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function blocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }
}
