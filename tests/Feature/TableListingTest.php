<?php

namespace Tests\Feature;

use App\Models\CashRequest;
use App\Models\Role;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use App\Support\RoleDashboard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TableListingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $role = Role::firstOrCreate(['code' => 'super_admin'], ['name' => 'super_admin', 'is_active' => true]);
        $this->admin = User::factory()->create();
        $this->admin->roles()->attach($role->id, ['valid_from' => now()->subDay()]);
        foreach (range(1, 11) as $number) {
            Role::create(['code' => "peran_{$number}", 'name' => "Peran Uji {$number}", 'is_active' => $number > 2]);
        }
    }

    #[DataProvider('pageSizes')]
    public function test_rows_per_page_starts_from_five(string $asked, int $expected): void
    {
        $response = $this->actingAs($this->admin)->get(route('super-admin.roles.index', ['per_page' => $asked]));

        $response->assertOk();
        $this->assertCount($expected, $response->viewData('roles'));
    }

    /** @return array<string, array{string, int}> */
    public static function pageSizes(): array
    {
        return ['lima baris' => ['5', 5], 'angka di luar pilihan' => ['3', 10], 'bukan angka' => ['abc', 10]];
    }

    public function test_search_and_filter_cover_all_rows_not_only_the_first_page(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('super-admin.roles.index', ['q' => 'Peran Uji', 'status' => 'inactive', 'per_page' => 5]));

        $this->assertEqualsCanonicalizing(['Peran Uji 1', 'Peran Uji 2'], $response->viewData('roles')->pluck('name')->all());
    }

    public function test_search_never_shows_requests_of_another_employee(): void
    {
        $role = Role::firstOrCreate(['code' => 'pegawai'], ['name' => 'pegawai', 'is_active' => true]);
        [$mine, $other] = User::factory()->count(2)->create()->each(fn (User $user) => $user->roles()->attach($role->id, ['valid_from' => now()->subDay()]));
        foreach ([[$mine, 'Konsumsi rapat saya'], [$other, 'Konsumsi rapat orang lain']] as $index => [$user, $purpose]) {
            CashRequest::create([
                'request_number' => "UJI-{$index}", 'requester_user_id' => $user->id, 'kind' => array_key_first(CashRequest::KIND_LABELS),
                'purpose' => $purpose, 'basis' => 'DPA', 'amount' => 100000, 'status' => 'submitted',
            ]);
        }

        $this->actingAs($mine)->get(route('pegawai.cash-requests.index', ['q' => 'Konsumsi']))
            ->assertSee('Konsumsi rapat saya')
            ->assertDontSee('Konsumsi rapat orang lain');
    }

    public function test_array_search_in_the_url_is_ignored(): void
    {
        $this->actingAs($this->admin)->get(route('super-admin.roles.index').'?q[]=x&status[]=y')->assertOk();
    }

    /** @param list<string> $codes */
    private function userWithRoles(array $codes): User
    {
        $user = User::factory()->create();
        foreach ($codes as $code) {
            $user->roles()->attach(Role::firstOrCreate(['code' => $code], ['name' => $code, 'is_active' => true])->id, ['valid_from' => now()->subDay()]);
        }

        return $user;
    }

    private function booking(User $requester, string $number, string $purpose): RoomBooking
    {
        $room = Room::firstOrCreate(['room_code' => 'A1'], ['name' => 'Aula Utama', 'capacity' => 50, 'status' => 'active']);

        return RoomBooking::create([
            'booking_number' => $number, 'room_id' => $room->id, 'requester_user_id' => $requester->id, 'purpose' => $purpose,
            'attendee_count' => 5, 'starts_at' => now()->addDays(2), 'ends_at' => now()->addDays(2)->addHour(), 'status' => 'submitted',
        ]);
    }

    public function test_topbar_search_only_finds_data_the_user_may_open(): void
    {
        $mine = $this->userWithRoles(['pegawai']);
        $other = $this->userWithRoles(['pegawai']);
        $this->booking($mine, 'RB-SAYA', 'Rapat anggaran');
        $this->booking($other, 'RB-LAIN', 'Rapat anggaran');

        $numbers = fn (User $user): array => array_column($this->actingAs($user)->getJson(route('search', ['q' => 'anggaran']))->assertOk()->json('results'), 'detail');

        $this->assertCount(1, $numbers($mine));
        $this->assertStringContainsString('RB-SAYA', $numbers($mine)[0]);
        $this->assertCount(2, $numbers($this->userWithRoles(['admin_fasilitas'])));
        $this->assertSame([], $numbers($this->userWithRoles(['auditor'])));
    }

    /** @return array<string, array{string}> */
    public static function searchRoles(): array
    {
        return array_map(fn (string $code) => [$code], array_combine(array_keys(RoleDashboard::ROLES), array_keys(RoleDashboard::ROLES)));
    }

    #[DataProvider('searchRoles')]
    public function test_topbar_search_works_for_every_role(string $role): void
    {
        $this->actingAs($this->userWithRoles([$role]))->getJson(route('search', ['q' => 'rapat']))->assertOk();
        $this->getJson(route('search', ['q' => 'r']))->assertUnprocessable();
    }

    public function test_dashboard_lists_each_waiting_request_as_its_own_notification(): void
    {
        $requester = $this->userWithRoles(['pegawai']);
        foreach (range(1, 7) as $number) {
            $this->booking($requester, "RB-{$number}", "Rapat {$number}");
        }
        $official = $this->userWithRoles(['kasubbag']);

        $notifications = $this->actingAs($official)->get(route('dashboard'))->viewData('dash')['notifications'];

        $this->assertCount(7, $notifications);
        $this->assertCount(7, array_unique(array_column($notifications, 'id')));
        $this->get($notifications[0]['u'])->assertOk()->assertSee('Aula Utama');
    }

    public function test_inbox_shows_one_table_per_tab(): void
    {
        $this->booking($this->userWithRoles(['pegawai']), 'RB-1', 'Rapat satu');
        $this->actingAs($this->userWithRoles(['kasubbag']));

        $this->get(route('pejabat.approvals.index'))->assertSee('Daftar Pengajuan')->assertDontSee('Riwayat Keputusan Anda');
        $this->get(route('pejabat.approvals.index', ['tab' => 'riwayat']))->assertSee('Riwayat Keputusan Anda')->assertDontSee('Daftar Pengajuan');
    }
}
