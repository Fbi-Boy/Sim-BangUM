<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockTransaction extends Model
{
    const TYPE_LABELS = [
        'opening' => 'Stok Awal',
        'in' => 'Barang Masuk',
        'out' => 'Dikeluarkan',
        'adjustment' => 'Penyesuaian',
    ];

    protected $fillable = ['supply_item_id', 'stock_request_id', 'type', 'quantity', 'balance_after', 'note', 'user_id'];

    protected $casts = ['quantity' => 'float', 'balance_after' => 'float'];

    public function stockRequest()
    {
        return $this->belongsTo(StockRequest::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
