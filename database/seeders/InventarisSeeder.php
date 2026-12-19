<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\SupplyCategory;
use App\Models\SupplyItem;
use App\Support\StockLedger;
use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Seeder;

/** Menu Inventaris: kategori, aset yang bisa dipinjam, dan item ATK dengan stok awal di kartu stok. */
class InventarisSeeder extends Seeder
{
    use SeedsDemoData;

    /** kode => [nama kategori, [nama aset, merek, jumlah unit]]. */
    private const ASSETS = [
        'LAPTOP' => ['Laptop/Notebook', [['Laptop ThinkPad E14', 'Lenovo', 4], ['Laptop Vostro 3420', 'Dell', 3], ['Laptop ExpertBook B1', 'Asus', 3]]],
        'PROYEKTOR' => ['Proyektor dan Layar', [['Proyektor EB-X500', 'Epson', 3], ['Layar Tripod 70 Inci', 'Screenview', 2]]],
        'KAMERA' => ['Kamera dan Dokumentasi', [['Kamera Mirrorless M50', 'Canon', 2], ['Tripod Kamera', 'Takara', 2], ['Perekam Suara', 'Sony', 2]]],
        'AUDIO' => ['Pengeras Suara', [['Speaker Portabel 12 Inci', 'Polytron', 2], ['Mikrofon Nirkabel', 'Shure', 4]]],
        'PRINTER' => ['Printer dan Pemindai', [['Printer L3250', 'Epson', 2], ['Pemindai Dokumen DS-530', 'Epson', 1]]],
        'FURN' => ['Furniture', [['Meja Lipat', 'Lokal', 3], ['Kursi Lipat', 'Chitose', 3]]],
        'LISTRIK' => ['Peralatan Listrik', [['Genset Portabel 2 kVA', 'Honda', 1], ['Kabel Rol 20 Meter', 'Uticon', 3]]],
    ];

    /** kode => [nama kategori, [sku, nama, satuan, stok minimum, stok awal]]. */
    private const SUPPLIES = [
        'ATK' => ['Alat Tulis Kantor', [['PULPEN-2', 'Pulpen Biru', 'pcs', 20, 120], ['PENSIL-2B', 'Pensil 2B', 'pcs', 20, 80], ['SPIDOL-WB', 'Spidol Papan Tulis', 'pcs', 12, 48], ['STABILO', 'Stabilo Warna', 'pcs', 10, 40], ['TIPE-X', 'Cairan Koreksi', 'pcs', 10, 30], ['LEM-STICK', 'Lem Batang', 'pcs', 10, 36]]],
        'KERTAS' => ['Kertas dan Buku', [['HVS-F4', 'Kertas HVS F4', 'rim', 15, 70], ['AMPLOP-DL', 'Amplop Dinas', 'kotak', 5, 24], ['BUKU-AGENDA', 'Buku Agenda', 'buku', 5, 25], ['KERTAS-FOTO', 'Kertas Foto A4', 'pak', 5, 18], ['STICKY', 'Kertas Catatan Tempel', 'pak', 8, 35]]],
        'ARSIP' => ['Perlengkapan Arsip', [['BOKS-ARSIP', 'Boks Arsip', 'pcs', 20, 90], ['ORDNER', 'Ordner Folio', 'pcs', 10, 45], ['SNELHECTER', 'Snelhecter Plastik', 'pcs', 20, 100], ['PAPER-CLIP', 'Penjepit Kertas', 'kotak', 10, 40]]],
        'TINTA' => ['Tinta dan Toner', [['TINTA-HTM', 'Tinta Printer Hitam', 'botol', 6, 30], ['TINTA-WRN', 'Tinta Printer Warna', 'botol', 6, 24], ['TONER-85A', 'Toner 85A', 'pcs', 3, 12]]],
        'KEBERSIHAN' => ['Kebersihan', [['TISU', 'Tisu Kotak', 'kotak', 15, 60], ['SABUN-TGN', 'Sabun Cuci Tangan', 'botol', 10, 40], ['KTG-SAMPAH', 'Kantong Sampah Besar', 'pak', 8, 32], ['PEL-LANTAI', 'Cairan Pel Lantai', 'botol', 8, 28]]],
        'LISTRIK' => ['Baterai dan Listrik', [['BATERAI-AA', 'Baterai AA', 'pak', 10, 44], ['LAMPU-LED', 'Lampu LED 12 Watt', 'pcs', 10, 36]]],
    ];

    public function run(): void
    {
        if ($this->skipInProduction()) {
            return;
        }
        $this->assets();
        $this->supplies();
        $this->command?->info('Inventaris: '.Asset::count().' aset, '.SupplyItem::count().' item ATK.');
    }

    /** Sebagian kecil sedang diperbaiki atau sudah tidak dipakai, supaya setiap filter ada isinya. */
    private function assets(): void
    {
        $n = 0;
        foreach (self::ASSETS as $code => [$category, $assets]) {
            $categoryId = AssetCategory::firstOrCreate(['code' => $code], ['name' => $category, 'is_active' => true])->id;
            $unit = 0;
            foreach ($assets as [$name, $brand, $quantity]) {
                for ($i = 0; $i < $quantity; $i++) {
                    $n++;
                    [$status, $condition, $notes] = match (true) {
                        $n % 13 === 0 => ['retired', 'major_damage', 'Sudah tidak bisa diperbaiki.'],
                        $n % 9 === 0 => ['maintenance', 'minor_damage', 'Sedang diperbaiki di penyedia servis.'],
                        default => ['available', $n % 7 === 0 ? 'minor_damage' : 'good', null],
                    };
                    $this->createOnce(Asset::class, ['asset_code' => sprintf('%s-D%02d', $code, ++$unit)], [
                        'asset_category_id' => $categoryId, 'name' => $name, 'brand' => $brand, 'condition' => $condition, 'status' => $status, 'notes' => $notes, 'created_by_user_id' => $this->person('admin_inventaris', $n)->id,
                    ], now()->subDays(60 + $n * 4));
                }
            }
        }
    }

    private function supplies(): void
    {
        $openedAt = now()->subDays(60);
        foreach (self::SUPPLIES as $code => [$category, $items]) {
            $categoryId = SupplyCategory::firstOrCreate(['code' => $code], ['name' => $category, 'is_active' => true])->id;
            foreach ($items as $i => [$sku, $name, $unit, $minimum, $stock]) {
                $item = $this->createOnce(SupplyItem::class, ['sku' => $sku], ['supply_category_id' => $categoryId, 'name' => $name, 'unit' => $unit, 'minimum_stock' => $minimum, 'current_stock' => 0, 'is_active' => true], $openedAt);
                if ($item) {
                    StockLedger::move($item->id, 'opening', $stock, $this->person('admin_inventaris', $i), 'Stok awal');
                    $item->transactions()->update(['created_at' => $openedAt]);
                }
            }
        }
    }
}
