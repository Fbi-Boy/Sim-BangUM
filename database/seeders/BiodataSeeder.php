<?php

namespace Database\Seeders;

use App\Models\DriverLicense;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Melengkapi biodata akun uji. Hanya kolom yang masih kosong yang diisi, jadi profil yang sudah diisi pemiliknya tidak berubah.
 * Semua isinya karangan: nomor HP memakai awalan 0800 yang bukan nomor seluler supaya tidak mengenai orang sungguhan.
 */
class BiodataSeeder extends Seeder
{
    /** Akun milik orang sungguhan, diisi sendiri oleh pemiliknya. */
    private const SKIPPED_EMAILS = ['faboy@sim-bu.local'];

    private const POSITIONS = [
        'super_admin' => 'Pranata Komputer Ahli Pertama',
        'kepala_bagian' => 'Kepala Bagian Umum',
        'kasubbag' => 'Kepala Subbagian Tata Usaha',
        'pegawai' => 'Pengadministrasi Umum',
        'pengemudi' => 'Pengemudi Kendaraan Dinas',
        'petugas_arsip' => 'Arsiparis Terampil',
        'pengurus_bmd' => 'Pengurus Barang',
        'admin_persuratan' => 'Pengelola Persuratan',
        'admin_inventaris' => 'Pengelola Inventaris',
        'admin_kendaraan' => 'Pengelola Kendaraan Dinas',
        'admin_fasilitas' => 'Pengelola Sarana dan Prasarana',
        'admin_protokol' => 'Pranata Protokol',
        'admin_perjalanan_dinas' => 'Pengelola Perjalanan Dinas',
        'bendahara' => 'Bendahara Pengeluaran',
        'auditor' => 'Auditor Ahli Muda',
    ];

    /** Nama depan tokoh perempuan di daftar akun uji, selebihnya laki-laki. */
    private const FEMALE_NAMES = [
        'Ratna', 'Maya', 'Endang', 'Wahyuni', 'Yulianti', 'Nurul', 'Lilis', 'Siti', 'Dewi', 'Rina', 'Sinta', 'Fitri', 'Wulan', 'Tri', 'Indah', 'Sri', 'Putri', 'Nia', 'Siska',
        'Rini', 'Mega', 'Lestari', 'Yuni', 'Anisa', 'Vina', 'Diah', 'Citra', 'Laras', 'Novi', 'Tika', 'Melati', 'Retno', 'Dian', 'Umi', 'Kartini', 'Hesti',
    ];

    private const PLACES = ['Probolinggo', 'Kraksaan', 'Lumajang', 'Pasuruan', 'Situbondo', 'Jember', 'Malang', 'Surabaya'];

    private const STREETS = ['Jl. Panglima Sudirman', 'Jl. Raya Dringu', 'Jl. Ahmad Yani', 'Jl. Mawar', 'Jl. Diponegoro', 'Jl. Imam Bonjol', 'Jl. Kenanga'];

    private const DISTRICTS = ['Kraksaan', 'Dringu', 'Leces', 'Gending', 'Pajarakan', 'Paiton', 'Maron', 'Tongas'];

    private const BIOS = ['Senang bekerja rapi dan tepat waktu.', 'Terbiasa melayani kebutuhan lintas bagian.', 'Suka belajar hal baru yang memudahkan pekerjaan.', 'Mengutamakan pelayanan yang ramah dan cepat.'];

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Dilewati: biodata karangan tidak boleh diisi di production.');

            return;
        }

        $filled = 0;
        foreach (User::with('roles')->where('email', 'like', '%@sim-bu.local')->whereNotIn('email', self::SKIPPED_EMAILS)->get() as $user) {
            $empty = array_filter($this->biodata($user), fn ($value, string $column) => blank($user->$column), ARRAY_FILTER_USE_BOTH);
            if ($empty !== []) {
                $user->update($empty);
                $filled++;
            }
            if ($user->roles->contains('code', 'pengemudi')) {
                DriverLicense::firstOrCreate(['user_id' => $user->id], ['license_type' => $user->id % 2 ? 'A' : 'B1', 'license_number' => sprintf('CONTOH-SIM-%04d', $user->id), 'expires_on' => today()->addMonths(14 + $user->id % 36)]);
            }
        }

        $this->command?->info("Biodata dilengkapi: {$filled} akun.");
    }

    /** @return array<string, string> */
    private function biodata(User $user): array
    {
        $id = $user->id;
        $firstName = collect(explode(' ', $user->name))->first(fn (string $word) => ! str_ends_with($word, '.'), $user->name);
        $isFemale = in_array($firstName, self::FEMALE_NAMES, true);
        $birth = $user->birth_date ?? Carbon::create(1972 + $id * 7 % 26, 1 + $id * 5 % 12, 1 + $id * 11 % 28);
        $role = $user->roles->pluck('code')->first(fn (string $code) => isset(self::POSITIONS[$code]));

        return [
            'phone' => sprintf('0800000%05d', $id),
            'gender' => $isFemale ? 'female' : 'male',
            'birth_place' => self::PLACES[$id % count(self::PLACES)],
            'birth_date' => $birth->toDateString(),
            'address' => sprintf('%s No. %d, Kecamatan %s, Kabupaten Probolinggo', self::STREETS[$id % count(self::STREETS)], 3 + $id * 7 % 120, self::DISTRICTS[$id % count(self::DISTRICTS)]),
            'bio' => self::BIOS[$id % count(self::BIOS)],
            // Susunan NIP: tanggal lahir, bulan pengangkatan, jenis kelamin, nomor urut.
            'employee_number' => $birth->format('Ymd').$birth->copy()->addYears(25)->format('Ym').($isFemale ? 2 : 1).sprintf('%03d', $id % 1000),
            'position' => self::POSITIONS[$role] ?? 'Pelaksana',
        ];
    }
}
