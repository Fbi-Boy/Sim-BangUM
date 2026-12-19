<?php

namespace App\Support;

use App\Models\StockRequest;
use App\Models\SupplyItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Satu-satunya jalan mengubah stok ATK, supaya setiap perubahan tercatat di kartu stok. */
class StockLedger
{
    /** Tambah (positif) atau kurangi (negatif) stok. */
    public static function move(int $itemId, string $type, float $quantity, User $user, ?string $note = null, ?StockRequest $request = null): void
    {
        DB::transaction(function () use ($itemId, $type, $quantity, $user, $note, $request) {
            $item = SupplyItem::lockForUpdate()->findOrFail($itemId);
            self::record($item, $type, $quantity, $user, $note, $request);
        });
    }

    /** Samakan stok dengan hasil hitung fisik. */
    public static function adjustTo(int $itemId, float $counted, User $user, string $note): void
    {
        DB::transaction(function () use ($itemId, $counted, $user, $note) {
            $item = SupplyItem::lockForUpdate()->findOrFail($itemId);
            self::record($item, 'adjustment', $counted - (float) $item->current_stock, $user, $note);
        });
    }

    private static function record(SupplyItem $item, string $type, float $quantity, User $user, ?string $note, ?StockRequest $request = null): void
    {
        $balance = round((float) $item->current_stock + $quantity, 3);
        if ($balance < 0) {
            throw new \RuntimeException('Stok kurang: '.$item->name);
        }
        $item->update(['current_stock' => $balance]);
        $item->transactions()->create([
            'stock_request_id' => $request?->id, 'type' => $type, 'quantity' => $quantity,
            'balance_after' => $balance, 'note' => $note, 'user_id' => $user->id,
        ]);
    }
}
