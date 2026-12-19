<?php

namespace Database\Seeders;

use App\Models\ApprovalLog;
use App\Models\ArchiveClassification;
use App\Models\ArchiveRecord;
use App\Models\Asset;
use App\Models\AssetLoan;
use App\Models\BmdAsset;
use App\Models\CashRequest;
use App\Models\Event;
use App\Models\EventTask;
use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\LetterDispositionUpdate;
use App\Models\OfficialTravelParticipant;
use App\Models\OfficialTravelRequest;
use App\Models\OrganizationalUnit;
use App\Models\OutgoingLetter;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\StockRequest;
use App\Models\StockTransaction;
use App\Models\SupplyItem;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\VehicleExpense;
use App\Models\VehicleRequest;
use App\Support\RequestMenus;
use App\Support\StockLedger;
use App\Support\TravelCost;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Kegiatan kantor untuk setiap hari: riwayat 30 hari ke belakang, lalu jadwal dari hari ini sampai akhir bulan depan.
 *
 * Yang tanggalnya sudah lewat dibuat tuntas, yang akan datang dibuat terjadwal. Surat dan catatan stok berhenti di hari ini
 * karena tidak mungkin dicatat sebelum terjadi. Semua nomornya mengandung "DEMO", dan hari yang sudah terisi dilewati,
 * jadi aman dijalankan lagi kapan saja untuk menambah hari berikutnya.
 */
class DailyActivitySeeder extends Seeder
{
    private const HISTORY_DAYS = 30;

    private const MEETINGS = [
        'Rapat Koordinasi Mingguan Bagian Umum', 'Evaluasi Penyerapan Anggaran', 'Rapat Persiapan Musrenbang', 'Sosialisasi Tata Naskah Dinas', 'Rapat Penataan Arsip Dinamis',
        'Koordinasi Pengamanan Aset Daerah', 'Rapat Evaluasi Pelayanan Kendaraan', 'Pembahasan Standar Harga Satuan', 'Rapat Tindak Lanjut Hasil Pemeriksaan', 'Bimbingan Teknis Aplikasi SIM-BU',
    ];

    private const VISITS = ['Penerimaan Tamu DPRD', 'Audiensi Organisasi Kepemudaan', 'Kunjungan Studi Tiru Sekretariat', 'Penandatanganan Nota Kesepahaman', 'Penyerahan Bantuan Sosial', 'Pembinaan Aparatur Kecamatan'];

    private const WEEKEND_EVENTS = ['Kerja Bakti Lingkungan Kantor', 'Senam Pagi Bersama', 'Pengamanan Kegiatan Pendapa', 'Gladi Bersih Upacara'];

    private const BOOKING_PURPOSES = ['Rapat internal subbagian', 'Wawancara penerimaan tenaga magang', 'Penyusunan laporan bulanan', 'Pelatihan singkat aplikasi', 'Pertemuan dengan penyedia', 'Koordinasi panitia kegiatan'];

    private const TRIPS = [
        ['Antar dokumen penganggaran', 'Kantor BPKAD'], ['Survei lokasi kegiatan', 'Kecamatan Sukapura'], ['Jemput tamu dinas', 'Stasiun Probolinggo'], ['Monitoring kantor kecamatan', 'Kecamatan Paiton'],
        ['Rapat lintas perangkat daerah', 'Pendapa Kabupaten'], ['Pengambilan barang cetakan', 'Kota Probolinggo'], ['Pendampingan kunjungan kerja', 'Kecamatan Krucil'], ['Koordinasi kearsipan', 'Dinas Perpustakaan dan Kearsipan'],
    ];

    private const TRAVELS = [
        ['Konsultasi penyusunan anggaran', 'Surabaya', 'Jawa Timur', 'darat', 350000], ['Rapat koordinasi protokol', 'Malang', 'Jawa Timur', 'darat', 300000], ['Studi tiru pengelolaan aset', 'Semarang', 'Jawa Tengah', 'kereta', 800000],
        ['Konsultasi barang milik daerah', 'Jakarta Pusat', 'DKI Jakarta', 'udara', 2600000], ['Koordinasi kearsipan daerah', 'Yogyakarta', 'DI Yogyakarta', 'kereta', 900000], ['Rapat teknis perjalanan dinas', 'Denpasar', 'Bali', 'darat', 700000],
    ];

    private const LETTERS = ['Undangan rapat koordinasi', 'Permintaan data kepegawaian', 'Pemberitahuan jadwal pemeriksaan', 'Permohonan peminjaman aula', 'Penyampaian laporan triwulan', 'Edaran pengelolaan arsip', 'Permohonan narasumber', 'Undangan sosialisasi peraturan'];

    private const SENDERS = ['Badan Kepegawaian Daerah', 'Inspektorat Daerah', 'Dinas Pendidikan', 'Kecamatan Kraksaan', 'Sekretariat DPRD', 'Dinas Kesehatan', 'Badan Perencanaan Pembangunan Daerah'];

    private const CASH_PURPOSES = ['Konsumsi rapat koordinasi', 'Penggandaan bahan rapat', 'Perlengkapan kebersihan', 'Dekorasi dan spanduk kegiatan', 'Perbaikan ringan pendingin ruangan', 'Jasa kirim dokumen'];

    private const STOCK_PURPOSES = ['Kebutuhan ATK bulanan', 'Pencetakan bahan rapat', 'Persiapan bimbingan teknis', 'Perlengkapan loket pelayanan'];

    private const REGIONAL_ASSETS = [['Laptop Kerja', 12500000], ['Printer Multifungsi', 4200000], ['Proyektor Rapat', 7800000], ['Lemari Arsip Besi', 3100000], ['Pendingin Ruangan', 5600000]];

    private CarbonImmutable $now;

    /** @var array<string, Collection<int, User>> */
    private array $users = [];

    private Collection $rooms;

    private Collection $vehicles;

    private Collection $supplies;

    private Collection $assets;

    private Collection $classifications;

    private Collection $units;

    /** Penerima disposisi digilir supaya semua petugas kebagian. */
    private int $recipientTurn = 0;

    private int $created = 0;

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Dilewati: data contoh tidak boleh dibuat di production.');

