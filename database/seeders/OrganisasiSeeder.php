<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\EmployeeAssignment;
use App\Models\OrganizationalUnit;
use App\Models\Position;
use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Seeder;

/** Unit kerja, jabatan, dan penempatan pegawai. Unit kerja dipakai sebagai lokasi barang di menu BMD. */
class OrganisasiSeeder extends Seeder
{
    use SeedsDemoData;

    private const UNITS = [
        'SUB-RT' => 'Subbagian Rumah Tangga', 'SUB-PRT' => 'Subbagian Protokol', 'SUB-KEU' => 'Subbagian Keuangan', 'SUB-PRL' => 'Subbagian Perlengkapan',
        'UR-ARSIP' => 'Urusan Kearsipan', 'UR-KDR' => 'Urusan Kendaraan', 'UR-SURAT' => 'Urusan Persuratan', 'UR-ASET' => 'Urusan Barang Daerah',
    ];

    private const POSITIONS = [
        'ARSIPARIS' => 'Arsiparis', 'BENDAHARA' => 'Bendahara Pengeluaran', 'PENGEMUDI' => 'Pengemudi', 'PENGURUS-BRG' => 'Pengurus Barang', 'PRANATA-KOM' => 'Pranata Komputer', 'PROTOKOL' => 'Pranata Protokol',
    ];

    private const EMPLOYEES = [
        'Adi Nugroho', 'Bella Safira', 'Cahyo Purnama', 'Dina Mariana', 'Edi Susanto', 'Farida Hanum', 'Guntur Wibisono', 'Hana Pertiwi', 'Imam Syafii', 'Juwita Sari', 'Kurnia Ramadhan', 'Luluk Fauziah',
    ];

    public function run(): void
    {
        if ($this->skipInProduction()) {
            return;
        }
        $parent = OrganizationalUnit::firstOrCreate(['code' => 'BAG-UMUM'], ['name' => 'Bagian Umum', 'unit_type' => 'bagian', 'is_active' => true]);
        $units = collect(self::UNITS)->map(fn (string $name, string $code) => OrganizationalUnit::firstOrCreate(['code' => $code], [
            'name' => $name, 'unit_type' => str_starts_with($code, 'SUB') ? 'subbagian' : 'urusan', 'parent_id' => $parent->id, 'is_active' => true,
        ]))->values();
        $positions = collect(self::POSITIONS)->map(fn (string $name, string $code) => Position::firstOrCreate(['code' => $code], ['name' => $name, 'position_type' => 'fungsional', 'is_active' => true]))->values();

        foreach (self::EMPLOYEES as $i => $name) {
            $joined = today()->subYears(3 + $i % 12)->startOfYear();
            $employee = Employee::firstOrCreate(['employee_number' => sprintf('CONTOH-%04d', $i + 1)], ['full_name' => $name, 'employment_status' => 'active', 'joined_at' => $joined]);
            EmployeeAssignment::firstOrCreate(['employee_id' => $employee->id], [
                'organizational_unit_id' => $units[$i % $units->count()]->id, 'position_id' => $positions[$i % $positions->count()]->id, 'assignment_type' => 'utama', 'starts_on' => $joined->toDateString(), 'is_primary' => true,
            ]);
        }
        $this->command?->info('Organisasi: '.OrganizationalUnit::count().' unit, '.Position::count().' jabatan, '.Employee::count().' pegawai.');
    }
}
