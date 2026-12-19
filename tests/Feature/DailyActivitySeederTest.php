<?php

namespace Tests\Feature;

use App\Models\ArchiveClassification;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetLoan;
use App\Models\CashRequest;
use App\Models\Event;
use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\OfficialTravelRequest;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\StockRequest;
use App\Models\SupplyCategory;
use App\Models\SupplyItem;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\VehicleRequest;
use App\Support\RoleDashboard;
use Carbon\CarbonPeriod;
use Database\Seeders\BiodataSeeder;
use Database\Seeders\DailyActivitySeeder;
use Database\Seeders\RoleAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Tests\TestCase;

class DailyActivitySeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-16 10:00'));
        $this->seed(RoleAccountsSeeder::class);
    }

    private function masterData(): void
    {
        $admin = User::firstWhere('email', 'hendra.wijaya@sim-bu.local');
        $assetCategory = AssetCategory::create(['code' => 'L', 'name' => 'Laptop']);
        $supplyCategory = SupplyCategory::create(['code' => 'A', 'name' => 'ATK']);
        ArchiveClassification::firstOrCreate(['code' => '005'], ['name' => 'Undangan', 'retention_active_months' => 24, 'is_active' => true]);
        foreach (range(1, 8) as $i) {
            Room::create(['room_code' => "R{$i}", 'name' => "Ruang {$i}", 'capacity' => 20, 'status' => 'active']);
            Vehicle::create(['license_plate' => "N {$i} AP", 'passenger_capacity' => 7, 'status' => 'available', 'category' => 'operational', 'odometer' => 1000]);
            Asset::create(['asset_code' => "A{$i}", 'asset_category_id' => $assetCategory->id, 'name' => "Laptop {$i}", 'condition' => 'good', 'status' => 'available', 'created_by_user_id' => $admin->id]);
            SupplyItem::create(['sku' => "S{$i}", 'supply_category_id' => $supplyCategory->id, 'name' => "Kertas {$i}", 'unit' => 'rim', 'minimum_stock' => 5, 'current_stock' => 10, 'is_active' => true]);
        }
    }

    /** Tidak boleh ada dua jadwal yang bertumpuk pada ruangan, mobil, atau pengemudi yang sama. */
    private function assertNoOverlap(Collection $rows, string $owner, string $start, string $end): void
    {
        foreach ($rows->groupBy($owner) as $group) {
            $sorted = $group->sortBy($start)->values();
            foreach ($sorted->skip(1) as $i => $row) {
                $this->assertTrue($row->$start->gte($sorted[$i - 1]->$end), "{$owner} {$row->$owner} bentrok pada {$row->$start}");
            }
        }
    }

    public function test_every_day_until_the_end_of_next_month_is_filled_consistently(): void
    {
        $this->masterData();

        $this->seed(DailyActivitySeeder::class);

        $drivers = User::whereHas('roles', fn ($q) => $q->where('code', 'pengemudi'))->count();
        foreach (CarbonPeriod::create('2026-12-16', '2027-01-31') as $day) {
            $date = $day->toDateString();
            $onDay = fn ($query, string $start, string $end) => $query->whereDate($start, '<=', $date)->whereDate($end, '>=', $date)->count();
            $this->assertGreaterThan(0, $onDay(Event::where('status', 'approved'), 'starts_at', 'ends_at'), "kegiatan {$date}");
            $this->assertGreaterThan(0, $onDay(RoomBooking::query(), 'starts_at', 'ends_at'), "ruangan {$date}");
            $this->assertGreaterThan(0, $onDay(OfficialTravelRequest::query(), 'departure_at', 'return_at'), "perjalanan dinas {$date}");
            $this->assertSame($day->isWeekend() ? 2 : $drivers, VehicleAssignment::released()->whereDate('planned_start_at', $date)->distinct()->count('driver_user_id'), "pengemudi {$date}");
            if (! $day->isWeekend()) {
                $this->assertGreaterThan(0, AssetLoan::whereDate('starts_at', $date)->count(), "pinjaman {$date}");
                $this->assertGreaterThan(0, StockRequest::whereDate('needed_at', $date)->count(), "atk {$date}");
                $this->assertGreaterThan(0, CashRequest::whereDate('needed_on', $date)->count(), "uang {$date}");
            }
        }

        $this->assertNoOverlap(RoomBooking::whereIn('status', ['approved', 'ready', 'completed'])->get(), 'room_id', 'starts_at', 'ends_at');
        $this->assertNoOverlap(VehicleAssignment::all(), 'vehicle_id', 'planned_start_at', 'planned_end_at');
        $this->assertNoOverlap(VehicleAssignment::all(), 'driver_user_id', 'planned_start_at', 'planned_end_at');
        $this->assertNoOverlap(OfficialTravelRequest::all(), 'requester_user_id', 'departure_at', 'return_at');

        // Tidak ada yang dicatat, disetujui, atau diselesaikan di masa depan.
        $past = [
            [Event::class, ['created_at', 'approved_at', 'completed_at']], [RoomBooking::class, ['created_at', 'approved_at', 'prepared_at', 'completed_at']], [VehicleRequest::class, ['created_at']],
            [VehicleAssignment::class, ['created_at', 'actual_end_at']], [OfficialTravelRequest::class, ['created_at', 'approved_at', 'reported_at']], [CashRequest::class, ['created_at', 'approved_at', 'paid_on', 'reported_at', 'settled_on']],
            [AssetLoan::class, ['created_at', 'issued_at', 'returned_at']], [StockRequest::class, ['created_at', 'approved_at']], [IncomingLetter::class, ['created_at', 'completed_at']], [LetterDisposition::class, ['created_at', 'submitted_at', 'reviewed_at']],
        ];
        foreach ($past as [$class, $columns]) {
            foreach ($columns as $column) {
                $this->assertSame(0, $class::where($column, '>', now())->count(), "{$class} {$column}");
            }
        }
        foreach (SupplyItem::with('transactions')->get() as $item) {
            $this->assertEqualsWithDelta($item->current_stock, 10 + $item->transactions->sum('quantity'), 0.001);
        }

        $tables = [Event::class, RoomBooking::class, VehicleRequest::class, OfficialTravelRequest::class, CashRequest::class, AssetLoan::class, StockRequest::class, IncomingLetter::class];
        $counts = array_map(fn (string $class) => $class::count(), $tables);
        $this->seed(DailyActivitySeeder::class);
        $this->assertSame($counts, array_map(fn (string $class) => $class::count(), $tables));

        foreach (array_keys(RoleDashboard::ROLES) as $role) {
            $user = User::whereHas('roles', fn ($q) => $q->where('code', $role))->firstOrFail();
            // Sesi milik akun sebelumnya ditolak karena hash password-nya berbeda.
            $this->flushSession();
            $dash = $this->actingAs($user)->get('/dashboard')->assertOk()->viewData('dash');
            $this->assertNotEmpty($dash['table']['rows'], "tabel {$role}");
            $this->assertNotEmpty($dash['schedule'][2], "jadwal hari ini {$role}");
            $this->assertNotEmpty($dash['contacts']['list'], "kontak {$role}");
        }
    }

    public function test_biodata_only_fills_empty_columns(): void
    {
        $user = User::firstWhere('email', 'budi.santoso@sim-bu.local');
        $user->update(['phone' => '081234567890', 'address' => 'Alamat asli']);
        $driver = User::firstWhere('email', 'joko.susilo@sim-bu.local');

        $this->seed(BiodataSeeder::class);

        $user->refresh();
        $this->assertSame(['081234567890', 'Alamat asli'], [$user->phone, $user->address]);
        $this->assertNotNull($user->birth_date);
        $this->assertSame(18, strlen($user->employee_number));
        $this->assertMatchesRegularExpression('/^0800\d+$/', $driver->fresh()->phone);
        $this->assertTrue($driver->driverLicense->expires_on->isFuture());
    }

    public function test_nothing_is_created_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        // Dipanggil langsung, karena perintah db:seed sendiri sudah berhenti untuk meminta konfirmasi di production.
        app(DailyActivitySeeder::class)->run();
        app(BiodataSeeder::class)->run();

        $this->assertSame([0, 0], [Event::count(), User::whereNotNull('phone')->count()]);
    }
}
