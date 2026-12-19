<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomBookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;

    private User $official;

    private User $admin;

    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->employee = $this->userWithRole('pegawai');
        $this->official = $this->userWithRole('kasubbag');
        $this->admin = $this->userWithRole('admin_fasilitas');
        $this->room = $this->room('Ruang A');
    }

    private function userWithRole(string $code): User
    {
        $role = Role::firstOrCreate(['code' => $code], ['name' => $code, 'is_active' => true]);
        $user = User::factory()->create();
        $user->roles()->attach($role->id, ['valid_from' => now()->subDay()]);

        return $user;
    }

    private function room(string $name, int $capacity = 20): Room
    {
        return Room::create(['room_code' => $name, 'name' => $name, 'capacity' => $capacity, 'room_type' => 'meeting', 'status' => 'active']);
    }

    /** @return array<string, mixed> */
    private function form(array $overrides = []): array
    {
        return $overrides + ['room_id' => $this->room->id, 'purpose' => 'Rapat anggaran', 'attendee_count' => 10, 'needs' => 'Kursi bentuk U',
            'starts_at' => now()->addDay()->setTime(9, 0)->format('Y-m-d\TH:i'), 'ends_at' => now()->addDay()->setTime(11, 0)->format('Y-m-d\TH:i')];
    }

    private function book(array $overrides = []): RoomBooking
    {
        $this->actingAs($this->employee)->post(route('pegawai.room-bookings.store'), $this->form($overrides))->assertSessionHasNoErrors();

        return RoomBooking::latest('id')->firstOrFail();
    }

    private function approve(RoomBooking $booking)
    {
        return $this->actingAs($this->official)->post(route('pejabat.approvals.decide', ['room-booking', $booking->id]), ['decision' => 'approve']);
    }

    public function test_booking_goes_from_approval_to_preparation_to_inspection(): void
    {
        $booking = $this->book();
        $this->actingAs($this->admin)->post(route('admin.fasilitas.bookings.prepare', $booking))->assertSessionHas('error');
        $this->approve($booking)->assertSessionHas('success');
        $this->assertSame($this->official->id, (int) $booking->fresh()->approved_by);

        $this->actingAs($this->admin)->get(route('admin.fasilitas.bookings.index'))->assertOk()->assertSee('Tandai Siap');
        $this->get(route('admin.fasilitas.schedule.index', ['date' => $booking->starts_at->toDateString()]))->assertOk()->assertSee('Rapat anggaran');
        $this->post(route('admin.fasilitas.bookings.prepare', $booking))->assertSessionHas('success');
        $this->post(route('admin.fasilitas.bookings.complete', $booking), ['return_condition' => 'good'])->assertSessionHas('error');
        $this->actingAs($this->employee)->get(route('pegawai.room-bookings.index'))->assertOk()->assertSee('Siap Dipakai');

        $this->travelTo($booking->ends_at->addHour());
        $this->actingAs($this->admin)->get(route('admin.fasilitas.bookings.index', ['status' => 'check']))->assertSee($booking->booking_number);
        $this->get(route('admin.fasilitas.bookings.show', $booking))->assertOk()->assertSee('Kondisi ruangan');
        $complete = route('admin.fasilitas.bookings.complete', $booking);
        $this->post($complete, ['return_condition' => 'needs_repair'])->assertSessionHasErrors('completion_notes');
        $this->post($complete, ['return_condition' => 'needs_repair', 'completion_notes' => 'AC bocor'])->assertSessionHas('success');
        $this->assertSame(['completed', 'maintenance'], [$booking->fresh()->status, $this->room->fresh()->status]);

        $this->actingAs($this->employee)->post(route('pegawai.room-bookings.store'), $this->form())->assertSessionHasErrors('room_id');
        $this->actingAs($this->admin)->post(route('admin.fasilitas.rooms.reopen', $this->room))->assertSessionHas('success');
        $this->assertSame('active', $this->room->fresh()->status);
    }

    public function test_occupied_schedule_is_refused_when_submitted_and_when_approved(): void
    {
        $first = $this->book();
        $second = $this->book();
        $this->approve($first);

        $this->actingAs($this->employee)->post(route('pegawai.room-bookings.store'), $this->form())->assertSessionHasErrors('room_id');
        $this->approve($second)->assertSessionHas('error');
        $this->get(route('pejabat.approvals.index'))->assertOk()->assertSee('BENTROK dengan '.$first->booking_number);
        $this->actingAs($this->employee)->post(route('pegawai.room-bookings.store'), $this->form(['starts_at' => now()->addDay()->setTime(11, 0)->format('Y-m-d\TH:i'), 'ends_at' => now()->addDay()->setTime(12, 0)->format('Y-m-d\TH:i')]))->assertSessionHasNoErrors();
    }

    public function test_past_schedule_cannot_be_approved(): void
    {
        $booking = $this->book();
        $this->travelTo($booking->ends_at->addHour());

        $this->approve($booking)->assertSessionHas('error');
        $this->assertSame('submitted', $booking->fresh()->status);
    }

    public function test_admin_moves_booking_only_to_a_free_room_that_fits(): void
    {
        $booking = $this->book();
        $this->approve($booking);
        $free = $this->room('Ruang B');
        $small = $this->room('Ruang Kecil', 5);
        $move = route('admin.fasilitas.bookings.move', $booking);

        $this->actingAs($this->admin)->get(route('admin.fasilitas.bookings.show', $booking))->assertSee('Ruang B')->assertDontSee('Ruang Kecil');
        $this->post($move, ['room_id' => $small->id, 'move_note' => 'AC rusak'])->assertSessionHas('error');
        $this->post($move, ['room_id' => $free->id, 'move_note' => 'AC rusak'])->assertSessionHas('success');
        $this->assertSame([$free->id, 'approved'], [$booking->fresh()->room_id, $booking->fresh()->status]);
        $this->actingAs($this->employee)->get(route('pegawai.room-bookings.index'))->assertSee('Dipindah dari Ruang A: AC rusak');
    }

    public function test_only_the_requester_can_cancel_before_it_starts(): void
    {
        $booking = $this->book();
        $cancel = route('pegawai.room-bookings.cancel', $booking);
        $this->actingAs($this->userWithRole('pegawai'))->post($cancel)->assertForbidden();
        $this->approve($booking);

        $this->travelTo($booking->starts_at->addMinute());
        $this->actingAs($this->employee)->post($cancel)->assertSessionHas('error');
        $this->travelBack();
        $this->post($cancel)->assertSessionHas('success');
        $this->book();
        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_room_can_be_edited_but_not_retired_while_booked(): void
    {
        $booking = $this->book();
        $this->approve($booking);
        $data = ['room_code' => 'A', 'name' => 'Aula', 'capacity' => 30, 'room_type' => 'auditorium', 'location' => 'Lantai 2'];
        $update = route('admin.fasilitas.rooms.update', $this->room);

        $this->actingAs($this->admin)->get(route('admin.fasilitas.rooms.edit', $this->room))->assertOk();
        $this->put($update, $data + ['status' => 'retired'])->assertSessionHasErrors('status');
        $this->put($update, ['capacity' => 5, 'status' => 'active'] + $data)->assertSessionHasErrors('capacity');
        $this->put($update, $data + ['status' => 'maintenance'])->assertSessionHasNoErrors();
        $this->get(route('admin.fasilitas.rooms.index'))->assertOk()->assertSee('1 booking perlu dipindah');
        $this->post(route('admin.fasilitas.bookings.prepare', $booking))->assertSessionHas('error');
    }
}
