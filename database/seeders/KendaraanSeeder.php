<?php

namespace Database\Seeders;

use App\Models\Vehicle;
use App\Models\VehicleExpense;
use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Menu Kendaraan: kendaraan dinas serta riwayat BBM, servis, perbaikan, dan pajak setahun terakhir untuk Laporan Kendaraan.
 * Penugasan pengemudi dan biaya 30 hari terakhir dibuat DailyActivitySeeder.
 */
class KendaraanSeeder extends Seeder
{
    use SeedsDemoData;

    /** Nomor polisi karangan => [merek, tipe, tahun, kursi, kategori, status, pajak jatuh tempo (hari lagi), servis (hari lagi)]. */
    private const VEHICLES = [
        'N 1001 DEM' => ['Toyota', 'Avanza 1.5 G', 2021, 7, 'operational', 'available', 150, 60],
        'N 1002 DEM' => ['Toyota', 'Innova Reborn', 2020, 7, 'operational', 'available', 90, 45],
        'N 1003 DEM' => ['Mitsubishi', 'Xpander GLS', 2022, 7, 'operational', 'available', 210, 70],
        'N 1004 DEM' => ['Suzuki', 'Ertiga GX', 2021, 7, 'operational', 'available', 180, 50],
        'N 1005 DEM' => ['Daihatsu', 'Xenia R', 2019, 7, 'operational', 'available', 240, 80],
        'N 1006 DEM' => ['Honda', 'BR-V E', 2022, 7, 'operational', 'available', 120, 35],
        'N 1007 DEM' => ['Isuzu', 'Elf Microbus', 2018, 16, 'operational', 'available', 20, 10],
        'N 1008 DEM' => ['Daihatsu', 'Gran Max Pick Up', 2019, 2, 'operational', 'available', 200, 5],
        'N 1009 DEM' => ['Toyota', 'Hilux Double Cabin', 2020, 5, 'operational', 'maintenance', 130, -6],
        'N 1010 DEM' => ['Toyota', 'Fortuner VRZ', 2022, 7, 'official', 'available', 170, 65],
        'N 1011 DEM' => ['Toyota', 'Camry Hybrid', 2023, 5, 'official', 'available', 260, 90],
        'N 1012 DEM' => ['Honda', 'CR-V Prestige', 2021, 5, 'personal', 'available', -4, 40],
        'N 1013 DEM' => ['Suzuki', 'APV Arena', 2012, 8, 'operational', 'retired', 100, 100],
    ];

    private const REPAIRS = [['Ganti kampas rem', 'Kampas rem depan'], ['Perbaikan AC', 'Freon dan filter kabin'], ['Ganti aki', 'Aki 60 Ah']];

    public function run(): void
    {
        if ($this->skipInProduction()) {
            return;
        }
        $n = 0;
        foreach (self::VEHICLES as $plate => [$make, $model, $year, $seats, $category, $status, $tax, $service]) {
            $n++;
            $odometer = 24000 + (now()->year - $year) * 9000 + $n * 310;
            Vehicle::firstOrCreate(['license_plate' => $plate], [
                'make' => $make, 'model' => $model, 'manufacture_year' => $year, 'passenger_capacity' => $seats, 'category' => $category, 'status' => $status, 'odometer' => $odometer,
                'tax_due_on' => today()->addDays($tax), 'stnk_expires_on' => today()->addDays($tax + 365), 'next_service_on' => today()->addDays($service), 'next_service_km' => $odometer + 8000,
            ]);
        }
        $this->call(VehicleDummySeeder::class);

        foreach (Vehicle::whereIn('license_plate', array_keys(self::VEHICLES))->where('status', '!=', 'retired')->orderBy('id')->get() as $i => $vehicle) {
            $this->history($vehicle, $i);
            if ($i % 2 === 0) {
                $this->attachPdf($vehicle, $this->person('admin_kendaraan', $i), 'STNK', ['Nomor polisi: '.$vehicle->license_plate, 'Kendaraan: '.$vehicle->make.' '.$vehicle->model, 'Nomor BPKB: '.$vehicle->bpkb_number]);
            }
        }
        $this->command?->info('Kendaraan: '.Vehicle::count().' kendaraan, '.VehicleExpense::count().' catatan biaya.');
    }

    /** Dihitung mundur dari 35 hari lalu, jadi km-nya selalu lebih kecil dari km kendaraan sekarang. */
    private function history(Vehicle $vehicle, int $i): void
    {
        if (VehicleExpense::where('receipt_number', "STRUK-DEMO-{$vehicle->id}-BBM0")->exists()) {
            return;
        }
        $liters = $vehicle->category === 'operational' ? 38 : 30;
        foreach (range(0, 21) as $step) {
            $day = today()->subDays(35 + $i % 5 + $step * 15);
            $odometer = (float) $vehicle->odometer - 200 - $step * $liters * 8;
            $add = fn (string $mark, int $later, array $data) => $this->expense($vehicle, $day->copy()->addDays($later), $mark.$step, ['odometer' => $odometer] + $data, $i + $step);

            $add('BBM', 0, ['type' => 'fuel', 'cost' => $liters * 12900, 'vendor' => 'SPBU Dringu', 'description' => 'Pertamax', 'fuel_type' => 'Pertamax', 'liters' => $liters]);
            if ($step % 7 === $i % 7) {
                $add('SERVIS', 1, ['type' => 'service', 'cost' => 650000 + $i * 25000, 'vendor' => 'Bengkel Maju Jaya', 'description' => 'Servis berkala dan ganti oli', 'materials' => 'Oli mesin 4 liter, filter oli']);
            }
            if ($step === 4 + $i % 6) {
                [$repair, $materials] = self::REPAIRS[$i % 3];
                $add('PERBAIKAN', 2, ['type' => 'repair', 'cost' => 900000 + $i * 60000, 'vendor' => 'Bengkel Maju Jaya', 'description' => $repair, 'materials' => $materials]);
            }
            if ($step === 9) {
                $add('PAJAK', 3, ['type' => 'tax', 'cost' => 1850000 + $i * 120000, 'vendor' => 'Samsat', 'description' => 'Pajak kendaraan tahunan']);
            }
        }
    }

    /** @param  array<string, mixed>  $data */
    private function expense(Vehicle $vehicle, Carbon $day, string $mark, array $data, int $n): void
    {
        $number = "STRUK-DEMO-{$vehicle->id}-{$mark}";
        $admin = $this->person('admin_kendaraan', $n);
        $at = $day->copy()->setTime(13, $n % 60);
        $this->createAt(VehicleExpense::class, $data + [
            'receipt_number' => $number, 'vehicle_id' => $vehicle->id, 'recorded_by_user_id' => $admin->id, 'spent_on' => $day->toDateString(), 'no_receipt_reason' => 'Data contoh, tanpa unggahan struk.', 'status' => 'paid',
            'verified_by_user_id' => $admin->id, 'verified_at' => $at, 'approved_by' => $this->person($n % 2 ? 'kasubbag' : 'kepala_bagian', $n)->id, 'approved_at' => $at->copy()->addDay(),
            'paid_on' => $day->copy()->addDays(4)->toDateString(), 'payment_reference' => 'BKU-'.$number, 'paid_by_user_id' => $this->person('bendahara', $n)->id,
        ], $at);
    }
}
