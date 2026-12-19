<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Mengisi semua menu dengan data contoh: php artisan migrate:fresh --seed
 * Urutannya penting, karena data kegiatan memakai akun dan data master yang dibuat lebih dulu.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun untuk semua role.
        $this->call([DemoSeeder::class, ExtraUsersSeeder::class, RoleAccountsSeeder::class]);

        // Data master setiap menu.
        $this->call([OrganisasiSeeder::class, ArsipSeeder::class, InventarisSeeder::class, FasilitasSeeder::class, KendaraanSeeder::class, BmdSeeder::class]);

        // Kegiatan harian dari 30 hari lalu sampai akhir bulan depan.
        $this->call([DailyActivitySeeder::class, RoomScheduleSeeder::class]);

        // Pelengkap yang memakai data kegiatan di atas.
        $this->call([PersuratanSeeder::class, PengajuanSeeder::class, StokOpnameSeeder::class, KeamananSeeder::class, AuditLogSeeder::class]);
    }
}
