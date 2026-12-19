<?php

namespace Database\Seeders;

use App\Models\ApprovalLog;
use App\Models\Asset;
use App\Models\AssetLoan;
use App\Models\CashRequest;
use App\Models\Event;
use App\Models\OfficialTravelRequest;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\StockRequest;
use App\Models\SupplyItem;
use App\Models\User;
use App\Models\VehicleAssignment;
use App\Models\VehicleExpense;
use App\Models\VehicleRequest;
use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Menu Pengajuan Saya, Protokol, Perjalanan Dinas, dan Keuangan: contoh yang ditolak, dibatalkan, dan ganti uang pribadi.
 * Pengajuan yang berjalan normal dibuat DailyActivitySeeder.
 */
class PengajuanSeeder extends Seeder
{
    use SeedsDemoData;

    private const CASES_PER_MENU = 6;

    public function run(): void
    {
        if ($this->skipInProduction()) {
            return;
        }
        $assets = Asset::orderBy('id')->get();
        $rooms = Room::where('status', 'active')->orderBy('id')->get();
        $supplies = SupplyItem::orderBy('id')->get();
        $total = 0;

        for ($i = 0; $i < self::CASES_PER_MENU; $i++) {
            $status = $i % 2 ? 'cancelled' : 'rejected';
            $at = now()->subDays(6 + $i * 4)->setTime(9 + $i, 20);
            $start = $at->copy()->addDays(5)->setTime(9, 0);
            $owner = $this->person('pegawai', $i);
            $number = fn (string $prefix) => sprintf('%s-CONTOH-%02d', $prefix, $i + 1);
            $common = ['requester_user_id' => $owner->id, 'status' => $status];

            $made = array_filter([
                $assets->isEmpty() ? null : $this->closed(AssetLoan::class, ['loan_number' => $number('LOAN')], $common + [
                    'asset_id' => $assets[$i % $assets->count()]->id, 'starts_at' => $start, 'expected_return_at' => $start->copy()->addDays(2), 'purpose' => 'Dokumentasi kegiatan lapangan',
                ], $i, $at, 'Aset sedang dipakai kegiatan lain.'),
                $this->closed(VehicleRequest::class, ['request_number' => $number('VR')], $common + [
                    'purpose' => 'Koordinasi ke kecamatan', 'destination' => ['Kecamatan Maron', 'Kecamatan Leces', 'Kecamatan Tongas'][$i % 3], 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(5), 'passenger_count' => 3,
                ], $i, $at, 'Semua kendaraan sudah terjadwal.'),
                $rooms->isEmpty() ? null : $this->closed(RoomBooking::class, ['booking_number' => $number('RB')], $common + [
                    'room_id' => $rooms[$i % $rooms->count()]->id, 'purpose' => 'Rapat persiapan kegiatan', 'attendee_count' => 8, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2),
                ], $i, $at, 'Ruangan dipakai rapat pimpinan.'),
                $this->closed(Event::class, ['event_number' => $number('EVT')], [
                    'title' => ['Sosialisasi layanan umum', 'Lomba kebersihan kantor', 'Kunjungan sekolah'][$i % 3], 'event_type' => $i % 3 === 2 ? 'kunjungan' : 'lainnya', 'coordinator_user_id' => $this->person('admin_protokol', $i)->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(3),
                    'location' => 'Halaman Kantor Bupati', 'description' => 'Contoh kegiatan yang tidak jadi dilaksanakan.', 'basis' => 'Agenda kerja Bagian Umum', 'attendee_count' => 40, 'status' => $status,
                ], $i, $at, 'Jadwalnya bersamaan dengan upacara.'),
                $this->closed(CashRequest::class, ['request_number' => $number('UANG')], $common + [
                    'kind' => 'reimburse', 'purpose' => ['Pembelian materai', 'Parkir kendaraan tamu', 'Fotokopi mendesak'][$i % 3], 'basis' => 'Perintah lisan pimpinan', 'amount' => 45000 + $i * 20000,
                ], $i, $at, 'Nota tidak terbaca.'),
            ]);
            if ($request = $this->closed(StockRequest::class, ['request_number' => $number('ATK')], $common + ['purpose' => 'Kebutuhan rapat mendadak', 'needed_at' => $start], $i, $at, 'Stok disimpan untuk kebutuhan pelayanan.')) {
                $made[] = $request;
                if ($supplies->isNotEmpty()) {
                    $request->items()->create(['supply_item_id' => $supplies[$i % $supplies->count()]->id, 'requested_quantity' => 2 + $i]);
                }
            }
            if ($travel = $this->closed(OfficialTravelRequest::class, ['request_number' => $number('PD')], $common + [
                'purpose' => 'Konsultasi tata naskah dinas', 'destination' => ['Surabaya', 'Malang', 'Jember'][$i % 3], 'province' => 'Jawa Timur', 'departure_at' => $start, 'return_at' => $start->copy()->addDay()->setTime(17, 0),
                'transport_mode' => 'darat', 'basis' => 'Undangan konsultasi', 'purpose_type' => 'duty', 'scope' => 'outside',
            ], $i, $at, 'Surat undangan belum dilampirkan.')) {
                $made[] = $travel;
                $travel->participants()->create(['user_id' => $owner->id, 'participant_name' => $owner->name, 'participant_role' => 'leader', 'position' => $owner->position, 'employee_number' => $owner->employee_number]);
            }
            $total += count($made);
        }

