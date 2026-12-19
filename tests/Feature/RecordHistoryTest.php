<?php

namespace Tests\Feature;

use App\Models\ApprovalLog;
use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\Role;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use App\Support\RecordHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RecordHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;

    private User $official;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-12-10 08:00');
        $this->employee = User::factory()->create(['name' => 'Budi Pemohon']);
        $this->official = User::factory()->create(['name' => 'Sari Pejabat']);
    }

    private function booking(array $attributes = []): RoomBooking
    {
        $room = Room::create(['room_code' => 'A', 'name' => 'Ruang A', 'capacity' => 20, 'room_type' => 'meeting', 'status' => 'active']);

        return RoomBooking::create($attributes + ['booking_number' => 'RB-1', 'room_id' => $room->id, 'requester_user_id' => $this->employee->id, 'purpose' => 'Rapat anggaran', 'attendee_count' => 5,
            'starts_at' => now()->addDays(2), 'ends_at' => now()->addDays(2)->addHour(), 'status' => 'submitted']);
    }

    public function test_booking_history_lists_every_step_with_the_newest_first(): void
    {
        $booking = $this->booking();
        ApprovalLog::forceCreate(['subject_type' => RoomBooking::class, 'subject_id' => $booking->id, 'approver_user_id' => $this->official->id, 'decision' => 'approved', 'note' => 'Silakan', 'created_at' => now()->addHour()]);
        $booking->update(['status' => 'completed', 'approved_by' => $this->official->id, 'approved_at' => now()->addHour(), 'prepared_at' => now()->addHours(2), 'prepared_by_user_id' => $this->official->id,
            'completed_at' => now()->addDays(3), 'return_condition' => 'needs_repair', 'completion_notes' => 'AC rusak']);

        $history = RecordHistory::for($booking->fresh());

        $this->assertSame(['Selesai diperiksa', 'Ruangan siap dipakai', 'Disetujui', 'Diajukan'], array_column($history, 'name'));
        $this->assertSame([null, 'Sari Pejabat', 'Sari Pejabat', 'Budi Pemohon'], array_column($history, 'by'));
        $this->assertSame('Perlu perbaikan · AC rusak', $history[0]['note']);
        $this->assertSame('Silakan', $history[2]['note']);
    }

    public function test_decision_without_a_log_is_read_from_the_record(): void
    {
        $history = RecordHistory::for($this->booking(['status' => 'rejected', 'rejection_reason' => 'Jadwal bentrok'])->fresh());

        $this->assertSame(['Ditolak', 'Diajukan'], array_column($history, 'name'));
        $this->assertSame('Jadwal bentrok', $history[0]['note']);
    }

    public function test_forwarded_disposition_becomes_a_branch_of_its_parent(): void
    {
        $letter = IncomingLetter::create(['register_year' => 2026, 'agenda_sequence' => 1, 'received_at' => now(), 'sender_name' => 'Dinas', 'subject' => 'Undangan', 'confidentiality' => 'internal', 'urgency' => 'normal',
            'registered_by_user_id' => $this->employee->id, 'status' => 'in_disposition']);
        $base = ['incoming_letter_id' => $letter->id, 'from_user_id' => $this->official->id, 'to_user_id' => $this->employee->id, 'priority' => 'normal', 'status' => 'assigned'];
        $parent = LetterDisposition::create($base + ['instruction' => 'Tindak lanjuti']);
        LetterDisposition::create($base + ['instruction' => 'Siapkan bahan', 'parent_disposition_id' => $parent->id]);

        $history = RecordHistory::for($letter->fresh());

        $this->assertSame(['Siapkan bahan' => 1, 'Tindak lanjuti' => 0], collect($history)->whereNotNull('note')->pluck('depth', 'note')->all());
        $this->assertSame('Surat diregistrasi', end($history)['name']);
    }

    public function test_detail_page_shows_the_history(): void
    {
        $role = Role::create(['code' => 'admin_fasilitas', 'name' => 'Admin Fasilitas', 'is_active' => true]);
        $this->official->roles()->attach($role->id, ['valid_from' => now()->subDay()]);

        $this->actingAs($this->official)->get(route('admin.fasilitas.bookings.show', $this->booking()))
            ->assertOk()->assertSeeInOrder(['Data Booking', 'Riwayat Booking (1)', 'Diajukan']);
    }
}
