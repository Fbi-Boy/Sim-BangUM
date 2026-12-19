<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Role;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use App\Support\RequestApproval;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $official;

    private User $staff;

    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = $this->userWithRole('admin_protokol');
        $this->official = $this->userWithRole('kasubbag');
        $this->staff = $this->userWithRole('pegawai');
        $this->room = Room::create(['room_code' => 'A', 'name' => 'Aula A', 'capacity' => 50, 'room_type' => 'auditorium', 'status' => 'active']);
    }

    private function userWithRole(string $code): User
    {
        $role = Role::firstOrCreate(['code' => $code], ['name' => $code, 'is_active' => true]);
        $user = User::factory()->create();
        $user->roles()->attach($role->id, ['valid_from' => now()->subDay()]);

        return $user;
    }

    /** @return array<string, mixed> */
    private function form(array $overrides = []): array
    {
        return $overrides + ['title' => 'Pelantikan pejabat', 'event_type' => 'lainnya', 'room_id' => $this->room->id, 'attendee_count' => 40, 'needs' => 'Mimbar',
            'starts_at' => now()->addDays(2)->setTime(9, 0)->format('Y-m-d\TH:i'), 'ends_at' => now()->addDays(2)->setTime(11, 0)->format('Y-m-d\TH:i')];
    }

    private function submit(array $overrides = []): Event
    {
        $this->actingAs($this->admin)->post(route('admin.protokol.events.store'), $this->form($overrides))->assertSessionHasNoErrors();

        return Event::latest('id')->firstOrFail();
    }

    private function approve(Event $event)
    {
        return $this->actingAs($this->official)->post(route('pejabat.approvals.decide', ['event', $event->id]), ['decision' => 'approve']);
    }

    public function test_event_goes_from_approval_to_assignment_to_report(): void
    {
        $event = $this->submit();
        $this->assertSame([0, 1], [RequestApproval::pendingCount($this->admin), RequestApproval::pendingCount($this->official)]);
        $task = ['task_title' => 'Pembawa acara', 'assigned_to_user_id' => $this->staff->id, 'due_at' => $event->starts_at->format('Y-m-d\TH:i'), 'priority' => 'normal'];
        $this->post(route('admin.protokol.events.tasks.store', $event), $task)->assertSessionHasNoErrors();
        $this->actingAs($this->staff)->get(route('event-tasks.index'))->assertOk()->assertDontSee('Pembawa acara');

        $this->actingAs($this->official)->get(route('pejabat.approvals.index'))->assertOk()->assertSee('Pelantikan pejabat')->assertSee('Aula A');
        $this->approve($event)->assertSessionHas('success');
        $this->get(route('pejabat.approvals.index', ['tab' => 'riwayat']))->assertSee($event->event_number);
        $this->assertSame(['approved', 'Mimbar'], [$event->fresh()->roomBooking->status, $event->fresh()->roomBooking->needs]);
        $this->actingAs($this->userWithRole('admin_fasilitas'))->get(route('admin.fasilitas.bookings.index'))->assertSee('Kegiatan: Pelantikan pejabat');

        $this->actingAs($this->staff)->get('/dashboard')->assertSee('Tugas Kegiatan');
        $this->get(route('event-tasks.index'))->assertSee('Pembawa acara');
        $assigned = $event->tasks()->sole();

        $this->travelTo($event->ends_at->addHour());
        $report = ['actual_attendees' => 35, 'report_notes' => 'Berjalan lancar'];
        $this->actingAs($this->admin)->post(route('admin.protokol.events.complete', $event), $report)->assertSessionHas('error');
        $this->actingAs($this->userWithRole('pegawai'))->post(route('event-tasks.complete', $assigned))->assertForbidden();
        $this->actingAs($this->staff)->post(route('event-tasks.complete', $assigned), ['result_notes' => 'Beres'])->assertSessionHas('success');
        $this->actingAs($this->admin)->get(route('admin.protokol.events.index', ['status' => 'report']))->assertSee('Isi Laporan');
        $this->get(route('admin.protokol.events.show', $event))->assertOk()->assertSee('Ringkasan hasil')->assertSee('Beres');
        $this->post(route('admin.protokol.events.complete', $event), $report)->assertSessionHas('success');
        $this->assertSame('completed', $event->fresh()->status);
        $this->post(route('admin.protokol.events.tasks.store', $event), $task)->assertForbidden();
    }

    public function test_schedule_change_releases_the_room_and_needs_approval_again(): void
    {
        $event = $this->submit();
        $this->approve($event);
        $booking = $event->fresh()->roomBooking;
        $this->actingAs($this->admin)->post(route('admin.protokol.events.agendas.fill', $event))->assertSessionHas('success');

        $this->put(route('admin.protokol.events.update', $event), $this->form(['title' => 'Pelantikan eselon III']))->assertSessionHasNoErrors();
        $this->assertSame('approved', $event->fresh()->status);

        $this->put(route('admin.protokol.events.update', $event), $this->form(['starts_at' => now()->addDays(3)->setTime(9, 0)->format('Y-m-d\TH:i'), 'ends_at' => now()->addDays(3)->setTime(11, 0)->format('Y-m-d\TH:i')]))->assertSessionHasNoErrors();
        $event->refresh();
        $this->assertSame(['submitted', 'cancelled', null], [$event->status, $booking->fresh()->status, $event->room_booking_id]);
        $this->assertTrue($event->agendas()->first()->starts_at->equalTo($event->starts_at));

        $this->approve($event)->assertSessionHas('success');
        $this->actingAs($this->admin)->post(route('admin.protokol.events.cancel', $event), ['rejection_reason' => 'Ditunda'])->assertSessionHas('success');
        $this->assertSame(0, RoomBooking::holding()->count());
    }

    public function test_occupied_or_small_room_is_refused_when_submitted_and_when_approved(): void
    {
        $first = $this->submit();
        $second = $this->submit();
        $this->approve($first)->assertSessionHas('success');
        $this->approve($second)->assertSessionHas('error');

        $this->actingAs($this->admin)->post(route('admin.protokol.events.store'), $this->form())->assertSessionHasErrors('room_id');
        $this->post(route('admin.protokol.events.store'), $this->form(['attendee_count' => 60]))->assertSessionHasErrors('room_id');
        $this->post(route('admin.protokol.events.store'), $this->form(['room_id' => null]))->assertSessionHasErrors('location');
        $this->assertSame(2, Event::count());
    }

    public function test_rejected_event_is_resubmitted_after_it_is_fixed(): void
    {
        $event = $this->submit();
        $this->actingAs($this->official)->post(route('pejabat.approvals.decide', ['event', $event->id]), ['decision' => 'reject', 'note' => 'Lengkapi undangan'])->assertSessionHas('success');

        $this->actingAs($this->admin)->get(route('admin.protokol.events.show', $event))->assertOk()->assertSee('Lengkapi undangan');
        $this->get(route('admin.protokol.events.edit', $event))->assertOk();
        $this->put(route('admin.protokol.events.update', $event), $this->form(['basis' => 'Und-01']))->assertSessionHasNoErrors();
        $this->assertSame(['submitted', null], [$event->fresh()->status, $event->fresh()->rejection_reason]);
    }

    public function test_rundown_stays_inside_the_schedule_and_guests_follow_protocol_order(): void
    {
        $event = $this->submit(['event_type' => 'upacara']);
        $this->post(route('admin.protokol.events.agendas.fill', $event))->assertSessionHas('success');
        $agendas = $event->agendas()->get();
        $this->assertTrue($agendas->last()->ends_at->equalTo($event->ends_at));

        $at = fn (int $hour, int $minute) => $event->starts_at->copy()->setTime($hour, $minute)->format('Y-m-d\TH:i');
        $this->post(route('admin.protokol.events.agendas.store', $event), ['agenda_title' => 'Doa', 'starts_at' => $at(8, 0), 'ends_at' => $at(8, 30)])->assertSessionHasErrors('starts_at');
        $this->post(route('admin.protokol.events.agendas.store', $event), ['agenda_title' => 'Doa', 'starts_at' => $at(9, 0), 'ends_at' => $at(9, 5)])->assertSessionHasErrors('starts_at');
        $this->delete(route('admin.protokol.events.agendas.destroy', [$event, $agendas->first()]))->assertSessionHas('success');

        foreach ([['Camat Kraksaan', 12], ['Bupati Probolinggo', 1], ['Ketua DPRD', 4]] as [$position, $rank]) {
            $this->post(route('admin.protokol.events.guests.store', $event), ['name' => 'Nama '.$position, 'position' => $position, 'seating_rank' => $rank])->assertSessionHasNoErrors();
        }
        $this->get(route('admin.protokol.events.print', $event))->assertOk()->assertSeeInOrder(['Bupati Probolinggo', 'Ketua DPRD', 'Camat Kraksaan'])->assertSee('Mengheningkan cipta');
        $this->put(route('admin.protokol.events.guests.update', [$event, $event->guests()->first()]), ['attendance' => 'absent'])->assertSessionHas('success');
        $this->get(route('admin.protokol.events.print', $event))->assertDontSee('Nama Bupati Probolinggo');
    }
}
