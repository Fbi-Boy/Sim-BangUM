<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Asset extends Model
{
    const STATUS_LABELS = [
        'available' => 'Tersedia',
        'loaned' => 'Dipinjam',
        'maintenance' => 'Perbaikan',
        'retired' => 'Dihapuskan',
    ];

    const CONDITION_LABELS = ['good' => 'Baik', 'minor_damage' => 'Rusak Ringan', 'major_damage' => 'Rusak Berat'];

    protected $fillable = ['asset_code', 'asset_category_id', 'name', 'brand', 'condition', 'status', 'qr_code_value', 'notes', 'created_by_user_id'];

    public function category()
    {
        return $this->belongsTo(AssetCategory::class, 'asset_category_id');
    }

    public function loans()
    {
        return $this->hasMany(AssetLoan::class);
    }

    public function bmd()
    {
        return $this->hasOne(BmdAsset::class);
    }

    public function activeLoan()
    {
        return $this->hasOne(AssetLoan::class)->where('status', 'issued');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function statusBadge(): string
    {
        return match ($this->status) {
            'available' => 'badge-success',
            'loaned' => 'badge-info',
            'maintenance' => 'badge-warning',
            default => 'badge-muted',
        };
    }

    public function conditionLabel(): string
    {
        return self::CONDITION_LABELS[$this->condition] ?? $this->condition;
    }

    public function conditionBadge(): string
    {
        return match ($this->condition) {
            'good' => 'badge-success',
            'minor_damage' => 'badge-warning',
            'major_damage' => 'badge-danger',
            default => 'badge-muted',
        };
    }
}
