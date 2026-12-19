<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetLoan;
use App\Models\Document;
use App\Models\OfficialTravelRequest;
use App\Models\Role;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\StockRequest;
use App\Models\SupplyCategory;
use App\Models\SupplyItem;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\VehicleRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApprovalFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $kabag;

    private User $pegawai;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->kabag = $this->userWithRole('kepala_bagian');
        $this->pegawai = $this->userWithRole('pegawai');
    }

    private function userWithRole(string $code): User
    {
        $role = Role::firstOrCreate(['code' => $code], ['name' => $code, 'is_active' => true]);
        $user = User::factory()->create();
        $user->roles()->attach($role->id, ['valid_from' => now()->subDay()]);

        return $user;
    }

    private function decide(string $type, int $id, string $decision = 'approve', ?string $note = null)
    {
        return $this->actingAs($this->kabag)->post(route('pejabat.approvals.decide', [$type, $id]), compact('decision', 'note'));
    }

    private function loan(?User $by = null): AssetLoan
    {
        $category = AssetCategory::firstOrCreate(['code' => 'LPT'], ['name' => 'Laptop']);
        $asset = Asset::firstOrCreate(['asset_code' => 'A-1'], ['asset_category_id' => $category->id, 'name' => 'Laptop', 'condition' => 'good', 'status' => 'available', 'created_by_user_id' => $this->kabag->id]);

        return AssetLoan::create(['loan_number' => 'L-'.AssetLoan::count(), 'asset_id' => $asset->id, 'requester_user_id' => ($by ?? $this->pegawai)->id,
            'starts_at' => now()->addDay(), 'expected_return_at' => now()->addDays(2), 'purpose' => 'Presentasi', 'status' => 'submitted']);
    }

    private function booking(): RoomBooking
    {
        $room = Room::firstOrCreate(['room_code' => 'R-1'], ['name' => 'Rapat', 'capacity' => 10, 'status' => 'active']);

        return RoomBooking::create(['booking_number' => 'RB-'.RoomBooking::count(), 'room_id' => $room->id, 'requester_user_id' => $this->pegawai->id, 'purpose' => 'Rapat',
            'attendee_count' => 5, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(2), 'status' => 'submitted']);
    }

    private function vehicleRequest(): VehicleRequest
    {
        return VehicleRequest::create(['request_number' => 'VR-'.VehicleRequest::count(), 'requester_user_id' => $this->pegawai->id, 'purpose' => 'Dinas', 'destination' => 'Bandung',
            'starts_at' => now()->addDay(), 'ends_at' => now()->addDays(2), 'passenger_count' => 3, 'status' => 'submitted']);
    }

    public function test_approved_loan_can_be_issued_and_returned(): void
    {
        $loan = $this->loan();
        $admin = $this->userWithRole('admin_inventaris');

        $this->actingAs($admin)->post(route('admin.inventaris.loans.issue', $loan))->assertSessionHas('error');
        $this->decide('asset-loan', $loan->id)->assertSessionHas('success');
        $this->actingAs($admin)->post(route('admin.inventaris.loans.issue', $loan))->assertSessionHas('success');
        $this->assertSame('loaned', $loan->asset->fresh()->status);
        $this->actingAs($admin)->post(route('admin.inventaris.loans.return', $loan), ['return_condition' => 'good'])->assertSessionHas('success');
        $this->assertSame('returned', $loan->fresh()->status);
    }

    public function test_rejection_needs_reason_and_requester_can_read_it(): void
    {
        $loan = $this->loan();
        $this->decide('asset-loan', $loan->id, 'reject')->assertSessionHasErrors('note');
        $this->decide('asset-loan', $loan->id, 'reject', 'Aset dipakai rapat')->assertSessionHas('success');

        $this->assertSame('rejected', $loan->fresh()->status);
        $this->actingAs($this->pegawai)->get(route('pegawai.asset-loans.index'))->assertOk()->assertSee('Aset dipakai rapat');
    }

    public function test_pejabat_cannot_decide_own_request(): void
    {
        $loan = $this->loan($this->kabag);
        $this->decide('asset-loan', $loan->id)->assertSessionHas('error');
        $this->assertSame('submitted', $loan->fresh()->status);
    }

    public function test_conflicting_schedules_are_refused(): void
    {
        [$first, $second] = [$this->booking(), $this->booking()];
        $this->decide('room-booking', $first->id)->assertSessionHas('success');
        $this->decide('room-booking', $second->id)->assertSessionHas('error');

        [$loan, $otherLoan] = [$this->loan(), $this->loan()];
        $this->decide('asset-loan', $loan->id)->assertSessionHas('success');
        $this->decide('asset-loan', $otherLoan->id)->assertSessionHas('error');
    }

    public function test_stock_is_issued_with_approved_quantity(): void
    {
        $category = SupplyCategory::create(['code' => 'ATK', 'name' => 'ATK']);
        $item = SupplyItem::create(['sku' => 'P', 'supply_category_id' => $category->id, 'name' => 'Pulpen', 'unit' => 'pcs', 'current_stock' => 10]);
        $request = StockRequest::create(['request_number' => 'ATK-1', 'requester_user_id' => $this->pegawai->id, 'purpose' => 'Kantor', 'status' => 'submitted']);
        $request->items()->create(['supply_item_id' => $item->id, 'requested_quantity' => 12]);

        $this->decide('stock-request', $request->id)->assertSessionHas('error');
        $item->update(['current_stock' => 20]);
        $this->decide('stock-request', $request->id)->assertSessionHas('success');
        $this->actingAs($this->userWithRole('admin_inventaris'))->post(route('admin.inventaris.stock-requests.issue', $request))->assertSessionHas('success');

        $this->assertEquals(8, $item->fresh()->current_stock);
    }

    public function test_vehicle_request_from_approval_until_driver_returns(): void
    {
        [$request, $second] = [$this->vehicleRequest(), $this->vehicleRequest()];
        $admin = $this->userWithRole('admin_kendaraan');
        $driver = $this->userWithRole('pengemudi');
        $vehicle = Vehicle::create(['license_plate' => 'B 1', 'passenger_capacity' => 4, 'status' => 'available']);
        $data = ['vehicle_id' => $vehicle->id, 'driver_user_id' => $driver->id];

        $this->actingAs($admin)->post(route('admin.kendaraan.requests.approve', $request), $data)->assertSessionHas('error');
        $this->decide('vehicle-request', $request->id)->assertSessionHas('success');
        $this->decide('vehicle-request', $second->id)->assertSessionHas('success');
        $this->actingAs($admin)->post(route('admin.kendaraan.requests.approve', $request), $data)->assertSessionHas('success');
        $this->actingAs($admin)->post(route('admin.kendaraan.requests.approve', $second), $data)->assertSessionHas('error');
        $this->assertSame('assigned', $request->fresh()->status);

        $task = VehicleAssignment::firstOrFail();
        $this->actingAs($driver)->get(route('pengemudi.tasks.index'))->assertOk()->assertSee('Bandung');
        $this->post(route('pengemudi.tasks.confirm', $task))->assertSessionHas('success');
        $this->travelTo($request->starts_at);
        $this->post(route('pengemudi.tasks.depart', $task), ['odometer_start' => 100])->assertSessionHas('success');
        $this->post(route('pengemudi.tasks.return', $task), ['odometer_end' => 150, 'return_condition' => 'good'])->assertSessionHas('success');
        $this->get(route('pengemudi.tasks.show', $task))->assertOk()->assertSee('Selesai');
        $this->assertSame('completed', $request->fresh()->status);
    }

    public function test_admin_can_cancel_approved_request_that_cannot_be_fulfilled(): void
    {
        $booking = $this->booking();
        $admin = $this->userWithRole('admin_fasilitas');
        $this->actingAs($admin)->post(route('admin.fasilitas.bookings.reject', $booking), ['rejection_reason' => 'AC rusak'])->assertSessionHas('error');
        $this->decide('room-booking', $booking->id);
        $this->actingAs($admin)->post(route('admin.fasilitas.bookings.reject', $booking), ['rejection_reason' => 'AC rusak'])->assertSessionHas('success');

        $this->actingAs($this->pegawai)->get(route('pegawai.room-bookings.index'))->assertOk()->assertSee('AC rusak');
    }

    public function test_request_attachments_reach_approver_and_module_admin_but_not_outsiders(): void
    {
        Storage::fake('local');
        $assetId = $this->loan()->asset_id;
        $roomId = $this->booking()->room_id;
        $category = SupplyCategory::firstOrCreate(['code' => 'LMP'], ['name' => 'Lampiran']);
        $supply = SupplyItem::create(['sku' => 'LMP-1', 'supply_category_id' => $category->id, 'name' => 'Map', 'unit' => 'pcs', 'current_stock' => 10, 'minimum_stock' => 1, 'is_active' => true]);
        $from = now()->addDays(5)->format('Y-m-d H:i');
        $to = now()->addDays(6)->format('Y-m-d H:i');
        $forms = [
            'asset-loans' => ['admin_inventaris', ['asset_id' => $assetId, 'starts_at' => $from, 'expected_return_at' => $to, 'purpose' => 'Rapat']],
            'room-bookings' => ['admin_fasilitas', ['room_id' => $roomId, 'attendee_count' => 1, 'starts_at' => $from, 'ends_at' => $to, 'purpose' => 'Rapat']],
            'vehicle-requests' => ['admin_kendaraan', ['destination' => 'Kota', 'passenger_count' => 1, 'starts_at' => $from, 'ends_at' => $to, 'purpose' => 'Rapat']],
            'stock-requests' => ['admin_inventaris', ['items' => [['id' => $supply->id, 'qty' => 1]], 'purpose' => 'Rapat']],
            'travel-requests' => ['admin_perjalanan_dinas', ['destination' => 'Kota', 'departure_at' => $from, 'return_at' => $to, 'purpose' => 'Rapat', 'purpose_type' => 'duty', 'basis' => 'Und-1', 'scope' => 'local', 'transport_mode' => 'dinas']],
        ];

        foreach ($forms as $menu => [$adminRole, $fields]) {
            $file = "surat-$menu.pdf";
            $this->actingAs($this->pegawai)->post(route("pegawai.$menu.store"), $fields + ['documents' => [UploadedFile::fake()->create($file, 20, 'application/pdf')]])
                ->assertSessionHasNoErrors()->assertRedirect(route("pegawai.$menu.index"));
            $this->get(route("pegawai.$menu.index"))->assertOk()->assertSee($file);

            $url = route('requests.documents.download', Document::where('original_filename', $file)->firstOrFail());
            $this->get($url)->assertOk();
            OfficialTravelRequest::query()->update(['status' => 'verified']);
            $this->actingAs($this->kabag)->get(route('pejabat.approvals.index'))->assertOk()->assertSee($file);
            $this->get($url)->assertOk()->assertDownload($file);
            $this->actingAs($this->userWithRole($adminRole))->get($url)->assertOk();
            $this->actingAs($this->userWithRole('pegawai'))->get($url)->assertForbidden();
        }

        $this->actingAs($this->pegawai)->post(route('pegawai.vehicle-requests.store'), $forms['vehicle-requests'][1] + ['documents' => [UploadedFile::fake()->create('virus.exe', 5)]])
            ->assertSessionHasErrors('documents.0');
        $this->assertSame(1, VehicleRequest::count());
    }

    public function test_tables_show_newest_first_even_when_created_at_the_same_moment(): void
    {
        $this->freezeSecond();
        $this->loan()->update(['loan_number' => 'PINJAM-LAMA']);
        $this->loan()->update(['loan_number' => 'PINJAM-BARU']);
        $this->actingAs($this->pegawai)->get(route('pegawai.asset-loans.index'))->assertSeeInOrder(['PINJAM-BARU', 'PINJAM-LAMA']);
        $this->actingAs($this->userWithRole('admin_inventaris'))->get(route('admin.inventaris.loans.index'))->assertSeeInOrder(['PINJAM-BARU', 'PINJAM-LAMA']);

        $this->vehicleRequest()->update(['destination' => 'Tujuan Lama']);
        $this->travel(1)->minutes();
        $this->vehicleRequest()->update(['destination' => 'Tujuan Baru']);
        $this->actingAs($this->kabag)->get(route('pejabat.approvals.index'))->assertSeeInOrder(['Tujuan Baru', 'Tujuan Lama']);
    }

    public function test_every_sidebar_menu_opens_for_every_role(): void
    {
        $this->loan();
        $this->booking();
        $this->vehicleRequest();
        $roles = ['super_admin', 'kepala_bagian', 'kasubbag', 'pegawai', 'pengemudi', 'auditor', 'admin_persuratan', 'petugas_arsip', 'admin_inventaris',
            'pengurus_bmd', 'admin_kendaraan', 'admin_fasilitas', 'admin_protokol', 'admin_perjalanan_dinas', 'bendahara'];

        foreach ($roles as $role) {
            $this->actingAs($this->userWithRole($role));
            preg_match_all('/<a href="([^"]+)" class="sb-subitem/', $this->get('/dashboard')->assertOk()->getContent(), $links);
            $this->assertNotEmpty($links[1]);
            foreach ($links[1] as $link) {
                $this->assertSame(200, $this->get($link)->getStatusCode(), "$role: $link");
            }
        }
        $this->get(route('pegawai.room-bookings.create'))->assertOk();
        $this->actingAs($this->userWithRole('admin_fasilitas'))->get(route('admin.fasilitas.rooms.create'))->assertOk();
    }
}
