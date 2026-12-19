<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArchiveClassification extends Model
{
    /** Nasib arsip setelah masa aktifnya habis. */
    const FINAL_LABELS = ['permanent' => 'Disimpan Permanen', 'destroyed' => 'Dimusnahkan'];

    protected $fillable = ['code', 'name', 'description', 'retention_active_months', 'final_disposition', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function records()
    {
        return $this->hasMany(ArchiveRecord::class);
    }

    public function finalLabel(): string
    {
        return self::FINAL_LABELS[$this->final_disposition] ?? 'Belum ditetapkan';
    }
}
