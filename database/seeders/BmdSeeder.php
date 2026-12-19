<?php

namespace Database\Seeders;

use App\Models\BmdAsset;
use App\Models\OrganizationalUnit;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Menu BMD: barang dari semua golongan beserta riwayatnya di KIBAR, untuk Data BMD, Kartu Ruangan, dan Laporan BMD.
 * Kode barang, nomor dokumen, dan nilainya hanya contoh.
 */
class BmdSeeder extends Seeder
{
    use SeedsDemoData;

    /** Barang yang tersebar di ruangan: [kode barang, nama, merek, nilai]. */
    private const ROOM_ITEMS = [
        ['1.3.2.05.01.04.001', 'Lemari Arsip Besi', 'Brother', 3200000], ['1.3.2.05.02.01.002', 'Meja Rapat Kayu', 'Lokal', 6500000], ['1.3.2.05.02.01.003', 'Kursi Rapat Hidrolik', 'Chitose', 1150000],
        ['1.3.2.05.02.04.001', 'Pendingin Ruangan 2 PK', 'Daikin', 8400000], ['1.3.2.06.01.02.005', 'Televisi 55 Inci', 'Samsung', 9300000], ['1.3.2.10.01.02.001', 'Komputer Meja', 'Lenovo', 11800000],
    ];

    /** [kode barang, nama, rincian, cara perolehan, umur (tahun), nilai, kondisi]. */
    private const ITEMS = [
        ['1.3.1.01.01.04.001', 'Tanah Kantor Bagian Umum', ['area' => '4200', 'address' => 'Jl. Panglima Sudirman, Kraksaan', 'rights' => 'Hak Pakai', 'certificate_number' => 'CONTOH-SHP-001', 'usage' => 'Kantor'], 'regulation', 18, 4200000000, 'good'],
        ['1.3.1.01.01.04.002', 'Tanah Garasi Kendaraan Dinas', ['area' => '1350', 'address' => 'Jl. Raya Dringu', 'rights' => 'Hak Pakai', 'certificate_number' => 'CONTOH-SHP-002', 'usage' => 'Garasi'], 'purchase', 9, 945000000, 'good'],
        ['1.3.2.02.01.02.003', 'Mobil Dinas Avanza', ['brand' => 'Toyota Avanza', 'size' => '1500 CC', 'plate_number' => 'N 1001 DEM', 'ownership_number' => 'CONTOH-BPKB-1001'], 'purchase', 4, 232000000, 'good'],
        ['1.3.2.02.01.02.004', 'Mobil Dinas Elf Microbus', ['brand' => 'Isuzu Elf', 'size' => '2800 CC', 'plate_number' => 'N 1007 DEM', 'ownership_number' => 'CONTOH-BPKB-1007'], 'purchase', 7, 415000000, 'minor_damage'],
        ['1.3.2.02.01.04.001', 'Sepeda Motor Dinas', ['brand' => 'Honda Supra', 'size' => '125 CC', 'plate_number' => 'N 1021 DEM'], 'purchase', 11, 17500000, 'major_damage'],
        ['1.3.2.08.01.11.001', 'Genset 20 kVA', ['brand' => 'Perkins', 'size' => '20 kVA', 'factory_number' => 'CONTOH-GS-01'], 'purchase', 8, 98000000, 'good'],
        ['1.3.2.10.02.03.003', 'Mesin Fotokopi', ['brand' => 'Canon iR', 'factory_number' => 'CONTOH-FC-01'], 'purchase', 7, 47500000, 'major_damage'],
        ['1.3.2.06.01.01.004', 'Kamera Digital', ['brand' => 'Nikon D3500', 'factory_number' => 'CONTOH-KM-01'], 'grant', 6, 8700000, 'good'],
        ['1.3.3.01.01.01.001', 'Gedung Kantor A', ['construction' => 'Bertingkat, beton', 'floor_area' => '1800', 'address' => 'Jl. Panglima Sudirman, Kraksaan', 'building_document' => 'CONTOH-IMB-01', 'land_status' => 'Tanah pemda'], 'contract', 14, 6850000000, 'good'],
        ['1.3.3.01.01.01.002', 'Gedung Kantor B', ['construction' => 'Bertingkat, beton', 'floor_area' => '1250', 'address' => 'Jl. Panglima Sudirman, Kraksaan', 'building_document' => 'CONTOH-IMB-02', 'land_status' => 'Tanah pemda'], 'contract', 8, 5120000000, 'good'],
        ['1.3.3.01.01.08.001', 'Garasi dan Gudang', ['construction' => 'Tidak bertingkat, baja ringan', 'floor_area' => '420', 'address' => 'Jl. Raya Dringu', 'land_status' => 'Tanah pemda'], 'contract', 6, 685000000, 'minor_damage'],
        ['1.3.4.01.01.05.001', 'Jalan Lingkungan Kantor', ['construction' => 'Paving', 'length' => '0.45', 'width' => '6', 'area' => '2700', 'address' => 'Kompleks kantor Kraksaan'], 'contract', 5, 385000000, 'good'],
        ['1.3.4.04.01.02.001', 'Jaringan Listrik Gedung A', ['construction' => 'Instalasi 33 kVA', 'address' => 'Gedung A'], 'contract', 10, 142000000, 'minor_damage'],
        ['1.3.4.04.02.01.001', 'Jaringan Internet Kantor', ['construction' => 'Serat optik', 'address' => 'Gedung A dan B'], 'purchase', 3, 88500000, 'good'],
        ['1.3.5.01.01.01.001', 'Koleksi Buku Peraturan Daerah', ['title' => 'Himpunan peraturan daerah', 'material' => 'Kertas'], 'purchase', 4, 6800000, 'good'],
        ['1.3.5.02.01.01.001', 'Lukisan Gunung Bromo', ['title' => 'Lukisan', 'creator' => 'Pelukis daerah', 'material' => 'Cat minyak', 'size' => '120 x 80 cm'], 'grant', 9, 12500000, 'good'],
        ['1.3.5.02.02.01.001', 'Gamelan Pendopo', ['title' => 'Alat musik tradisional', 'creator' => 'Probolinggo', 'material' => 'Perunggu'], 'grant', 16, 165000000, 'good'],
        ['1.3.6.01.01.01.001', 'Pembangunan Ruang Arsip Baru', ['construction' => 'Beton bertulang', 'area' => '240', 'address' => 'Kompleks kantor Kraksaan', 'contract_number' => 'CONTOH-SPK-01', 'progress' => '65'], 'contract', 1, 742000000, 'good'],
        ['1.5.2.01.01.01.001', 'Kerja Sama Kantin Pegawai', ['partner' => 'Koperasi Contoh Sejahtera', 'form' => 'Sewa', 'period' => '3 tahun', 'contract_number' => 'CONTOH-PKS-01'], 'contract', 2, 54000000, 'good'],
        ['1.5.3.01.01.01.001', 'Aplikasi SIM-BU', ['kind' => 'Aplikasi', 'creator' => 'Bagian Umum', 'period' => 'Tidak terbatas'], 'contract', 1, 175000000, 'good'],
        ['1.5.3.01.01.01.002', 'Lisensi Aplikasi Perkantoran', ['kind' => 'Lisensi', 'creator' => 'Penyedia contoh', 'period' => '1 tahun'], 'purchase', 1, 36500000, 'good'],
        ['1.5.4.01.01.01.001', 'Komputer Rusak Menunggu Penghapusan', ['specification' => '12 unit komputer lama', 'origin' => 'Peralatan dan Mesin'], 'other', 12, 48000000, 'major_damage'],
    ];

