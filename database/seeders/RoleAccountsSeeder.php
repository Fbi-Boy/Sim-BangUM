<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Lima akun uji untuk setiap role, dengan email dari nama orangnya, misalnya bambang.hartono@sim-bu.local.
 * Aman dijalankan berulang: hanya nama akun yang disamakan dengan daftar ini.
 */
class RoleAccountsSeeder extends Seeder
{
    /** Kode role => [awalan email lama, nama role, nama orang]. */
    private const ROLES = [
        'super_admin' => ['superadmin', 'Super Admin', ['Hendra Wijaya', 'Ratna Kusumawati', 'Agus Setiawan', 'Maya Anggraini', 'Rizky Firmansyah']],
        'kepala_bagian' => ['kabag', 'Kepala Bagian', ['Bambang Hartono', 'Endang Sulastri', 'Suryanto Nugroho', 'Wahyuni Rahmawati', 'Iwan Gunawan']],
        'kasubbag' => ['kasubbag', 'Kasubbag', ['Yulianti Safitri', 'Dedi Kurniawan', 'Nurul Hidayati', 'Eko Prasetyo', 'Lilis Suryani']],
        'pegawai' => ['pegawai', 'Pegawai', ['Budi Santoso', 'Dewi Lestari', 'Rina Marlina', 'Andi Saputra', 'Sinta Maharani']],
        'pengemudi' => ['pengemudi', 'Pengemudi', ['Joko Susilo', 'Slamet Riyanto', 'Ujang Supriatna', 'Asep Hidayat', 'Tono Sugiarto']],
        'petugas_arsip' => ['arsip', 'Petugas Arsip', ['Fitri Handayani', 'Arif Budiman', 'Wulan Permatasari', 'Yusuf Maulana', 'Tri Wahyuningsih']],
        'pengurus_bmd' => ['bmd', 'Pengurus BMD', ['Heri Purnomo', 'Indah Puspitasari', 'Rudi Hermawan', 'Sri Mulyati', 'Fajar Ramadhan']],
        'admin_persuratan' => ['persuratan', 'Admin Persuratan', ['Putri Ayuningtyas', 'Dimas Pratama', 'Nia Kurniasih', 'Galih Permana', 'Siska Amelia']],
        'admin_inventaris' => ['inventaris', 'Admin Inventaris', ['Taufik Hidayatullah', 'Rini Astuti', 'Bayu Aditya', 'Mega Oktaviani', 'Irfan Hakim Siregar']],
        'admin_kendaraan' => ['kendaraan', 'Admin Kendaraan', ['Doni Setiadi', 'Lestari Widodo', 'Ahmad Fauzan', 'Yuni Kartika', 'Reza Pahlevi Lubis']],
        'admin_fasilitas' => ['fasilitas', 'Admin Fasilitas', ['Anisa Rahmadani', 'Teguh Santosa', 'Vina Oktaviana', 'Gilang Saputro', 'Diah Pitaloka Sari']],
        'admin_protokol' => ['protokol', 'Admin Protokol', ['Citra Melati', 'Aditya Nugraha', 'Laras Wulandari', 'Hafiz Ramdani', 'Novi Andriani']],
        'admin_perjalanan_dinas' => ['perjalanan', 'Admin Perjalanan Dinas', ['Farhan Alamsyah', 'Tika Rahayu', 'Wawan Darmawan', 'Melati Kusuma', 'Ilham Syahputra']],
        'bendahara' => ['bendahara', 'Bendahara Pengeluaran', ['Retno Wulansari', 'Agung Wicaksono', 'Dian Puspita', 'Hendro Cahyono', 'Umi Kalsum']],
        'auditor' => ['auditor', 'Auditor', ['Sutrisno Hadi Wibowo', 'Kartini Simanjuntak', 'Yoga Pranata', 'Hesti Purwaningsih', 'Made Suartana']],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Dilewati: akun uji dengan password umum tidak boleh dibuat di production.');

            return;
        }

        // Password di-hash sekali saja, karena hash untuk 75 akun memakan waktu lama.
        $password = Hash::make('password');
        foreach (self::ROLES as $code => [$prefix, $label, $names]) {
            $role = Role::firstOrCreate(['code' => $code], ['name' => $label, 'is_active' => true]);

            foreach ($names as $index => $name) {
                $email = Str::slug($name, '.').'@sim-bu.local';
                $oldEmail = $prefix.($index + 1).'@sim-bu.local';

                // Akun dari versi awal (kabag1@..., pegawai1@...) diganti emailnya, bukan dibuat ganda.
                $user = User::firstWhere('email', $email)
                    ?? User::firstWhere('email', $oldEmail)
                    ?? new User(['password' => $password]);
                $user->fill(['name' => $name, 'email' => $email])->save();

                if (! $user->roles()->whereKey($role->id)->exists()) {
                    $user->roles()->attach($role->id, ['valid_from' => now()]);
                }
            }

            $this->command?->info("{$label}: ".implode(', ', $names));
        }
    }
}
