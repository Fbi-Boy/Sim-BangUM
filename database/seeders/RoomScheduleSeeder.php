<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Jadwal ruangan yang padat dari hari ini sampai akhir bulan depan, untuk melihat halaman Jadwal Ruangan terisi.
 *
 * Menambah contoh ruangan supaya setiap kategori ada isinya. Semua nomornya mengandung "DEMO", tidak menimpa booking yang sudah ada,
 * dan hari yang sudah terisi dilewati, jadi aman dijalankan lagi kapan saja.
 */
class RoomScheduleSeeder extends Seeder
{
    private const ROOMS = [
        ['DEMO-AULA-1', 'Aula Utama', 'auditorium', 150], ['DEMO-AULA-2', 'Aula Pertemuan Lantai 2', 'auditorium', 80], ['DEMO-AULA-3', 'Pendopo', 'auditorium', 200],
        ['DEMO-TAMU-1', 'Ruang Tamu Pimpinan', 'reception', 12], ['DEMO-TAMU-2', 'Ruang Tamu Umum', 'reception', 16], ['DEMO-TAMU-3', 'Ruang Transit VIP', 'reception', 10],
        ['DEMO-LAIN-1', 'Ruang Pelatihan Komputer', 'other', 30], ['DEMO-LAIN-2', 'Ruang Arsip dan Baca', 'other', 14], ['DEMO-LAIN-3', 'Studio Publikasi', 'other', 8],
    ];

    private const PURPOSES = [
        'meeting' => ['Rapat koordinasi subbagian', 'Pembahasan anggaran', 'Evaluasi kinerja bulanan', 'Rapat persiapan kegiatan', 'Penyusunan laporan triwulan', 'Koordinasi lintas bidang', 'Pembahasan pengadaan barang', 'Rapat tindak lanjut pemeriksaan'],
        'auditorium' => ['Sosialisasi peraturan daerah', 'Bimbingan teknis kearsipan', 'Pelantikan pejabat fungsional', 'Forum perangkat daerah', 'Seminar pelayanan publik'],
        'reception' => ['Penerimaan tamu dinas', 'Audiensi kelompok masyarakat', 'Kunjungan studi tiru', 'Pertemuan dengan penyedia'],
        'other' => ['Pelatihan aplikasi perkantoran', 'Penataan arsip dinamis', 'Pengambilan gambar profil', 'Ujian kompetensi pegawai'],
    ];

    /** Lama pemakaian (menit) tiap kategori. */
    private const DURATIONS = ['meeting' => [90, 120, 150, 180], 'auditorium' => [180, 240, 300], 'reception' => [60, 90, 120], 'other' => [120, 180, 240]];

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Dilewati: data contoh tidak boleh dibuat di production.');

