<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu baris KIBAR: setiap kejadian pada BMD beserta dokumen sumbernya (Permendagri 47/2021 Pasal 6 dan 46). */
class BmdTransaction extends Model
{
    const TYPE_LABELS = [
        'acquisition' => 'Perolehan',
        'placement' => 'Penggunaan / Penempatan',
        'condition' => 'Perubahan Kondisi',
        'capital' => 'Penambahan Masa / Kapasitas Manfaat',
        'maintenance' => 'Pemeliharaan Rutin',
        'utilization' => 'Pemanfaatan',
        'inventory' => 'Inventarisasi',
        'correction' => 'Koreksi',
        'reclassification' => 'Reklasifikasi',
        'deletion' => 'Penghapusan',
    ];

    protected $fillable = ['bmd_asset_id', 'type', 'group_code', 'transaction_date', 'document_number', 'description', 'cost', 'value_change', 'quantity_change', 'user_id'];

    protected $casts = ['transaction_date' => 'date', 'cost' => 'float', 'value_change' => 'float'];

    public function asset()
    {
        return $this->belongsTo(BmdAsset::class, 'bmd_asset_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
