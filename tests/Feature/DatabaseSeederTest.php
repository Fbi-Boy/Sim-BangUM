<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\ArchiveRecord;
use App\Models\Asset;
use App\Models\AssetLoan;
use App\Models\BlockedIp;
use App\Models\BmdAsset;
use App\Models\BmdTransaction;
use App\Models\CashRequest;
use App\Models\Document;
use App\Models\Event;
use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\OfficialTravelRequest;
use App\Models\OutgoingLetter;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\SecurityThreat;
use App\Models\StockRequest;
use App\Models\StockTransaction;
use App\Models\SupplyItem;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleExpense;
use App\Models\VehicleRequest;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    private const TABLES = [
        User::class, IncomingLetter::class, OutgoingLetter::class, LetterDisposition::class, ArchiveRecord::class, Asset::class, AssetLoan::class, SupplyItem::class, StockRequest::class, StockTransaction::class,
        BmdAsset::class, BmdTransaction::class, Vehicle::class, VehicleRequest::class, VehicleExpense::class, Room::class, RoomBooking::class, Event::class, OfficialTravelRequest::class, CashRequest::class,
        SecurityThreat::class, BlockedIp::class, ActivityLog::class, Document::class,
    ];

    public function test_one_command_fills_every_menu_and_can_be_repeated(): void
    {
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-12-16 10:00'));

        $this->seed(DatabaseSeeder::class);

        // Setiap filter status di menu harus punya contoh.
        $statuses = [
            [ArchiveRecord::class, 'archive_status', ['active', 'permanent', 'destroyed']], [Asset::class, 'status', ['available', 'loaned', 'maintenance', 'retired']], [AssetLoan::class, 'status', ['submitted', 'approved', 'issued', 'returned', 'rejected', 'cancelled']],
            [BmdAsset::class, 'bmd_status', ['active', 'missing', 'deleted']], [BmdAsset::class, 'group_code', array_keys(BmdAsset::GROUPS)], [Vehicle::class, 'status', ['available', 'maintenance', 'retired']],
            [VehicleExpense::class, 'type', array_keys(VehicleExpense::TYPE_LABELS)], [VehicleExpense::class, 'status', array_keys(VehicleExpense::STATUS_LABELS)], [VehicleRequest::class, 'status', array_keys(VehicleRequest::STATUS_LABELS)],
            [Room::class, 'status', array_keys(Room::STATUS_LABELS)], [RoomBooking::class, 'status', array_keys(RoomBooking::STATUS_LABELS)], [StockRequest::class, 'status', array_keys(StockRequest::STATUS_LABELS)],
            [Event::class, 'status', array_keys(Event::STATUS_LABELS)], [OfficialTravelRequest::class, 'status', array_keys(OfficialTravelRequest::STATUS_LABELS)], [CashRequest::class, 'status', array_keys(CashRequest::STATUS_LABELS)],
            [OutgoingLetter::class, 'status', array_keys(OutgoingLetter::STATUS_LABELS)], [IncomingLetter::class, 'status', array_keys(IncomingLetter::STATUS_LABELS)], [LetterDisposition::class, 'status', ['assigned', 'accepted', 'in_progress', 'delegated', 'submitted', 'returned', 'approved', 'cancelled']],
            [SecurityThreat::class, 'status', array_keys(SecurityThreat::STATUSES)], [SecurityThreat::class, 'type', array_keys(SecurityThreat::TYPES)],
        ];
        foreach ($statuses as [$class, $column, $expected]) {
            $this->assertSame([], array_values(array_diff($expected, $class::distinct()->pluck($column)->all())), "{$class} {$column}");
        }
        $this->assertGreaterThan(0, ArchiveRecord::withStatus('due')->count());
        foreach (['safe', 'low', 'empty', 'inactive'] as $state) {
            $this->assertGreaterThan(0, SupplyItem::withStockState($state)->count(), "stok {$state}");
        }
        foreach (['unclassified', 'major_damage', 'inventory_due'] as $filter) {
            $this->assertGreaterThan(0, BmdAsset::filtered($filter)->count(), "bmd {$filter}");
        }
        foreach (Document::all() as $document) {
            Storage::disk($document->disk)->assertExists($document->path);
        }
        $this->assertSame(0, ActivityLog::where('created_at', '>', now())->count());

        $counts = array_map(fn (string $class) => $class::count(), self::TABLES);
        $this->seed(DatabaseSeeder::class);
        $this->assertSame($counts, array_map(fn (string $class) => $class::count(), self::TABLES));
    }
}