    public function run(): void
    {
        if ($this->skipInProduction()) {
            return;
        }
        DB::transaction(function () {
            $units = OrganizationalUnit::where('is_active', true)->orderBy('id')->get();
            $n = 0;
            foreach (self::ITEMS as [$code, $name, $details, $method, $years, $value, $condition]) {
                $asset = $this->asset(++$n, $code, $name, $details, $method, $years, $value, $condition);
                if ($asset) {
                    $this->history($asset, $n, $units->isEmpty() ? null : $units[$n % $units->count()], null);
                }
            }
            foreach (Room::where('status', 'active')->orderBy('id')->limit(10)->get() as $r => $room) {
                foreach (self::ROOM_ITEMS as $k => [$code, $name, $brand, $value]) {
                    $asset = $this->asset(++$n, $code, $name, ['brand' => $brand], 'purchase', 1 + ($r + $k) % 5, $value, ($r + $k) % 11 === 5 ? 'minor_damage' : 'good');
                    if ($asset) {
                        $this->history($asset, $n, $units->isEmpty() ? null : $units[$r % $units->count()], $room);
                    }
                }
            }
            $this->specialCases();
        });
        $this->command?->info('BMD: '.BmdAsset::count().' barang di '.BmdAsset::whereNotNull('group_code')->distinct()->count('group_code').' golongan.');
    }

    /** @param  array<string, string>  $details */
    private function asset(int $n, string $code, string $name, array $details, string $method, int $years, int $value, string $condition): ?BmdAsset
    {
        $document = sprintf('BAST-CONTOH/%03d', $n);
        if (BmdAsset::where('acquisition_document', $document)->exists()) {
            return null;
        }
        $acquiredOn = today()->subYears($years)->subDays($n * 3 % 200);

        $asset = $this->createAt(BmdAsset::class, [
            'bmd_code' => BmdAsset::nextNibar($code, $acquiredOn->year), 'group_code' => substr($code, 0, 5), 'item_code' => $code, 'name' => $name, 'details' => $details, 'acquisition_method' => $method,
            'acquired_on' => $acquiredOn->toDateString(), 'acquisition_document' => $document, 'year_acquired' => $acquiredOn->year, 'acquisition_value' => $value, 'is_capitalized' => true, 'condition' => $condition, 'bmd_status' => 'active',
        ], $acquiredOn->copy()->setTime(10, 0));
        $asset->transactions()->update(['user_id' => $this->keeper($n)->id]);

        return $asset;
    }

