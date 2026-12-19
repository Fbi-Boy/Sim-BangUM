<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use App\Support\RoomTimeline;
use Carbon\CarbonPeriod;
use Database\Seeders\RoleAccountsSeeder;
use Database\Seeders\RoomScheduleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RoomTimelineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-12-16 10:00'));
    }

    private function room(string $name, string $type): Room
    {
        return Room::create(['room_code' => $name, 'name' => $name, 'capacity' => 20, 'room_type' => $type, 'status' => 'active']);
    }

    private function book(Room $room, string $number, string $start, string $end, string $status = 'approved'): void
    {
        RoomBooking::create([
            'booking_number' => $number, 'room_id' => $room->id, 'requester_user_id' => User::factory()->create()->id, 'purpose' => "Acara {$number}",
            'attendee_count' => 5, 'starts_at' => $start, 'ends_at' => $end, 'status' => $status,
        ]);
    }

    public function test_rooms_are_grouped_by_category_and_filtered_by_use(): void
    {
        $role = Role::firstOrCreate(['code' => 'admin_fasilitas'], ['name' => 'Admin Fasilitas', 'is_active' => true]);
        $admin = User::factory()->create();
        $admin->roles()->attach($role->id, ['valid_from' => now()->subDay()]);
        $used = $this->room('Aula Besar', 'auditorium');
        $this->room('Rapat Kecil', 'meeting');
        $this->book($used, 'RB-1', '2026-12-16 09:00', '2026-12-16 11:00');
        $page = fn (array $query = []) => $this->actingAs($admin)->get(route('admin.fasilitas.schedule.index', $query))->assertOk();

        $this->assertSame(['meeting', 'auditorium'], $page()->viewData('groups')->keys()->all());
        $page(['tab' => 'terpakai'])->assertSee('Acara RB-1')->assertDontSee('Rapat Kecil');
        $page(['tab' => 'kosong'])->assertSee('Rapat Kecil')->assertDontSee('Aula Besar');
        $page(['date' => '2026-12-17'])->assertDontSee('Acara RB-1');
    }

    public function test_bars_are_clipped_to_opening_hours_and_overlaps_get_their_own_lane(): void
    {
        $room = $this->room('Aula', 'auditorium');
        $this->book($room, 'RB-MALAM', '2026-12-15 20:00', '2026-12-16 08:00');
        $this->book($room, 'RB-A', '2026-12-16 09:00', '2026-12-16 11:00', 'submitted');
        $this->book($room, 'RB-B', '2026-12-16 10:00', '2026-12-16 12:00', 'submitted');
        $this->book($room, 'RB-BATAL', '2026-12-16 13:00', '2026-12-16 14:00', 'cancelled');

        $row = (new RoomTimeline(today()))->rows->first();

        $this->assertSame(2, $row['lanes']);
        $this->assertSame([[0, 60, 0], [120, 240, 0], [180, 300, 1]], array_map(fn (array $bar) => [$bar['start'], $bar['end'], $bar['lane']], $row['bars']));
    }

    public function test_seeder_fills_every_room_every_day_without_clashes(): void
    {
        $this->seed(RoleAccountsSeeder::class);
        $room = $this->room('Rapat 1', 'meeting');
        $this->book($room, 'RB-ASLI', '2026-12-21 07:00', '2026-12-21 12:00');

        $this->seed(RoomScheduleSeeder::class);

        $bookings = RoomBooking::orderBy('room_id')->orderBy('starts_at')->get();
        $this->assertSame(array_keys(Room::TYPE_LABELS), Room::pluck('room_type')->unique()->sortBy(fn ($type) => array_search($type, array_keys(Room::TYPE_LABELS)))->values()->all());
        $perDay = $bookings->groupBy(fn (RoomBooking $booking) => $booking->starts_at->toDateString());
        foreach (CarbonPeriod::create('2026-12-16', '2027-01-31') as $day) {
            $this->assertSame(Room::count(), $perDay[$day->toDateString()]->pluck('room_id')->unique()->count(), $day->toDateString());
        }
        foreach ($bookings->groupBy('room_id') as $own) {
            foreach ($own->values()->skip(1) as $i => $booking) {
                $this->assertTrue($booking->starts_at->gte($own->values()[$i - 1]->ends_at), $booking->booking_number);
            }
        }
        $this->assertSame(0, $bookings->filter(fn (RoomBooking $booking) => $booking->created_at->isFuture() || $booking->prepared_at?->isFuture() || $booking->completed_at?->isFuture())->count());

        $this->seed(RoomScheduleSeeder::class);
        $this->assertSame($bookings->count(), RoomBooking::count());
    }
}