            return;
        }
        $holders = fn (string $code): Collection => User::withStatus('active')->whereHas('roles', fn ($q) => $q->where('code', $code)->whereNull('user_roles.revoked_at'))->orderBy('id')->pluck('id');
        $employees = $holders('pegawai');
        $official = $holders('kasubbag')->first() ?? $holders('kepala_bagian')->first();
        if ($employees->isEmpty() || ! $official) {
            $this->command?->error('Belum ada akun Pegawai atau pejabat. Jalankan dulu RoleAccountsSeeder.');

            return;
        }
        $keeper = $holders('admin_fasilitas')->first() ?? $official;

        $today = CarbonImmutable::today();
        $last = $today->addMonthNoOverflow()->endOfMonth()->startOfDay();
        $created = DB::transaction(function () use ($today, $last, $employees, $official, $keeper): int {
            foreach (self::ROOMS as [$code, $name, $type, $capacity]) {
                Room::firstOrCreate(['room_code' => $code], ['name' => $name, 'room_type' => $type, 'capacity' => $capacity, 'status' => 'active']);
            }
            $rooms = Room::where('status', 'active')->orderBy('id')->get();
            $taken = RoomBooking::whereIn('status', ['submitted', 'completed', ...RoomBooking::HOLDING_STATUSES])->overlapping($today, $last->addDay())->get(['room_id', 'starts_at', 'ends_at'])->groupBy('room_id');
            $numbers = RoomBooking::where('booking_number', 'like', 'RB-DEMO-R%')->pluck('booking_number')->flip();

            $rows = [];
            for ($day = $today; $day->lte($last); $day = $day->addDay()) {
                foreach ($rooms as $room) {
                    $prefix = "RB-DEMO-R{$room->id}-{$day->format('ymd')}";
                    if ($numbers->has("{$prefix}-1")) {
                        continue;
                    }
                    foreach ($this->slots($room, $day, $taken->get($room->id, collect())) as $i => [$start, $end]) {
                        $rows[] = $this->booking($prefix.'-'.($i + 1), $room, $start, $end, $employees, $official, $keeper);
                    }
                }
            }
            foreach (array_chunk($rows, 300) as $chunk) {
                RoomBooking::insert($chunk);
            }

            return count($rows);
        });

        $this->command?->info("Jadwal ruangan {$today->format('d-m-Y')} sampai {$last->format('d-m-Y')}: {$created} booking baru.");
    }

    /**
     * Jam yang masih kosong, berjeda minimal 30 menit. Hasilnya selalu sama untuk ruangan dan tanggal yang sama.
     *
     * @param  Collection<int, RoomBooking>  $taken
     * @return list<array{CarbonImmutable, CarbonImmutable}>
     */
    private function slots(Room $room, CarbonImmutable $day, Collection $taken): array
    {
        $pick = fn (array $options, string $salt) => $options[crc32("{$room->id}-{$day->toDateString()}-{$salt}") % count($options)];
        $durations = self::DURATIONS[$room->room_type] ?? self::DURATIONS['other'];
        $slots = [];
        $start = $day->setTime(7, 0)->addMinutes($pick([0, 30, 60, 90, 120], 'mulai'));
        $close = $day->setTime($day->isWeekend() ? 16 : 20, 0);
        for ($step = 0; $start->lt($close); $step++) {
            $end = $start->addMinutes($pick($durations, "lama{$step}"));
            if ($end->gt($close)) {
                break;
            }
            if (! $taken->contains(fn (RoomBooking $other) => $other->starts_at->lt($end) && $other->ends_at->gt($start))) {
                $slots[] = [$start, $end];
            }
            $start = $end->addMinutes($pick([30, 60, 90], "jeda{$step}"));
        }

        return $slots;
    }

    /**
     * Dicatat sebagai pesanan jauh hari supaya grafik pengajuan bulan ini dan bulan lalu tidak ikut melonjak.
     *
     * @param  Collection<int, int>  $employees
     * @return array<string, mixed>
     */
    private function booking(string $number, Room $room, CarbonImmutable $start, CarbonImmutable $end, Collection $employees, int $official, int $keeper): array
    {
        $n = crc32($number);
        $createdAt = CarbonImmutable::today()->subDays(62 + $n % 25)->setTime(8 + $n % 7, $n % 60);
        $status = match (true) {
            $end->isPast() => 'completed',
            $start->isFuture() && $n % 60 === 0 => 'submitted',
            $start->gt(now()->endOfDay()) && $start->lt(now()->addDays(4)) && $n % 5 === 0 => 'approved',
            default => 'ready',
        };
        $isPrepared = in_array($status, ['ready', 'completed'], true);
        $isDone = $status === 'completed';
        $purposes = self::PURPOSES[$room->room_type] ?? self::PURPOSES['other'];

        return [
            'booking_number' => $number, 'room_id' => $room->id, 'requester_user_id' => $employees[$n % $employees->count()], 'purpose' => $purposes[$n % count($purposes)],
            'attendee_count' => max(2, (int) ($room->capacity * (40 + $n % 50) / 100)), 'starts_at' => $start, 'ends_at' => $end, 'status' => $status,
            'approved_by' => $status === 'submitted' ? null : $official, 'approved_at' => $status === 'submitted' ? null : $createdAt->addDay(),
            'prepared_by_user_id' => $isPrepared ? $keeper : null, 'prepared_at' => $isPrepared ? $createdAt->addDays(2) : null,
            'completed_by_user_id' => $isDone ? $keeper : null, 'completed_at' => $isDone ? $end->min(now()) : null, 'return_condition' => $isDone ? 'good' : null,
            'created_at' => $createdAt, 'updated_at' => $createdAt,
        ];
    }
}
