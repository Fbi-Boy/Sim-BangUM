<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\CashRequest;
use App\Models\Event;
use App\Models\Role;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\SecurityThreat;
use App\Models\StockRequest;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\VehicleRequest;
use App\Support\RoleDashboard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();
        // Rabu di tengah bulan, supaya minggu dan bulannya tidak terpotong.
        $this->travelTo(Carbon::parse('2026-12-16 10:00'));
        $this->admin = $this->userWithRole('super_admin');
        $this->employee = $this->userWithRole('pegawai', ['name' => 'Sari Utami', 'phone' => '081234567890']);
    }

    /** @param  array<string, mixed>  $attributes */
    private function userWithRole(string $code, array $attributes = []): User
    {
        $role = Role::firstOrCreate(['code' => $code], ['name' => $code, 'is_active' => true]);
        $user = User::factory()->create($attributes);
        $user->roles()->attach($role->id, ['valid_from' => now()->subDay()]);

        return $user;
    }

    private function vehicleRequest(string $number, string $status, string $createdAt): void
    {
        $request = VehicleRequest::create(['request_number' => $number, 'requester_user_id' => $this->employee->id, 'purpose' => 'Rapat', 'destination' => 'Surabaya',
            'starts_at' => now()->addDay(), 'ends_at' => now()->addDays(2), 'passenger_count' => 1, 'status' => $status]);
        $request->forceFill(['created_at' => $createdAt])->save();
    }

    /** @return array<string, mixed> */
    private function dashboard(?User $user = null): array
    {
        return $this->actingAs($user ?? $this->admin)->get('/dashboard')->assertOk()->viewData('dash');
    }

    public function test_requests_and_counts_come_from_the_database(): void
    {
        $this->vehicleRequest('VR-BARU', 'submitted', '2026-12-16 08:00');
        $this->vehicleRequest('VR-KEMARIN', 'completed', '2026-12-15 08:00');
        $this->vehicleRequest('VR-LAMA-MENUNGGU', 'submitted', '2026-10-01 08:00');
        $this->vehicleRequest('VR-LAMA-SELESAI', 'completed', '2026-10-01 08:00');
        $this->vehicleRequest('VR-BULAN-LALU', 'rejected', '2026-11-20 08:00');
        CashRequest::create(['request_number' => 'UM-1', 'requester_user_id' => $this->employee->id, 'kind' => 'advance', 'purpose' => 'Konsumsi', 'basis' => 'DPA', 'amount' => 100000, 'status' => 'submitted']);

        StockRequest::create(['request_number' => 'ATK-1', 'requester_user_id' => $this->employee->id, 'purpose' => 'Kertas', 'status' => 'issued'])->forceFill(['created_at' => '2026-12-15 07:00'])->save();

        $dash = $this->dashboard();

        $this->assertSame(['UM-1' => 'Menunggu', 'VR-BARU' => 'Menunggu', 'VR-KEMARIN' => 'Disetujui', 'ATK-1' => 'Disetujui', 'VR-BULAN-LALU' => 'Ditolak', 'VR-LAMA-MENUNGGU' => 'Menunggu'], array_column($dash['table']['rows'], 'status', 'no'));
        $this->assertSame('Sari Utami', $dash['table']['rows'][0]['who']);
        $this->assertStringStartsWith('3 pengajuan menunggu', $dash['banner']['text']);

        $days = $dash['series']['pengajuan']['days'];
        $this->assertCount(30, $days);
        $this->assertSame(['date' => '2026-12-16', 'n' => 2, 'v' => 0], $days[29]);
        $this->assertSame(2, $days[28]['n']);
        // Pengajuan 20 November belum masuk rentang 1 sampai 16 November.
        $this->assertSame(['4', '+4'], [$dash['kpis'][0]['v'], $dash['kpis'][0]['d']]);
    }

    public function test_schedule_shows_this_weeks_events_and_rooms_without_duplicates(): void
    {
        $room = Room::create(['room_code' => 'R1', 'name' => 'Aula', 'capacity' => 10, 'status' => 'active']);
        $booking = fn (string $number, string $start, string $end, string $status = 'approved') => RoomBooking::create(['booking_number' => $number, 'room_id' => $room->id, 'requester_user_id' => $this->employee->id,
            'purpose' => $number, 'attendee_count' => 5, 'starts_at' => $start, 'ends_at' => $end, 'status' => $status]);
        $linked = $booking('RB-KEGIATAN', '2026-12-16 09:00', '2026-12-16 11:00');
        Event::create(['event_number' => 'EV-1', 'title' => 'Rapat Koordinasi', 'event_type' => 'rapat', 'coordinator_user_id' => $this->employee->id, 'room_id' => $room->id, 'room_booking_id' => $linked->id,
            'starts_at' => '2026-12-16 09:00', 'ends_at' => '2026-12-16 11:00', 'status' => 'approved']);
        $booking('RB-DUA-HARI', '2026-12-17 20:00', '2026-12-18 09:00');
        $booking('RB-DITOLAK', '2026-12-16 13:00', '2026-12-16 14:00', 'rejected');
        $booking('RB-MINGGU-DEPAN', '2026-12-21 08:00', '2026-12-21 09:00');

        $schedule = $this->dashboard()['schedule'];

        $this->assertSame([0, 0, 1, 1, 1, 0, 0], array_map('count', $schedule));
        $this->assertSame(['Rapat Koordinasi', 'now', 'Aula'], [$schedule[2][0]['title'], $schedule[2][0]['state'], $schedule[2][0]['place']]);
        $this->assertSame(['20:00', '24:00'], [$schedule[3][0]['time'], $schedule[3][0]['until']]);
        $this->assertSame(['00:00', '09:00', 'next'], [$schedule[4][0]['time'], $schedule[4][0]['until'], $schedule[4][0]['state']]);
    }

    public function test_panel_shows_real_threats_contacts_and_new_users(): void
    {
        SecurityThreat::create(['type' => 'brute_force', 'severity' => 'medium', 'status' => 'open', 'ip_address' => '10.0.0.9', 'first_seen_at' => now(), 'last_seen_at' => now()]);
        ActivityLog::create(['action' => 'auth.login', 'actor_user_id' => $this->employee->id, 'created_at' => now()]);
        ActivityLog::create(['action' => 'auth.login', 'actor_user_id' => $this->employee->id, 'created_at' => now()]);
        $this->userWithRole('kasubbag');

        $dash = $this->dashboard();

        $this->assertSame(['security'], array_column($dash['notifications'], 'k'));
        $this->assertSame([['Sari Utami', '6281234567890']], array_map(fn ($c) => [$c['name'], $c['wa']], $dash['contacts']['list']));
        $this->assertCount(3, $dash['people']['list']);
        $this->assertSame(['1', ' / 3'], [$dash['kpis'][2]['v'], $dash['kpis'][2]['u']]);
        // Kejadian keamanan bertambah berarti memburuk.
        $this->assertFalse($dash['kpis'][3]['good']);
    }

    public function test_empty_system_still_renders(): void
    {
        $dash = $this->dashboard();

        $this->assertSame([], $dash['table']['rows']);
        $this->assertSame('Tetap', $dash['kpis'][0]['d']);
    }

    /** @return array<string, array{string}> */
    public static function roles(): array
    {
        return array_map(fn (string $code) => [$code], array_combine(array_keys(RoleDashboard::ROLES), array_keys(RoleDashboard::ROLES)));
    }

    #[DataProvider('roles')]
    public function test_every_role_gets_the_same_components_and_only_links_it_may_open(string $role): void
    {
        $this->vehicleRequest('VR-1', 'submitted', '2026-12-16 08:00');
        $user = $this->userWithRole($role);

        $dash = $this->dashboard($user);

        $this->assertCount(4, $dash['kpis']);
        $this->assertCount(7, $dash['schedule']);
        $this->assertCount(3, $dash['table']['groups']);
        foreach ($dash['series'] as $series) {
            $this->assertCount(30, $series['days']);
        }
        $links = [$dash['banner']['url'], ...array_column($dash['kpis'], 'url'), ...array_column($dash['menus'], 'url'), ...array_column($dash['table']['rows'], 'url'), ...array_column($dash['notifications'], 'u')];
        foreach (array_unique(array_diff($links, ['#'])) as $link) {
            $this->assertSame(200, $this->get($link)->getStatusCode(), "{$role}: {$link}");
        }
    }

    public function test_employee_only_sees_their_own_requests_and_service_contacts(): void
    {
        $this->vehicleRequest('VR-SARI', 'submitted', '2026-12-16 08:00');
        $other = $this->userWithRole('pegawai', ['name' => 'Rekan Lain', 'phone' => '081200000002']);
        $this->userWithRole('kasubbag', ['name' => 'Pak Kasubbag', 'phone' => '081200000003']);

        $this->assertSame(['VR-SARI'], array_column($this->dashboard($this->employee)['table']['rows'], 'no'));

        $dash = $this->dashboard($other);
        $this->assertSame([], $dash['table']['rows']);
        $this->assertSame(['Pak Kasubbag'], array_column($dash['contacts']['list'], 'name'));
        $this->assertSame(['Sari Utami'], array_column($dash['people']['list'], 'name'));
    }

    public function test_every_role_has_its_own_banner_animation(): void
    {
        $this->actingAs($this->employee)->get('/dashboard')->assertSee('images/dashboard/pegawai.webp');
        $this->actingAs($this->admin)->get('/dashboard')->assertSee('images/dashboard/super_admin.webp');

        foreach (array_keys(RoleDashboard::ROLES) as $role) {
            $this->assertFileExists(public_path("images/dashboard/{$role}.webp"));
            $this->assertFileExists(public_path("images/dashboard/{$role}-diam.webp"));
        }
    }

    public function test_driver_sees_only_their_own_trips(): void
    {
        $vehicle = Vehicle::create(['license_plate' => 'N 1 AP', 'status' => 'available', 'category' => 'operational']);
        $driver = $this->userWithRole('pengemudi');
        foreach (['VR-SAYA' => $driver, 'VR-ORANG-LAIN' => $this->userWithRole('pengemudi')] as $number => $person) {
            $this->vehicleRequest($number, 'assigned', '2026-12-15 08:00');
            VehicleAssignment::create(['vehicle_request_id' => VehicleRequest::firstWhere('request_number', $number)->id, 'vehicle_id' => $vehicle->id, 'driver_user_id' => $person->id, 'assigned_by_user_id' => $this->admin->id,
                'planned_start_at' => '2026-12-17 08:00', 'planned_end_at' => '2026-12-17 12:00', 'status' => 'assigned']);
        }

        $dash = $this->dashboard($driver);

        $this->assertSame([['VR-SAYA', 'Belum Berangkat']], array_map(fn ($row) => [$row['no'], $row['status']], $dash['table']['rows']));
        $this->assertSame([0, 0, 0, 1, 0, 0, 0], array_map('count', $dash['schedule']));
    }

    public function test_treasurer_cards_show_money(): void
    {
        $cash = ['requester_user_id' => $this->employee->id, 'kind' => 'advance', 'purpose' => 'Konsumsi', 'basis' => 'DPA'];
        CashRequest::create($cash + ['request_number' => 'U-1', 'amount' => 1500000, 'status' => 'paid', 'approved_at' => now(), 'paid_on' => today()]);
        CashRequest::create($cash + ['request_number' => 'U-2', 'amount' => 200000, 'status' => 'approved', 'approved_at' => now()]);
        CashRequest::create($cash + ['request_number' => 'U-3', 'amount' => 900000, 'status' => 'submitted']);

        $dash = $this->dashboard($this->userWithRole('bendahara'));

        $this->assertSame('Rp 1,5 jt', $dash['kpis'][0]['v']);
        $this->assertStringContainsString('1 perlu dibayar, Rp 200.000', str_replace("\u{a0}", ' ', $dash['kpis'][0]['s']));
        // Yang belum disetujui pejabat belum menjadi urusan bendahara.
        $this->assertEqualsCanonicalizing(['U-1' => 'Belum LPJ', 'U-2' => 'Perlu Diproses'], array_column($dash['table']['rows'], 'status', 'no'));
    }

    public function test_report_page_only_links_to_modules_the_role_may_open(): void
    {
        $assets = route('admin.inventaris.assets.index');

        $this->actingAs($this->admin)->get(route('reports.index'))->assertOk()->assertSee('Buka Modul')->assertSee($assets);
        $this->actingAs($this->userWithRole('kepala_bagian'))->get(route('reports.index'))->assertOk()->assertDontSee('Buka Modul');
    }
}
