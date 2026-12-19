<?php

namespace Database\Seeders;

use App\Models\SupplyItem;
use App\Support\StockLedger;
use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Seeder;

/** Menu Item ATK: hasil hitung fisik, supaya ada contoh stok rendah, habis, dan nonaktif. Dijalankan setelah DailyActivitySeeder. */
class StokOpnameSeeder extends Seeder
{
    use SeedsDemoData;

    private const NOTE = 'Hitung fisik DEMO';

    /** sku => stok hasil hitung. */
    private const COUNTED = ['TONER-85A' => 2, 'KERTAS-FOTO' => 0, 'TINTA-WRN' => 4, 'AMPLOP-DL' => 3, 'LAMPU-LED' => 0, 'TIPE-X' => 6];

    private const INACTIVE = 'PENSIL-2B';

    public function run(): void
    {
        if ($this->skipInProduction()) {
            return;
        }
        $pending = SupplyItem::whereIn('sku', [...array_keys(self::COUNTED), self::INACTIVE])->whereDoesntHave('transactions', fn ($q) => $q->where('note', self::NOTE))->get();
        foreach ($pending as $i => $item) {
            StockLedger::adjustTo($item->id, self::COUNTED[$item->sku] ?? 0, $this->person('admin_inventaris', $i), self::NOTE);
            if ($item->sku === self::INACTIVE) {
                $item->update(['is_active' => false]);
            }
        }
        $this->command?->info("Stok opname: {$pending->count()} item disesuaikan.");
    }
}