    private function history(BmdAsset $asset, int $n, ?OrganizationalUnit $unit, ?Room $room): void
    {
        $start = Carbon::parse($asset->acquired_on);
        $note = fn (string $type, Carbon $date, string $description, array $more = []) => $asset->record($type, $more + [
            'transaction_date' => $date->min(today())->toDateString(), 'document_number' => sprintf('BA-CONTOH/%03d/%s', $n, strtoupper(substr($type, 0, 3))), 'description' => $description, 'user_id' => $this->keeper($n)->id,
        ]);

        $holder = $room && $n % 4 === 0 ? $this->person('pegawai', $n)->name : null;
        $asset->update(['organizational_unit_id' => $unit?->id, 'room_id' => $room?->id, 'holder_name' => $holder]);
        $note('placement', $start->copy()->addDays(7), collect([$unit?->name, $room?->name, $holder ? 'pemakai '.$holder : null])->filter()->implode(', ') ?: 'Disimpan pengurus barang');
        if ($asset->condition !== 'good') {
            $note('condition', $start->copy()->addMonths(8), 'Kondisi '.$asset->conditionLabel());
        }
        if (str_starts_with($asset->item_code, '1.3.3') || $n % 6 === 0) {
            $note('maintenance', $start->copy()->addMonths(10), 'Pemeliharaan rutin', ['cost' => 350000 + $n % 8 * 75000]);
        }
        if ($asset->group_code === '1.3.3') {
            $cost = 85000000;
            $asset->update(['acquisition_value' => (float) $asset->acquisition_value + $cost]);
            $note('capital', $start->copy()->addMonths(14), 'Renovasi yang menambah masa manfaat', ['cost' => $cost, 'value_change' => $cost]);
        }
        // Sebagian sengaja belum diinventarisasi lebih dari 5 tahun supaya filter "Perlu inventarisasi" ada isinya.
        if ($n % 5) {
            $checkedOn = today()->subDays(20 + $n % 90)->max($start);
            $asset->update(['last_inventoried_on' => $checkedOn->toDateString()]);
            $note('inventory', $checkedOn, 'Barang ada, kondisi '.$asset->conditionLabel());
        }
    }

    /** Barang tidak ditemukan, sudah dihapuskan, dan data lama yang belum digolongkan. */
    private function specialCases(): void
    {
        foreach ([['Laptop Lama', 6, 7400000, 'missing'], ['Handy Talky', 7, 1250000, 'missing'], ['Printer Dot Matrix', 13, 2100000, 'deleted'], ['Mesin Ketik Listrik', 17, 1800000, 'deleted'], ['Kursi Kayu Rusak', 12, 450000, 'deleted']] as $i => [$name, $years, $value, $status]) {
            $n = 900 + $i;
            $asset = $this->asset($n, '1.3.2.10.01.02.002', $name, [], 'purchase', $years, $value, $status === 'missing' ? 'good' : 'major_damage');
            if (! $asset) {
                continue;
            }
            $date = today()->subDays(15 + $i * 9);
            $entry = ['transaction_date' => $date->toDateString(), 'document_number' => sprintf('BA-CONTOH/%03d/AKHIR', $n), 'user_id' => $this->keeper($n)->id];
            if ($status === 'missing') {
                $asset->update(['bmd_status' => 'missing', 'last_inventoried_on' => $date->toDateString()]);
                $asset->record('inventory', $entry + ['description' => 'Barang tidak ditemukan']);
            } else {
                $asset->update(['bmd_status' => 'deleted']);
                $asset->record('deletion', $entry + ['description' => BmdAsset::DELETION_REASONS['destruction'], 'value_change' => -$value, 'quantity_change' => -1]);
            }
        }
        foreach (['Lemari Kayu Lama', 'Papan Pengumuman', 'Brankas Tua'] as $i => $name) {
            $asset = $this->createOnce(BmdAsset::class, ['bmd_code' => sprintf('LAMA-%03d', $i + 1)], ['name' => $name, 'category' => 'Data lama', 'acquisition_value' => 500000 * ($i + 1), 'condition' => 'good', 'bmd_status' => 'active', 'notes' => 'Belum digolongkan, perlu dilengkapi pengurus barang.'], now()->subMonths(8));
            $asset?->transactions()->update(['user_id' => $this->keeper($i)->id]);
        }
    }

    private function keeper(int $n): User
    {
        return $this->person('pengurus_bmd', $n);
    }
}
