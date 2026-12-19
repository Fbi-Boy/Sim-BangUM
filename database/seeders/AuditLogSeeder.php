<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\ApprovalLog;
use App\Models\ArchiveRecord;
use App\Models\Asset;
use App\Models\AssetLoan;
use App\Models\BmdAsset;
use App\Models\CashRequest;
use App\Models\Event;
use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\OfficialTravelRequest;
use App\Models\OutgoingLetter;
use App\Models\RoomBooking;
use App\Models\SecurityThreat;
use App\Models\StockRequest;
use App\Models\User;
use App\Models\VehicleAssignment;
use App\Models\VehicleExpense;
use App\Support\RequestApproval;
use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Menu Audit Log: jejak aktivitas 30 hari terakhir. Isinya diambil dari data contoh yang benar-benar ada,
 * jadi waktu, pelaku, dan datanya cocok. Jalankan paling akhir.
 */
class AuditLogSeeder extends Seeder
{
    use SeedsDemoData;

    private const HISTORY_DAYS = 30;

    /** Penanda data contoh, supaya tidak dibuat dua kali. */
    private const AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0 (data contoh)';

    /** @var list<array<string, mixed>> */
    private array $rows = [];

    public function run(): void
    {
        if ($this->skipInProduction()) {
            return;
        }
        if (ActivityLog::where('user_agent', self::AGENT)->exists()) {
            $this->command?->info('Audit log contoh sudah ada.');

            return;
        }
        $this->rows = [];
        $this->logins();
        $this->records();
        $this->attacks();

        foreach (collect($this->rows)->sortBy('created_at')->chunk(300) as $chunk) {
            ActivityLog::insert($chunk->values()->all());
        }
        $this->command?->info('Audit log: '.count($this->rows).' aktivitas.');
    }

    /** Setiap hari sekitar sepertiga pengguna masuk pagi dan keluar sore. */
    private function logins(): void
    {
        $superAdmins = User::whereHas('roles', fn ($q) => $q->where('code', 'super_admin'))->pluck('id')->flip();
        foreach (User::withStatus('active')->orderBy('id')->get() as $user) {
            // Super Admin memakai alamat lokal supaya login pertama di laptop tidak dianggap dari lokasi baru.
            $ip = $superAdmins->has($user->id) ? '127.0.0.1' : '10.20.1.'.(10 + $user->id % 200);
            $last = null;
            for ($ago = self::HISTORY_DAYS; $ago >= 1; $ago--) {
                $day = today()->subDays($ago);
                if ($day->isWeekend() || ($user->id + $ago) % 3) {
                    continue;
                }
                $last = $day->copy()->setTime(7, 10 + $user->id % 45);
                $this->add('auth.login', $user, $user->id, 'Masuk ke aplikasi', $last, $ip);
                $this->add('auth.logout', $user, $user->id, 'Keluar dari aplikasi', $day->copy()->setTime(16, 5 + $user->id % 50), $ip);
            }
            if ($last && ! $user->last_login_at) {
                User::whereKey($user->id)->update(['last_login_at' => $last]);
            }
        }
    }