        $total += $this->reimbursements() + $this->rejectedExpenses();
        $this->command?->info("Pengajuan ditolak, dibatalkan, dan ganti uang: {$total} data baru.");
    }

    /**
     * @template T of Model
     *
     * @param  class-string<T>  $class
     * @param  array<string, string>  $unique
     * @param  array<string, mixed>  $data
     * @return T|null
     */
    private function closed(string $class, array $unique, array $data, int $i, Carbon $at, string $reason): ?Model
    {
        $note = $data['status'] === 'cancelled' ? 'Kegiatannya tidak jadi dilaksanakan.' : $reason;
        $model = $this->createOnce($class, $unique, $data + ($class === AssetLoan::class ? [] : ['rejection_reason' => $note]), $at);
        if ($model) {
            $this->decide($model, $this->person('kepala_bagian', $i), $data['status'], $note, $at->copy()->addDay());
        }

        return $model;
    }

    /** Ganti uang pribadi yang disetujui, menunggu, dan sudah dibayar. */
    private function reimbursements(): int
    {
        $created = 0;
        foreach (['submitted', 'approved', 'settled', 'submitted', 'approved', 'settled'] as $i => $status) {
            $at = now()->subDays(2 + $i * 3)->setTime(10, 15);
            $amount = 85000 + $i * 32500;
            $head = $this->person('kepala_bagian', $i);
            $treasurer = $this->person('bendahara', $i);
            $cash = $this->createOnce(CashRequest::class, ['request_number' => sprintf('UANG-GANTI-%02d', $i + 1)], [
                'requester_user_id' => $this->person('pegawai', $i + 2)->id, 'kind' => 'reimburse', 'purpose' => ['Air minum rapat mendadak', 'Baterai mikrofon', 'Cetak spanduk kecil'][$i % 3], 'basis' => 'Nota toko', 'amount' => $amount, 'status' => $status,
            ] + ($status === 'submitted' ? [] : ['approved_by' => $head->id, 'approved_at' => $at->copy()->addDay()])
              + ($status === 'settled' ? ['paid_on' => $at->copy()->addDays(2)->toDateString(), 'payment_reference' => sprintf('BKU-GANTI-%02d', $i + 1), 'paid_by_user_id' => $treasurer->id, 'used_amount' => $amount, 'settled_on' => $at->copy()->addDays(2)->toDateString(), 'settled_by_user_id' => $treasurer->id] : []), $at);
            if (! $cash) {
                continue;
            }
            $created++;
            $this->attachPdf($cash, $cash->requester, 'Nota '.$cash->purpose, ['Nomor pengajuan: '.$cash->request_number, 'Jumlah: '.VehicleExpense::rupiah($amount)]);
            if ($status !== 'submitted') {
                $this->decide($cash, $head, 'approved', null, $at->copy()->addDay());
            }
        }

        return $created;
    }

    /** Struk pengemudi yang ditolak admin kendaraan. */
    private function rejectedExpenses(): int
    {
        $created = 0;
        foreach (VehicleAssignment::where('status', 'returned')->latest('planned_end_at')->limit(4)->get() as $i => $trip) {
            $at = Carbon::parse($trip->planned_end_at)->min(now());
            $created += (int) (bool) $this->createOnce(VehicleExpense::class, ['receipt_number' => sprintf('STRUK-CONTOH-%02d', $i + 1)], [
                'vehicle_id' => $trip->vehicle_id, 'vehicle_assignment_id' => $trip->id, 'recorded_by_user_id' => $trip->driver_user_id, 'type' => $i % 2 ? 'repair' : 'other', 'spent_on' => $at->toDateString(), 'cost' => 60000 + $i * 15000,
                'vendor' => 'Toko Contoh', 'description' => $i % 2 ? 'Tambal ban' : 'Cuci mobil', 'odometer' => $trip->odometer_end, 'no_receipt_reason' => 'Struk hilang.', 'status' => 'rejected', 'rejection_reason' => 'Foto struk tidak terbaca',
                'verified_by_user_id' => $this->person('admin_kendaraan', $i)->id, 'verified_at' => $at,
            ], $at);
        }

        return $created;
    }

    private function decide(Model $subject, User $official, string $decision, ?string $note, Carbon $at): void
    {
        $this->createAt(ApprovalLog::class, ['subject_type' => $subject::class, 'subject_id' => $subject->getKey(), 'approver_user_id' => $official->id, 'decision' => $decision, 'note' => $note], $at);
    }
}
