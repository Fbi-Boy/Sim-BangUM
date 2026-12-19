<?php

namespace Database\Seeders;

use App\Models\Room;
use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Seeder;

/** Menu Ruangan. Booking-nya dibuat DailyActivitySeeder dan RoomScheduleSeeder. */
class FasilitasSeeder extends Seeder
{
    use SeedsDemoData;

    /** kode => [nama, kapasitas, lokasi, status]. */
    private const ROOMS = [
        'DEMO-RPT-1' => ['Ruang Rapat Anggrek', 24, 'Gedung A, Lantai 1', 'active'],
        'DEMO-RPT-2' => ['Ruang Rapat Melati', 16, 'Gedung A, Lantai 1', 'active'],
        'DEMO-RPT-3' => ['Ruang Rapat Kenanga', 20, 'Gedung A, Lantai 2', 'active'],
        'DEMO-RPT-4' => ['Ruang Rapat Dahlia', 30, 'Gedung A, Lantai 2', 'active'],
        'DEMO-RPT-5' => ['Ruang Rapat Bromo', 40, 'Gedung B, Lantai 1', 'active'],
        'DEMO-RPT-6' => ['Ruang Rapat Argopuro', 36, 'Gedung B, Lantai 1', 'active'],
        'DEMO-RPT-7' => ['Ruang Rapat Semeru', 22, 'Gedung B, Lantai 2', 'active'],
        'DEMO-RPT-8' => ['Ruang Rapat Pimpinan', 14, 'Gedung A, Lantai 3', 'active'],
        'DEMO-RPT-9' => ['Ruang Rapat Lawu', 18, 'Gedung B, Lantai 2', 'maintenance'],
        'DEMO-RPT-10' => ['Ruang Rapat Lama', 12, 'Gedung C, Lantai 1', 'retired'],
    ];

    public function run(): void
    {
        if ($this->skipInProduction()) {
            return;
        }
        foreach (self::ROOMS as $code => [$name, $capacity, $location, $status]) {
            Room::firstOrCreate(['room_code' => $code], [
                'name' => $name, 'room_type' => 'meeting', 'capacity' => $capacity, 'location' => $location, 'status' => $status,
                'facilities' => $capacity >= 24 ? 'Proyektor, pengeras suara, AC, papan tulis' : 'Layar TV, AC, papan tulis',
                'usage_notes' => $status === 'maintenance' ? 'Perbaikan plafon dan pendingin ruangan.' : 'Matikan AC dan lampu setelah selesai.',
            ]);
        }
        $this->command?->info('Fasilitas: '.Room::count().' ruangan.');
    }
}
