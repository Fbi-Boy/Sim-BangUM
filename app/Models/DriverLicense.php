<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverLicense extends Model
{
    const TYPES = ['A', 'A Umum', 'B1', 'B1 Umum', 'B2', 'B2 Umum', 'C'];

    protected $fillable = ['user_id', 'license_type', 'license_number', 'expires_on'];

    protected $casts = ['expires_on' => 'date'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
