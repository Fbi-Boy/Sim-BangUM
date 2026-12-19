<?php

namespace Database\Seeders;

use App\Models\Vehicle;
use Illuminate\Database\Seeder;

/**
 * Data contoh kendaraan. Hanya mengisi kolom yang masih kosong, jadi data asli tidak tertimpa.
 * Nomor berawalan CONTOH bukan nomor sebenarnya dan harus diganti sesuai BPKB dan STNK.
 */
class VehicleDummySeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Dilewati: data contoh tidak boleh dibuat di production.');

            return;
        }

        [$budget, $liters] = config('vehicles.classes')['Roda 4 operasional / pelayanan umum'];
        $colors = ['Hitam', 'Putih', 'Silver', 'Abu-abu'];

        foreach (Vehicle::orderBy('id')->get() as $vehicle) {
            $number = str_pad((string) $vehicle->id, 4, '0', STR_PAD_LEFT);
            $dummy = [
                // Kendaraan bermotor penumpang (Permendagri 108/2016). Tingkat 7 diisi pengurus barang.
                'item_code' => '1.3.2.02.01.02',
                'engine_cc' => 1500,
                'color' => $colors[$vehicle->id % 4],
                'bpkb_number' => "CONTOH-BPKB-{$number}",
                'chassis_number' => "CONTOH-RANGKA-{$number}",
                'engine_number' => "CONTOH-MESIN-{$number}",
                'equipment' => 'Ban cadangan, dongkrak, kunci roda, segitiga pengaman, P3K',
                'annual_budget' => $budget,
                'monthly_fuel_liters' => $liters,
                'km_per_liter' => config('vehicles.km_per_liter'),
            ];
            $vehicle->update(array_filter($dummy, fn ($column) => $vehicle->$column === null, ARRAY_FILTER_USE_KEY));
        }
        $this->command?->info('Data contoh kendaraan diisi pada kolom yang kosong.');
    }
}
