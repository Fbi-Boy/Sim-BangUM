<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplyItem extends Model
{
    const STOCK_LABELS = ['safe' => 'Aman', 'low' => 'Stok Rendah', 'empty' => 'Habis', 'inactive' => 'Nonaktif'];

    protected $fillable = ['sku', 'supply_category_id', 'name', 'unit', 'minimum_stock', 'current_stock', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'minimum_stock' => 'float', 'current_stock' => 'float'];

    public function category()
    {
        return $this->belongsTo(SupplyCategory::class, 'supply_category_id');
    }

    public function transactions()
    {
        return $this->hasMany(StockTransaction::class);
    }

    public function scopeWithStockState($query, ?string $state)
    {
        return match ($state) {
            'inactive' => $query->where('is_active', false),
            'empty' => $query->where('is_active', true)->where('current_stock', '<=', 0),
            'low' => $query->where('is_active', true)->where('current_stock', '>', 0)->whereColumn('current_stock', '<=', 'minimum_stock'),
            'safe' => $query->where('is_active', true)->where('current_stock', '>', 0)->whereColumn('current_stock', '>', 'minimum_stock'),
            default => $query,
        };
    }

    public function stockState(): string
    {
        return match (true) {
            ! $this->is_active => 'inactive',
            $this->current_stock <= 0 => 'empty',
            $this->current_stock <= $this->minimum_stock => 'low',
            default => 'safe',
        };
    }

    public function stockBadge(): string
    {
        return ['safe' => 'badge-success', 'low' => 'badge-warning', 'empty' => 'badge-danger', 'inactive' => 'badge-muted'][$this->stockState()];
    }

    public static function formatQuantity(float $quantity): string
    {
        return rtrim(rtrim(number_format($quantity, 3, ',', '.'), '0'), ',');
    }
}