    private function records(): void
    {
        $recent = fn (string $class, array $with = []) => $class::with($with)->where('created_at', '>=', today()->subDays(self::HISTORY_DAYS))->orderBy('id')->limit(120)->get();

        foreach ($recent(IncomingLetter::class) as $row) {
            $this->add('letter.incoming.created', $row, $row->registered_by_user_id, 'Surat masuk: '.$row->subject, $row->created_at);
        }
        foreach ($recent(OutgoingLetter::class) as $row) {
            $this->add('letter.outgoing.created', $row, $row->created_by_user_id, 'Surat keluar: '.$row->subject, $row->created_at);
            $this->add('letter.outgoing.sent', $row, $row->created_by_user_id, 'Terkirim dengan nomor '.$row->official_letter_number, $row->sent_at);
        }
        foreach ($recent(LetterDisposition::class, ['toUser']) as $row) {
            $this->add('letter.disposition.created', $row, $row->from_user_id, 'Disposisi ke '.$row->toUser?->name, $row->created_at);
        }
        foreach ($recent(ArchiveRecord::class) as $row) {
            $this->add('archive.record.created', $row, $row->registered_by_user_id, 'Arsip: '.$row->title, $row->created_at);
        }
        foreach (ArchiveRecord::whereNotNull('disposed_at')->get() as $row) {
            $this->add('archive.record.disposed', $row, $row->disposed_by_user_id, $row->archive_code.': '.$row->statusLabel(), $row->disposed_at, changes: [['archive_status' => 'active'], ['archive_status' => $row->archive_status]]);
        }
        foreach (ApprovalLog::where('created_at', '>=', today()->subDays(self::HISTORY_DAYS))->latest('id')->limit(250)->get() as $row) {
            $type = array_search($row->subject_type, RequestApproval::TYPES, true);
            $subject = $type ? $row->subject_type::find($row->subject_id) : null;
            if ($subject) {
                $this->add("approval.{$type}.{$row->decision}", $subject, $row->approver_user_id, $this->numberOf($subject).($row->note ? '. '.$row->note : ''), $row->created_at);
            }
        }
        foreach ($recent(AssetLoan::class) as $row) {
            $keeper = $this->person('admin_inventaris', $row->id)->id;
            $this->add('asset_loan.issued', $row, $keeper, 'Aset diserahkan: '.$row->loan_number, $row->issued_at);
            $this->add('asset_loan.returned', $row, $keeper, 'Aset kembali: '.$row->loan_number, $row->returned_at);
        }
        foreach ($recent(StockRequest::class)->where('status', 'issued') as $row) {
            $this->add('stock_request.issued', $row, $this->person('admin_inventaris', $row->id)->id, 'Stok dikeluarkan: '.$row->request_number, $row->needed_at);
        }
        foreach (Asset::where('status', 'maintenance')->get() as $row) {
            $this->add('asset.updated', $row, $row->created_by_user_id, 'Aset diubah: '.$row->asset_code, now()->subDays(3 + $row->id % 20), changes: [['status' => 'available'], ['status' => 'maintenance']]);
        }
        foreach ($recent(BmdAsset::class) as $row) {
            $this->add('bmd.created', $row, $this->person('pengurus_bmd', $row->id)->id, "BMD: {$row->bmd_code} (1 unit)", $row->created_at);
        }
        foreach ($recent(VehicleAssignment::class, ['vehicle', 'driver']) as $row) {
            $this->add('vehicle.assignment.created', $row->request, $row->assigned_by_user_id, "{$row->vehicle?->license_plate} dengan pengemudi {$row->driver?->name}", $row->created_at);
            $this->add('driver.assignment.departed', $row, $row->driver_user_id, 'Km awal: '.$row->odometer_start, $row->actual_start_at);
            $this->add('driver.assignment.returned', $row, $row->driver_user_id, 'Km akhir: '.$row->odometer_end, $row->actual_end_at);
        }
        foreach ($recent(VehicleExpense::class) as $row) {
            $this->add('vehicle.expense.recorded', $row, $row->recorded_by_user_id, VehicleExpense::TYPE_LABELS[$row->type].': '.VehicleExpense::rupiah($row->cost), $row->created_at);
        }
        foreach ($recent(CashRequest::class) as $row) {
            $this->add('cash.request.submitted', $row, $row->requester_user_id, $row->request_number.' diajukan', $row->created_at);
            $this->add('cash.request.paid', $row, $row->paid_by_user_id, $row->request_number.' dibayar dengan bukti '.$row->payment_reference, $row->paid_on?->copy()->setTime(10, 0));
        }
        foreach ($recent(Event::class) as $row) {
            $this->add('event.submitted', $row, $row->coordinator_user_id, $row->title.' diajukan', $row->created_at);
            $this->add('event.completed', $row, $row->coordinator_user_id, $row->title.' selesai', $row->completed_at);
        }
        foreach ($recent(OfficialTravelRequest::class) as $row) {
            $this->add('travel.submitted', $row, $row->requester_user_id, $row->request_number.' diajukan', $row->created_at);
            $this->add('travel.verified', $row, $row->verified_by_user_id, $row->request_number.' diteruskan ke Kepala Bagian', $row->verified_at);
        }
        foreach (RoomBooking::where('status', 'completed')->latest('id')->limit(80)->get() as $row) {
            $this->add('room.booking.completed', $row, $row->completed_by_user_id, $row->booking_number.' selesai. Kondisi baik', $row->completed_at);
        }
    }

    /** Login gagal dari alamat IP pada menu Keamanan Siber, supaya rinciannya punya jejak. */
    private function attacks(): void
    {
        foreach (SecurityThreat::with('user')->get() as $threat) {
            if (in_array($threat->type, ['brute_force', 'password_spraying', 'suspicious_login'], true)) {
                foreach (range(1, min(8, $threat->hits + 3)) as $i) {
                    $target = $threat->user ?? $this->person('pegawai', $i);
                    $this->add('auth.failed', $target, null, 'Login gagal untuk '.$target->email, $threat->last_seen_at->copy()->subMinutes($i), $threat->ip_address);
                }
            }
            if ($threat->handled_by) {
                $this->add('security.'.$threat->status, $threat, $threat->handled_by, $threat->label().' dari '.$threat->ip_address, $threat->handled_at, changes: [['status' => 'open'], ['status' => $threat->status]]);
            }
        }
    }

    private function numberOf(Model $subject): string
    {
        return (string) ($subject->request_number ?? $subject->loan_number ?? $subject->booking_number ?? $subject->event_number ?? $subject->receipt_number ?? '#'.$subject->getKey());
    }

    /**
     * Dilewati bila waktunya kosong, belum terjadi, atau lebih lama dari masa riwayat.
     *
     * @param  array{array<string, mixed>, array<string, mixed>}|null  $changes
     */
    private function add(string $action, ?Model $subject, ?int $actorId, string $description, ?\DateTimeInterface $at, ?string $ip = null, ?array $changes = null): void
    {
        if (! $at || ! $subject || Carbon::instance($at)->isFuture() || Carbon::instance($at)->lt(today()->subDays(self::HISTORY_DAYS + 15))) {
            return;
        }
        $this->rows[] = [
            'actor_user_id' => $actorId, 'action' => $action, 'subject_type' => $subject::class, 'subject_id' => $subject->getKey(), 'description' => Str::limit($description, 490),
            'old_values' => $changes ? json_encode($changes[0]) : null, 'new_values' => $changes ? json_encode($changes[1]) : null,
            'ip_address' => $ip ?? '10.20.1.'.(10 + (int) $actorId % 200), 'user_agent' => self::AGENT, 'created_at' => Carbon::instance($at)->toDateTimeString(),
        ];
    }
}