            return;
        }
        $this->call(BiodataSeeder::class);
        $this->now = CarbonImmutable::now();
        $this->users = [];
        $this->recipientTurn = $this->created = 0;
        if ($this->role('kepala_bagian')->isEmpty() || $this->role('kasubbag')->isEmpty() || $this->role('pegawai')->isEmpty()) {
            $this->command?->error('Belum ada akun Kepala Bagian, Kasubbag, atau Pegawai. Jalankan dulu RoleAccountsSeeder.');

            return;
        }
        $this->rooms = Room::where('status', 'active')->orderBy('id')->get();
        $this->supplies = SupplyItem::where('is_active', true)->orderBy('id')->get();
        $this->assets = Asset::where('status', 'available')->orderBy('id')->get();
        $this->classifications = ArchiveClassification::where('is_active', true)->get();
        $this->units = OrganizationalUnit::where('is_active', true)->get();

        $today = $this->now->startOfDay();
        $last = $today->addMonthNoOverflow()->endOfMonth()->startOfDay();
        $this->vehicles = Vehicle::where('category', 'operational')->whereIn('status', ['available', 'in_use'])->where('passenger_capacity', '>=', 4)
            ->where(fn ($q) => $q->whereNull('stnk_expires_on')->orWhereDate('stnk_expires_on', '>=', $last))->orderBy('id')->get();

        DB::transaction(function () use ($today, $last) {
            for ($day = $today->subDays(self::HISTORY_DAYS); $day->lte($last); $day = $day->addDay()) {
                // Nomor hari yang tetap, supaya hasilnya sama setiap kali dijalankan.
                $n = intdiv($day->getTimestamp() + $day->getOffset(), 86400);
                $this->events($day, $n);
                $this->bookings($day, $n);
                $this->trips($day, $n);
                $this->travels($day, $n);
                if (! $day->isWeekend()) {
                    $this->loan($day, $n);
                    $this->stock($day, $n);
                    $this->cash($day, $n);
                }
                if ($day->lte($today)) {
                    $this->letters($day, $n);
                    if (! $day->isWeekend()) {
                        $this->regionalAsset($day, $n);
                    }
                }
            }
        });

        $this->command?->info("Kegiatan harian {$today->subDays(self::HISTORY_DAYS)->format('d-m-Y')} sampai {$last->format('d-m-Y')}: {$this->created} data baru.");
    }

    // ---------------------------------------------------------------- kegiatan, ruangan, kendaraan

    private function events(CarbonImmutable $day, int $n): void
    {
        $slots = $day->isWeekend()
            ? [[self::WEEKEND_EVENTS[$n % 4], 'lainnya', '07:00', '09:30']]
            : [[self::MEETINGS[$n % 10], 'rapat', '09:00', '11:00'], [self::VISITS[$n % 6], 'kunjungan', '13:00', '15:00']];

        foreach ($slots as $i => [$title, $type, $from, $to]) {
            $number = $this->number('EVT', $day, $i + 1);
            if (Event::where('event_number', $number)->exists()) {
                continue;
            }
            [$start, $end] = [$day->setTimeFromTimeString($from), $day->setTimeFromTimeString($to)];
            $coordinator = $this->pick('admin_protokol', $n + $i) ?? $this->pick('kasubbag', $n + $i);
            $official = $this->official($n + $i, $coordinator);
            $room = $day->isWeekend() ? null : $this->freeRoom($n * 2 + $i, $start, $end);
            $isDone = $end->lt($this->now) && ! $day->isSameDay($this->now);
            $status = match (true) {
                $isDone => 'completed',
                $i === 1 && $n % 5 === 0 && $day->gt($this->now->addDays(3)) => 'submitted',
                default => 'approved',
            };
            $createdAt = $this->createdAt($start, 6, $n + $i);
            $approval = $status === 'submitted' ? [] : ['approved_by' => $official->id, 'approved_at' => $this->after($createdAt, 20)];
            $attendees = 12 + $n % 9;

            $booking = $room && $status !== 'submitted' ? $this->make(RoomBooking::class, $approval + [
                'booking_number' => $this->number('RB', $day, 'K'.($i + 1)), 'room_id' => $room->id, 'requester_user_id' => $coordinator->id, 'purpose' => 'Kegiatan: '.$title,
                'attendee_count' => min($attendees, $room->capacity), 'starts_at' => $start, 'ends_at' => $end, 'needs' => 'Proyektor, pengeras suara',
            ] + $this->bookingStage($start, $end, $isDone, $n), $createdAt) : null;

            $event = $this->make(Event::class, $approval + [
                'event_number' => $number, 'title' => $title, 'event_type' => $type, 'coordinator_user_id' => $coordinator->id, 'starts_at' => $start, 'ends_at' => $end,
                'location' => $room ? null : 'Halaman Kantor Bupati', 'room_id' => $room?->id, 'room_booking_id' => $booking?->id, 'description' => $title.' dihadiri perwakilan tiap subbagian.',
                'basis' => 'Agenda kerja Bagian Umum', 'leader' => $official->name, 'dress_code' => $day->isWeekend() ? 'Pakaian olahraga' : 'Pakaian dinas harian', 'attendee_count' => $attendees, 'status' => $status,
            ] + ($isDone ? ['actual_attendees' => $attendees - $n % 3, 'report_notes' => 'Kegiatan berjalan sesuai susunan acara.', 'completed_at' => $end->addHours(1)] : []), $createdAt);
            if ($status !== 'submitted') {
                $this->decide($event, $official, $approval['approved_at']);
            }

            foreach (['Pembukaan' => [0, 15], 'Acara inti' => [15, 90], 'Penutup' => [90, 120]] as $agenda => [$begin, $finish]) {
                $event->agendas()->create(['sequence_number' => $event->agendas()->count() + 1, 'agenda_title' => $agenda, 'starts_at' => $start->addMinutes($begin), 'ends_at' => $start->addMinutes($finish), 'person_in_charge' => $coordinator->name]);
            }
            $event->guests()->create(['name' => 'Perwakilan '.self::SENDERS[($n + $i) % 7], 'position' => 'Undangan perangkat daerah', 'seating_rank' => 10, 'attendance' => $isDone ? 'confirmed' : 'invited']);
            foreach (['Siapkan ruangan dan perlengkapan', 'Catat hasil dan daftar hadir'] as $k => $task) {
                $this->make(EventTask::class, [
                    'event_id' => $event->id, 'task_title' => $task, 'assigned_to_user_id' => $this->pick('pegawai', $n * 2 + $i * 2 + $k)->id, 'due_at' => $k ? $end : $start->subHour(), 'priority' => $k ? 'normal' : 'high',
                ] + ($isDone ? ['status' => 'completed', 'completed_at' => $k ? $end : $start->subHour(), 'completed_by_user_id' => $this->pick('pegawai', $n * 2 + $i * 2 + $k)->id, 'result_notes' => 'Selesai'] : ['status' => 'open']), $this->after($createdAt, 24));
            }
        }
    }

    private function bookings(CarbonImmutable $day, int $n): void
    {
        $slots = $day->isWeekend() ? [['08:00', '10:00']] : [['10:00', '12:00'], ['15:00', '16:30']];
        foreach ($slots as $i => [$from, $to]) {
            $number = $this->number('RB', $day, $i + 1);
            [$start, $end] = [$day->setTimeFromTimeString($from), $day->setTimeFromTimeString($to)];
            $room = RoomBooking::where('booking_number', $number)->exists() ? null : $this->freeRoom($n * 2 + $i + 5, $start, $end);
            if (! $room) {
                continue;
            }
            $requester = $this->requester('Booking Ruangan', $n * 2 + $i);
            $official = $this->official($n + $i, $requester);
            $isDone = $end->lt($this->now) && ! $day->isSameDay($this->now);
            $createdAt = $this->createdAt($start, 3, $n * 2 + $i);
            $outcome = match (true) {
                $isDone && ($n + $i) % 9 === 0 => ['status' => 'rejected', 'rejection_reason' => 'Ruangan dipakai untuk kegiatan pimpinan.'],
                ! $isDone && $i === 1 && $n % 4 === 0 && $day->gt($this->now->addDays(2)) => ['status' => 'submitted'],
                default => $this->bookingStage($start, $end, $isDone, $n) + ['approved_by' => $official->id, 'approved_at' => $this->after($createdAt, 18)],
            };
            $booking = $this->make(RoomBooking::class, $outcome + [
                'booking_number' => $number, 'room_id' => $room->id, 'requester_user_id' => $requester->id, 'purpose' => self::BOOKING_PURPOSES[($n + $i) % 6],
                'attendee_count' => min(6 + $n % 6, $room->capacity), 'starts_at' => $start, 'ends_at' => $end, 'needs' => $n % 2 ? 'Proyektor' : null,
            ], $createdAt);
            if ($outcome['status'] !== 'submitted') {
                $this->decide($booking, $official, $this->after($createdAt, 18), $outcome['rejection_reason'] ?? null);
            }
        }
    }

    /** Ruangan disiapkan sehari sebelumnya dan diperiksa setelah dipakai. */
    private function bookingStage(CarbonImmutable $start, CarbonImmutable $end, bool $isDone, int $n): array
    {
        $keeper = $this->pick('admin_fasilitas', $n) ?? $this->pick('kasubbag', $n);
        $prepared = ['prepared_by_user_id' => $keeper->id, 'prepared_at' => $start->subDay()->setTime(15, 0)->min($this->now)];

        return match (true) {
            $isDone => ['status' => 'completed', 'completed_by_user_id' => $keeper->id, 'completed_at' => $end->addMinutes(30), 'return_condition' => 'good'] + $prepared,
            $start->isSameDay($this->now) => ['status' => 'ready'] + $prepared,
            default => ['status' => 'approved'],
        };
    }

    /** Setiap hari kerja semua pengemudi bertugas, akhir pekan dua orang bergiliran. */
    private function trips(CarbonImmutable $day, int $n): void
    {
        $drivers = $this->role('pengemudi')->take($this->vehicles->count())->values();
        foreach ($drivers as $i => $driver) {
            if ($day->isWeekend() && ! in_array($i, [$n % $drivers->count(), ($n + 1) % $drivers->count()], true)) {
                continue;
            }
            $number = $this->number('VR', $day, $i + 1);
            $start = $day->setTime(7 + $i % 3, 30);
            $end = $start->addHours(4 + $i % 3);
            $vehicle = $this->vehicles[$i];
            if (VehicleRequest::where('request_number', $number)->exists() || $this->tripClashes($driver, $vehicle, $start, $end)) {
                continue;
            }
            [$purpose, $destination] = self::TRIPS[($n + $i) % 8];
            $requester = $this->requester('Kendaraan', $n + $i);
            $official = $this->official($n + $i, $requester);
            $isDone = $end->lt($this->now);
            $createdAt = $this->createdAt($start, 3, $n + $i * 3);
            $request = $this->make(VehicleRequest::class, [
                'request_number' => $number, 'requester_user_id' => $requester->id, 'vehicle_id' => $vehicle->id, 'purpose' => $purpose, 'destination' => $destination,
                'starts_at' => $start, 'ends_at' => $end, 'passenger_count' => 1 + $n % 4, 'status' => $isDone ? 'completed' : 'assigned',
            ], $createdAt);
            $this->decide($request, $official, $this->after($createdAt, 10));

            $distance = 35 + ($n * 13 + $i * 17) % 90;
            $odometer = (float) $vehicle->odometer;
            $assignment = $this->make(VehicleAssignment::class, [
                'vehicle_request_id' => $request->id, 'vehicle_id' => $vehicle->id, 'driver_user_id' => $driver->id, 'assigned_by_user_id' => ($this->pick('admin_kendaraan', $n) ?? $official)->id,
                'planned_start_at' => $start, 'planned_end_at' => $end,
            ] + ($isDone
                ? ['status' => 'returned', 'actual_start_at' => $start, 'actual_end_at' => $end->subMinutes(20), 'odometer_start' => $odometer, 'odometer_end' => $odometer + $distance, 'return_condition' => 'good']
                : ['status' => $day->isSameDay($this->now) ? 'confirmed' : 'assigned']), $this->after($createdAt, 20));
            if ($isDone) {
                $vehicle->raiseOdometer($odometer + $distance);
                $this->expense($assignment, $day, $n, $i);
            }
        }

        // Satu permohonan tambahan yang belum diputuskan atau belum ditugaskan.
        $number = $this->number('VR', $day, 'T');
        if ($day->isWeekend() || $n % 3 || $day->lte($this->now) || VehicleRequest::where('request_number', $number)->exists()) {
            return;
        }
        $requester = $this->requester('Kendaraan', $n * 5);
        $isApproved = $n % 2 === 0;
        $createdAt = $this->createdAt($day->setTime(8, 0), 2, $n * 5);
        $request = $this->make(VehicleRequest::class, [
            'request_number' => $number, 'requester_user_id' => $requester->id, 'purpose' => self::TRIPS[$n % 8][0], 'destination' => self::TRIPS[$n % 8][1], 'starts_at' => $day->setTime(8, 0), 'ends_at' => $day->setTime(14, 0),
            'passenger_count' => 2, 'status' => $isApproved ? 'approved' : 'submitted',
        ], $createdAt);
        if ($isApproved) {
            $this->decide($request, $this->official($n, $requester), $this->after($createdAt, 10));
        }
    }

    private function expense(VehicleAssignment $trip, CarbonImmutable $day, int $n, int $i): void
    {
        if (($n + $i) % 3) {
            return;
        }
        $isFuel = ($n + $i) % 2 === 0;
        $liters = 12 + ($n + $i) % 14;
        $verifier = $this->pick('admin_kendaraan', $n) ?? $this->pick('kasubbag', $n);
        $official = $this->official($n, $trip->driver);
        $treasurer = $this->pick('bendahara', $n);
        $age = (int) $day->diffInDays($this->now->startOfDay());
        $stage = match (true) {
            $age <= 1 => 0,
            $age <= 4 => 1,
            $age <= 8 || ! $treasurer => 2,
            default => 3,
        };
        $recordedAt = CarbonImmutable::instance($trip->actual_end_at);
        $expense = $this->make(VehicleExpense::class, [
            'vehicle_id' => $trip->vehicle_id, 'vehicle_assignment_id' => $trip->id, 'recorded_by_user_id' => $trip->driver_user_id, 'spent_on' => $day->toDateString(), 'receipt_number' => 'STRUK-DEMO-'.$day->format('ymd').'-'.($i + 1),
            'type' => $isFuel ? 'fuel' : 'toll', 'cost' => $isFuel ? $liters * 12900 : 25000 + $n % 5 * 7500, 'vendor' => $isFuel ? 'SPBU Dringu' : 'Gerbang Tol Probolinggo', 'description' => $isFuel ? 'Pertamax' : 'Tol dan parkir',
            'fuel_type' => $isFuel ? 'Pertamax' : null, 'liters' => $isFuel ? $liters : null, 'odometer' => $trip->odometer_end, 'no_receipt_reason' => 'Data contoh, tanpa unggahan struk.', 'status' => ['submitted', 'verified', 'approved', 'paid'][$stage],
        ] + ($stage >= 1 ? ['verified_by_user_id' => $verifier->id, 'verified_at' => $this->after($recordedAt, 20)] : [])
          + ($stage >= 2 ? ['approved_by' => $official->id, 'approved_at' => $this->after($recordedAt, 72)] : [])
          + ($stage >= 3 ? ['paid_on' => $day->addDays(6)->toDateString(), 'payment_reference' => 'BKU-DEMO-'.$day->format('ymd').'-'.($i + 1), 'paid_by_user_id' => $treasurer->id] : []), $recordedAt);
        if ($stage >= 2) {
            $this->decide($expense, $official, $this->after($recordedAt, 72));
        }
    }

    // ---------------------------------------------------------------- perjalanan dinas dan uang

    /** Berangkat tiap dua hari selama tiga hari, jadi setiap tanggal ada yang sedang dinas luar. */
    private function travels(CarbonImmutable $day, int $n): void
    {
        $number = $this->number('PD', $day, 1);
        $turn = intdiv($n, 2);
        $traveler = $this->requester('Perjalanan Dinas', $turn);
        $start = $day->setTime(6, 0);
        $end = $day->addDays(2)->setTime(17, 0);
        if ($n % 2 || OfficialTravelRequest::where('request_number', $number)->exists() || $this->isTravelling($traveler, $start, $end)) {
            return;
        }
        [$purpose, $city, $province, $transport, $fare] = self::TRAVELS[$turn % 6];
        $head = $this->others('kepala_bagian', $traveler, $turn);
        $checker = $this->others('admin_perjalanan_dinas', $traveler, $turn) ?? $this->others('kasubbag', $traveler, $turn);
        $treasurer = $this->pick('bendahara', $turn);
        $daysSinceReturn = $end->lt($this->now) ? (int) $end->diffInDays($this->now) : -1;
        $status = match (true) {
            $daysSinceReturn > 8 && $treasurer !== null => 'completed',
            $daysSinceReturn > 3 => 'reported',
            $day->gt($this->now->addDays(7)) && $turn % 4 === 0 => 'submitted',
            $day->gt($this->now->addDays(7)) && $turn % 4 === 1 => 'verified',
            default => 'approved',
        };
        $createdAt = $this->createdAt($start, 8, $n);
        $verifiedAt = $this->after($createdAt, 20);
        $approvedAt = $this->after($createdAt, 44);
        $isApproved = ! in_array($status, ['submitted', 'verified'], true);
        $isReported = in_array($status, ['reported', 'completed'], true);

        $travel = $this->make(OfficialTravelRequest::class, [
            'request_number' => $number, 'requester_user_id' => $traveler->id, 'purpose' => $purpose, 'destination' => $city, 'province' => $province, 'departure_at' => $start, 'return_at' => $end, 'transport_mode' => $transport,
            'basis' => 'Undangan '.self::SENDERS[$turn % 7], 'purpose_type' => 'duty', 'scope' => 'outside', 'status' => $status,
        ] + ($status !== 'submitted' ? ['verified_by_user_id' => $checker->id, 'verified_at' => $verifiedAt] : [])
          + ($isApproved ? ['approved_by' => $head->id, 'approved_at' => $approvedAt, 'assignment_number' => sprintf('090/DEMO-%s/%s/%d', $day->format('ymd'), config('travel.office_code'), $day->year)] : [])
          + ($isReported ? ['actual_return_at' => $end, 'report_notes' => 'Kegiatan diikuti sampai selesai. Hasilnya dilaporkan kepada pimpinan.', 'reported_at' => $this->after($end, 40)] : []), $createdAt);

        $tier = match (true) {
            $this->role('kepala_bagian')->contains($traveler) => 'eselon_3a',
            $this->role('kasubbag')->contains($traveler) => 'eselon_4a',
            default => 'gol_3',
        };
        $plan = TravelCost::plan($travel, $tier, 'hotel', $fare);
        $person = new OfficialTravelParticipant(['user_id' => $traveler->id, 'participant_name' => $traveler->name, 'participant_role' => 'leader', 'position' => $traveler->position, 'employee_number' => $traveler->employee_number, 'tier' => $tier, 'lodging_mode' => 'hotel'] + $plan);
        if ($isReported) {
            $person->fill(TravelCost::actual($travel, $person, $end, $fare - 50000, $plan['lodging_amount'] - 100000));
        }
        $travel->participants()->save($person);
        if (! $isApproved) {
            return;
        }

        $this->decide($travel, $head, $approvedAt);
        $isPaid = $treasurer && $start->lte($this->now->addDay());
        $cashStatus = match (true) {
            $status === 'completed' => 'settled',
            $isReported => 'reported',
            $isPaid => 'paid',
            default => 'approved',
        };
        $this->make(CashRequest::class, [
            'request_number' => $this->number('UANG', $day, 'PD'), 'requester_user_id' => $traveler->id, 'kind' => 'advance', 'purpose' => 'Perjalanan dinas ke '.$city.': '.$purpose, 'basis' => 'Surat tugas '.$travel->assignment_number,
            'amount' => $person->total(), 'needed_on' => $day->toDateString(), 'status' => $cashStatus, 'approved_by' => $head->id, 'approved_at' => $approvedAt, 'official_travel_request_id' => $travel->id,
        ] + ($isPaid ? $this->payment($start->subDay()->max($approvedAt)->min($this->now), $treasurer, $number) : [])
          + ($isReported ? ['used_amount' => $person->total('used'), 'report_notes' => 'Sesuai bukti perjalanan.', 'reported_at' => $this->after($end, 40)] : [])
          + ($cashStatus === 'settled' ? ['settled_on' => $end->addDays(5)->toDateString(), 'settlement_reference' => 'STS-'.$number, 'settled_by_user_id' => $treasurer->id] : []), $approvedAt);
    }

    private function cash(CarbonImmutable $day, int $n): void
    {
        $number = $this->number('UANG', $day, 1);
        $head = $this->pick('kepala_bagian', $n);
        $treasurer = $this->pick('bendahara', $n);
        if (! $treasurer || CashRequest::where('request_number', $number)->exists()) {
            return;
        }
        $requester = $this->requester('Pengajuan Uang', $n);
        $age = (int) $day->diffInDays($this->now->startOfDay(), false);
        $status = match (true) {
            $age > 10 => $n % 11 === 0 ? 'rejected' : 'settled',
            $age > 6 => 'reported',
            $age > 1 => 'paid',
            $age < -5 && $n % 4 === 0 => 'submitted',
            default => 'approved',
        };
        $isPaid = in_array($status, ['paid', 'reported', 'settled'], true);
        $isReported = in_array($status, ['reported', 'settled'], true);
        $amount = 350000 + $n % 9 * 125000;
        $createdAt = $this->createdAt($day->setTime(8, 0), 5, $n);
        $decidedAt = $this->after($createdAt, 24);
        $reason = $status === 'rejected' ? 'Anggaran kegiatan ini sudah habis.' : null;
        $cash = $this->make(CashRequest::class, [
            'request_number' => $number, 'requester_user_id' => $requester->id, 'kind' => 'advance', 'purpose' => self::CASH_PURPOSES[$n % 6], 'basis' => 'DPA Bagian Umum', 'amount' => $amount, 'needed_on' => $day->toDateString(),
            'status' => $status, 'rejection_reason' => $reason,
        ] + ($isPaid || $status === 'approved' ? ['approved_by' => $head->id, 'approved_at' => $decidedAt] : [])
          + ($isPaid ? $this->payment($day->setTime(9, 0), $treasurer, $number) : [])
          + ($isReported ? ['used_amount' => $amount - $n % 4 * 15000, 'report_notes' => 'Bukti belanja terlampir pada berkas fisik.', 'reported_at' => $day->addDays(4)->setTime(10, 0)] : [])
          + ($status === 'settled' ? ['settled_on' => $day->addDays(6)->toDateString(), 'settlement_reference' => 'STS-'.$number, 'settled_by_user_id' => $treasurer->id] : []), $createdAt);
        if ($status !== 'submitted') {
            $this->decide($cash, $head, $decidedAt, $reason);
        }
    }

    private function payment(CarbonImmutable $at, User $treasurer, string $number): array
    {
        return ['paid_on' => $at->toDateString(), 'payment_reference' => 'BKU-'.$number, 'paid_by_user_id' => $treasurer->id];
    }

    // ---------------------------------------------------------------- inventaris, stok, barang daerah

    private function loan(CarbonImmutable $day, int $n): void
    {
        $number = $this->number('LOAN', $day, 1);
        [$start, $due] = [$day->setTime(8, 0), $day->addDay()->setTime(16, 0)];
        $asset = AssetLoan::where('loan_number', $number)->exists() ? null : $this->assets->skip($n % max(1, $this->assets->count()))->concat($this->assets)
            ->first(fn (Asset $asset) => $asset->status === 'available' && ! AssetLoan::where('asset_id', $asset->id)->whereIn('status', ['approved', 'issued'])->where('starts_at', '<', $due)->where('expected_return_at', '>', $start)->exists());
        if (! $asset) {
            return;
        }
        $requester = $this->requester('Pinjam Aset', $n);
        $official = $this->official($n, $requester);
        $isOverdue = (int) $day->diffInDays($this->now->startOfDay(), false) === 4;
        $createdAt = $this->createdAt($start, 3, $n + 2);
        $stage = match (true) {
            $isOverdue, $start->lte($this->now) && $due->gt($this->now) => ['status' => 'issued', 'issued_at' => $start],
            $due->lte($this->now) => ['status' => 'returned', 'issued_at' => $start, 'returned_at' => $due->subHours(2), 'return_condition' => 'good'],
            $n % 4 === 0 && $day->gt($this->now->addDays(2)) => ['status' => 'submitted'],
            default => ['status' => 'approved'],
        };
        $loan = $this->make(AssetLoan::class, $stage + [
            'loan_number' => $number, 'asset_id' => $asset->id, 'requester_user_id' => $requester->id, 'starts_at' => $start, 'expected_return_at' => $due, 'purpose' => 'Dipakai untuk '.mb_strtolower(self::BOOKING_PURPOSES[$n % 6]),
        ], $createdAt);
        if ($stage['status'] !== 'submitted') {
            $this->decide($loan, $official, $this->after($createdAt, 12));
        }
        if ($stage['status'] === 'issued') {
            $asset->update(['status' => 'loaned']);
        }
    }

    private function stock(CarbonImmutable $day, int $n): void
    {
        $number = $this->number('ATK', $day, 1);
        if ($this->supplies->isEmpty() || StockRequest::where('request_number', $number)->exists()) {
            return;
        }
        $requester = $this->requester('Minta ATK', $n);
        $official = $this->official($n, $requester);
        $age = (int) $day->diffInDays($this->now->startOfDay(), false);
        $status = match (true) {
            $age > 1 => $n % 8 === 0 ? 'rejected' : 'issued',
            $age < -2 && $n % 4 === 1 => 'submitted',
            default => 'approved',
        };
        $createdAt = $this->createdAt($day->setTime(9, 0), 2, $n + 4);
        $decidedAt = $this->after($createdAt, 8);
        $reason = $status === 'rejected' ? 'Jatah bulan ini sudah diberikan.' : null;
        $request = $this->make(StockRequest::class, [
            'request_number' => $number, 'requester_user_id' => $requester->id, 'purpose' => self::STOCK_PURPOSES[$n % 4], 'needed_at' => $day->setTime(9, 0), 'status' => $status, 'rejection_reason' => $reason,
        ] + (in_array($status, ['approved', 'issued'], true) ? ['approved_by' => $official->id, 'approved_at' => $decidedAt] : []), $createdAt);
        if ($status !== 'submitted') {
            $this->decide($request, $official, $decidedAt, $reason);
        }
        $keeper = $this->pick('admin_inventaris', $n) ?? $official;
        foreach ([$n, $n + 7] as $k => $offset) {
            $item = $this->supplies[$offset % $this->supplies->count()];
            $quantity = 1 + ($n + $k) % 3;
            $request->items()->updateOrCreate(['supply_item_id' => $item->id], [
                'requested_quantity' => $quantity, 'approved_quantity' => in_array($status, ['approved', 'issued'], true) ? $quantity : null, 'issued_quantity' => $status === 'issued' ? $quantity : 0,
            ]);
        }
        if ($status !== 'issued') {
            return;
        }
        foreach ($request->items()->with('supplyItem')->get() as $line) {
            if ($line->supplyItem->current_stock - $line->requested_quantity <= $line->supplyItem->minimum_stock) {
                $this->moveStock($line->supply_item_id, 'in', 50, $keeper, $day, 'Pengadaan DEMO');
            }
            $this->moveStock($line->supply_item_id, 'out', -(float) $line->requested_quantity, $keeper, $day, null, $request);
        }
    }

    private function moveStock(int $itemId, string $type, float $quantity, User $keeper, CarbonImmutable $day, ?string $note, ?StockRequest $request = null): void
    {
        StockLedger::move($itemId, $type, $quantity, $keeper, $note, $request);
        StockTransaction::where('supply_item_id', $itemId)->latest('id')->limit(1)->update(['created_at' => $day->setTime(10, 0)->min($this->now)]);
    }

    private function regionalAsset(CarbonImmutable $day, int $n): void
    {
        $document = 'BAST-DEMO/'.$day->format('ymd');
        if (BmdAsset::where('acquisition_document', $document)->exists()) {
            return;
        }
        [$name, $value] = self::REGIONAL_ASSETS[$n % 5];
        $room = $this->rooms->isEmpty() ? null : $this->rooms[$n % $this->rooms->count()];
        $createdAt = $day->setTime(11, 0)->min($this->now);
        $asset = $this->make(BmdAsset::class, [
            'bmd_code' => BmdAsset::nextNibar('1.3.2.10.01.02.002', $day->year), 'group_code' => '1.3.2', 'item_code' => '1.3.2.10.01.02.002', 'name' => $name, 'acquisition_method' => 'purchase', 'acquired_on' => $day->toDateString(),
            'acquisition_document' => $document, 'is_capitalized' => true, 'year_acquired' => $day->year, 'acquisition_value' => $value, 'organizational_unit_id' => $this->units->isEmpty() ? null : $this->units[$n % $this->units->count()]->id,
            'room_id' => $room?->id, 'condition' => $n % 7 ? 'good' : 'minor_damage', 'bmd_status' => 'active', 'last_inventoried_on' => $day->toDateString(),
        ], $createdAt);
        $asset->transactions()->update(['created_at' => $createdAt, 'user_id' => $this->pick('pengurus_bmd', $n)?->id]);
    }

    // ---------------------------------------------------------------- persuratan dan arsip

    private function letters(CarbonImmutable $day, int $n): void
    {
        $clerk = $this->pick('admin_persuratan', $n) ?? $this->pick('kasubbag', $n);
        $head = $this->pick('kepala_bagian', $n);
        $age = (int) $day->diffInDays($this->now->startOfDay());

        foreach (range(0, $day->isWeekend() ? 0 : 2) as $k) {
            $external = 'DEMO/'.$day->format('ymd').'/'.($k + 1);
            if (IncomingLetter::where('external_letter_number', $external)->exists()) {
                continue;
            }
            $receivedAt = $day->setTime(8 + $k, 15)->min($this->now);
            $status = match (true) {
                $age > 12 => $k === 2 ? 'completed' : 'archived',
                $age > 0 => 'in_process',
                default => $k === 0 ? 'registered' : 'awaiting_direction',
            };
            $subject = self::LETTERS[($n + $k) % 8];
            $completedAt = in_array($status, ['completed', 'archived'], true) ? $day->addDays(5)->setTime(14, 0) : null;
            $letter = $this->make(IncomingLetter::class, [
                'register_year' => $day->year, 'agenda_sequence' => (int) IncomingLetter::where('register_year', $day->year)->max('agenda_sequence') + 1, 'external_letter_number' => $external, 'letter_date' => $day->subDays(2)->toDateString(),
                'received_at' => $receivedAt, 'sender_name' => self::SENDERS[($n + $k) % 7], 'sender_organization' => 'Pemerintah Kabupaten Probolinggo', 'subject' => $subject, 'summary' => $subject.' untuk ditindaklanjuti Bagian Umum.',
                'urgency' => ['normal', 'urgent', 'normal'][$k], 'registered_by_user_id' => $clerk->id, 'directed_to_user_id' => $status === 'registered' ? null : $head->id,
                'forwarded_at' => $status === 'registered' ? null : $receivedAt->addMinutes(40)->min($this->now), 'completed_at' => $completedAt, 'status' => $status,
            ], $receivedAt);
            if (! in_array($status, ['registered', 'awaiting_direction'], true)) {
                $this->dispose($letter, $head, $day, $n + $k, $age, $completedAt);
            }
            if ($status === 'archived' && $k === 0) {
                $this->archive($letter, $completedAt->addDay(), $n);
            }
        }

        foreach ($day->isWeekend() ? [] : [0, 1] as $k) {
            $mark = 'DEMO-'.$day->format('ymd').'-'.($k + 1);
            if (OutgoingLetter::where('body_summary', 'like', "%({$mark})")->exists()) {
                continue;
            }
            $createdAt = $day->setTime(10 + $k, 0)->min($this->now);
            $status = match (true) {
                $age > 3 => 'sent',
                $age > 1 => $k ? 'returned' : 'approved',
                default => $k ? 'draft' : 'submitted',
            };
            $isReviewed = in_array($status, ['sent', 'approved', 'returned'], true);
            $subject = ['Balasan ', 'Tindak lanjut '][$k].mb_strtolower(self::LETTERS[($n + $k) % 8]);
            $letter = $this->make(OutgoingLetter::class, [
                'register_year' => $day->year, 'agenda_sequence' => (int) OutgoingLetter::where('register_year', $day->year)->max('agenda_sequence') + 1, 'subject' => $subject, 'recipient_name' => self::SENDERS[($n + $k) % 7],
                'body_summary' => $subject.' ('.$mark.')', 'created_by_user_id' => $clerk->id, 'status' => $status, 'letter_date' => $day->toDateString(),
                'official_letter_number' => in_array($status, ['sent', 'approved'], true) ? '005/'.$mark.'/426/'.$day->year : null, 'submitted_at' => $status === 'draft' ? null : $this->after($createdAt, 1),
            ] + ($isReviewed ? ['reviewed_by_user_id' => $head->id, 'reviewed_at' => $this->after($createdAt, 24), 'review_note' => $status === 'returned' ? 'Perbaiki tanggal dan tembusannya.' : null] : [])
              + ($status === 'sent' ? ['sent_at' => $this->after($createdAt, 48)] : []), $createdAt);
            if ($status === 'sent' && $k === 0 && $age > 12) {
                $this->archive($letter, $createdAt->addDays(5), $n);
            }
        }
    }

    /**
     * Kabag meneruskan ke Kasubbag, lalu Kasubbag membaginya ke dua petugas.
     * Tenggatnya disebar sampai bulan depan supaya setiap hari ada yang jatuh tempo.
     */
    private function dispose(IncomingLetter $letter, User $head, CarbonImmutable $day, int $n, int $age, ?CarbonImmutable $completedAt): void
    {
        $chief = $this->pick('kasubbag', $n);
        $review = fn (User $reviewer) => $completedAt ? ['status' => 'approved', 'submitted_at' => $completedAt->subDay(), 'reviewed_at' => $completedAt, 'reviewed_by' => $reviewer->id] : [];
        $urgent = $letter->urgency === 'urgent' ? 'urgent' : 'normal';
        $top = $this->make(LetterDisposition::class, $review($head) + [
            'incoming_letter_id' => $letter->id, 'from_user_id' => $head->id, 'to_user_id' => $chief->id, 'instruction' => 'Pelajari dan tindak lanjuti sesuai ketentuan.', 'priority' => $urgent,
            'due_at' => $completedAt ?? $day->addDays(45)->setTime(16, 0), 'status' => 'delegated',
        ], $day->setTime(11, 0));
        $this->progress($top, $chief, $completedAt ? 'approved' : 'delegated', $completedAt ? 'Sudah selesai.' : 'Diteruskan ke petugas.', $completedAt ?? $day->setTime(13, 0));

        foreach ([0, 1] as $k) {
            $recipient = $this->staff()[$this->recipientTurn % $this->staff()->count()];
            $dueIn = 5 + $this->recipientTurn % 38;
            $this->recipientTurn++;
            $status = $age <= 3 ? 'assigned' : ($k === 0 && $age > 8 ? 'submitted' : 'in_progress');
            $disposition = $this->make(LetterDisposition::class, $review($chief) + [
                'parent_disposition_id' => $top->id, 'incoming_letter_id' => $letter->id, 'from_user_id' => $chief->id, 'to_user_id' => $recipient->id, 'priority' => $urgent,
                'instruction' => $k ? 'Siapkan data pendukung dan laporkan hasilnya.' : 'Susun tanggapan lalu serahkan untuk diperiksa.', 'status' => $status,
                'due_at' => $completedAt ?? $this->now->addDays($dueIn)->setTime(16, 0), 'submitted_at' => $status === 'submitted' ? $day->addDays(7)->setTime(15, 0) : null,
            ], $day->setTime(13, 0));
            if ($disposition->status !== 'assigned') {
                $this->progress($disposition, $recipient, $disposition->status, $completedAt ? 'Pekerjaan selesai dan sudah diperiksa.' : 'Sedang dikerjakan.', $completedAt?->subDay() ?? $day->addDays(2)->setTime(10, 0)->min($this->now));
            }
        }
    }

    private function progress(LetterDisposition $disposition, User $user, string $status, string $note, CarbonImmutable $at): void
    {
        $this->make(LetterDispositionUpdate::class, ['letter_disposition_id' => $disposition->id, 'updated_by_user_id' => $user->id, 'status' => $status, 'progress_note' => $note], $at);
    }

    private function archive(IncomingLetter|OutgoingLetter $letter, CarbonImmutable $at, int $n): void
    {
        $archivist = $this->pick('petugas_arsip', $n);
        if (! $archivist || $this->classifications->isEmpty()) {
            return;
        }
        $record = $this->make(ArchiveRecord::class, [
            'archive_code' => ArchiveRecord::nextCode(), 'archive_classification_id' => $this->classifications[$n % $this->classifications->count()]->id, 'title' => $letter->subject, 'description' => 'Data contoh DEMO.',
            'source_type' => $letter::class, 'source_id' => $letter->id, 'record_date' => $letter->letter_date, 'archive_status' => 'active', 'physical_location' => 'Rak '.chr(65 + $n % 4).', Boks '.(1 + $n % 12), 'registered_by_user_id' => $archivist->id,
        ], $at->min($this->now));
        $record->refreshRetention();
        $record->save();
    }

    // ---------------------------------------------------------------- pembantu

    private function number(string $prefix, CarbonImmutable $day, int|string $suffix): string
    {
        return "{$prefix}-DEMO-{$day->format('ymd')}-{$suffix}";
    }

    /**
     * @template T of Model
     *
     * @param  class-string<T>  $class
     * @return T
     */
    private function make(string $class, array $data, CarbonImmutable $at): Model
    {
        $model = new $class($data);
        $model->timestamps = false;
        $model->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
        $this->created++;

        return $model;
    }

    private function decide(Model $subject, User $official, CarbonImmutable $at, ?string $rejection = null): void
    {
        $this->make(ApprovalLog::class, ['subject_type' => $subject::class, 'subject_id' => $subject->getKey(), 'approver_user_id' => $official->id, 'decision' => $rejection ? 'rejected' : 'approved', 'note' => $rejection], $at);
    }

    /** Waktu pengajuan: beberapa hari sebelum jadwalnya, atau disebar di 28 hari terakhir bila jadwalnya masih jauh. */
    private function createdAt(CarbonImmutable $start, int $lead, int $n): CarbonImmutable
    {
        $at = $start->subDays($lead)->setTime(8 + $n % 8, $n * 7 % 60);

        return $at->lt($this->now->subDay()) ? $at : $this->now->subDays(2 + $n * 5 % 27)->setTime(8 + $n % 8, $n * 7 % 60);
    }

    private function after(\DateTimeInterface $at, int $hours): CarbonImmutable
    {
        return CarbonImmutable::instance($at)->addHours($hours)->min($this->now);
    }

    /** @return Collection<int, User> */
    private function role(string $code): Collection
    {
        return $this->users[$code] ??= User::withStatus('active')->whereHas('roles', fn ($q) => $q->where('code', $code)->whereNull('user_roles.revoked_at'))->orderBy('id')->get();
    }

    private function pick(string $code, int $turn): ?User
    {
        $people = $this->role($code);

        return $people->isEmpty() ? null : $people[$turn % $people->count()];
    }

    /** Orang lain dengan role ini, karena pemohon tidak boleh memeriksa atau memutuskan pengajuannya sendiri. */
    private function others(string $code, User $except, int $turn): ?User
    {
        $people = $this->role($code)->reject(fn (User $user) => $user->is($except))->values();

        return $people->isEmpty() ? null : $people[$turn % $people->count()];
    }

    private function official(int $turn, User $except): User
    {
        return $this->others($turn % 2 ? 'kasubbag' : 'kepala_bagian', $except, $turn) ?? $this->others($turn % 2 ? 'kepala_bagian' : 'kasubbag', $except, $turn);
    }

    /** Pemohon: bergantian antara pegawai dan role lain yang memang punya menu pengajuan ini. */
    private function requester(string $menu, int $turn): User
    {
        $others = $this->users['menu:'.$menu] ??= collect(['kasubbag', 'kepala_bagian', 'admin_persuratan', 'admin_inventaris', 'admin_kendaraan', 'admin_fasilitas', 'admin_protokol', 'admin_perjalanan_dinas', 'petugas_arsip', 'pengurus_bmd', 'bendahara', 'pengemudi'])
            ->filter(fn (string $code) => in_array($menu, RequestMenus::labelsFor($code), true))->flatMap(fn (string $code) => $this->role($code))->unique('id')
            ->sortBy(fn (User $user) => md5((string) $user->id))->values();

        return $turn % 2 === 0 || $others->isEmpty() ? $this->pick('pegawai', intdiv($turn, 2)) : $others[intdiv($turn, 2) % $others->count()];
    }

    /** @return Collection<int, User> */
    private function staff(): Collection
    {
        return $this->users['staff'] ??= collect(['pegawai', 'pengemudi', 'admin_inventaris', 'petugas_arsip', 'admin_kendaraan', 'admin_fasilitas', 'admin_protokol', 'admin_perjalanan_dinas', 'pengurus_bmd', 'bendahara'])
            ->flatMap(fn (string $code) => $this->role($code))->reject(fn (User $user) => $user->hasRole('super_admin'))->unique('id')->sortBy(fn (User $user) => md5((string) $user->id))->values();
    }

    private function freeRoom(int $turn, CarbonImmutable $start, CarbonImmutable $end): ?Room
    {
        if ($this->rooms->isEmpty()) {
            return null;
        }
        $busy = RoomBooking::whereIn('status', [...RoomBooking::HOLDING_STATUSES, 'completed'])->overlapping($start, $end)->pluck('room_id')
            ->merge(Event::where('status', 'submitted')->where('starts_at', '<', $end)->where('ends_at', '>', $start)->pluck('room_id'));

        return $this->rooms->skip($turn % $this->rooms->count())->concat($this->rooms)->first(fn (Room $room) => ! $busy->contains($room->id));
    }

    private function tripClashes(User $driver, Vehicle $vehicle, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        return VehicleAssignment::released()->where('status', '!=', 'declined')->where('planned_start_at', '<', $end)->where('planned_end_at', '>', $start)
            ->where(fn ($q) => $q->where('driver_user_id', $driver->id)->orWhere('vehicle_id', $vehicle->id))->exists();
    }

    private function isTravelling(User $user, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        return OfficialTravelRequest::involving($user)->whereNotIn('status', ['rejected', 'cancelled'])->where('departure_at', '<', $end)->where('return_at', '>', $start)->exists();
    }
}
