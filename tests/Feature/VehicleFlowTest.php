<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\VehicleExpense;
use App\Models\VehicleRequest;
use App\Support\RequestApproval;
use Database\Seeders\VehicleDummySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VehicleFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $driver;

    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(today()->setTime(8, 0));
        $this->withoutVite();
        $this->admin = $this->userWithRole('admin_kendaraan');
        $this->driver = $this->userWithRole('pengemudi');
        $this->vehicle = $this->vehicle('B 1 A');
    }

    private function userWithRole(string $code): User
    {
        $role = Role::firstOrCreate(['code' => $code], ['name' => $code, 'is_active' => true]);
        $user = User::factory()->create();
        $user->roles()->attach($role->id, ['valid_from' => now()->subDay()]);

        return $user;
    }

    private function vehicle(string $plate): Vehicle
    {
        return Vehicle::create(['license_plate' => $plate, 'make' => 'Toyota', 'model' => 'Avanza', 'passenger_capacity' => 7, 'odometer' => 1000, 'status' => 'available']);
    }

    private function tripRequest(array $overrides = []): VehicleRequest
    {
        return VehicleRequest::create($overrides + ['request_number' => 'VR-'.VehicleRequest::count(), 'requester_user_id' => User::factory()->create()->id, 'purpose' => 'Dinas', 'destination' => 'Bandung',
            'starts_at' => now()->addHour(), 'ends_at' => now()->addHours(5), 'passenger_count' => 3, 'status' => 'approved']);
    }

    private function assign(VehicleRequest $request, ?Vehicle $vehicle = null, ?User $driver = null)
    {
        return $this->actingAs($this->admin)->post(route('admin.kendaraan.requests.approve', $request), ['vehicle_id' => ($vehicle ?? $this->vehicle)->id, 'driver_user_id' => ($driver ?? $this->driver)->id]);
    }

    private function departedTask(): VehicleAssignment
    {
        $this->assign($this->tripRequest())->assertSessionHas('success');
        $task = VehicleAssignment::firstOrFail();
        $this->actingAs($this->driver)->post(route('pengemudi.tasks.confirm', $task));
        $this->post(route('pengemudi.tasks.depart', $task), ['odometer_start' => 1005])->assertSessionHas('success');

        return $task;
    }

    public function test_vehicle_can_be_added_edited_and_retired(): void
    {
        $data = ['license_plate' => ' b  9 xy ', 'make' => 'Isuzu', 'model' => 'Elf', 'passenger_capacity' => 12, 'odometer' => 500, 'category' => 'operational'];
        $this->actingAs($this->admin)->post(route('admin.kendaraan.vehicles.store'), $data)->assertSessionHasNoErrors();
        $vehicle = Vehicle::where('license_plate', 'B 9 XY')->firstOrFail();
        $this->get(route('admin.kendaraan.vehicles.edit', $vehicle))->assertOk();

        $this->put(route('admin.kendaraan.vehicles.update', $vehicle), ['odometer' => 400, 'status' => 'available'] + $data)->assertSessionHasErrors('odometer');
        $this->put(route('admin.kendaraan.vehicles.update', $vehicle), ['status' => 'retired'] + $data)->assertSessionHasNoErrors();
        $this->assertSame('retired', $vehicle->fresh()->status);

        $this->assign($this->tripRequest());
        $this->put(route('admin.kendaraan.vehicles.update', $this->vehicle), ['license_plate' => 'B 1 A', 'odometer' => 1000, 'status' => 'maintenance'] + $data)->assertSessionHasErrors('status');
    }

    public function test_assignment_rejects_unfit_vehicle_expired_licence_and_past_schedule(): void
    {
        $request = $this->tripRequest();
        $this->vehicle->update(['stnk_expires_on' => now()->subDay()]);
        $this->assign($request)->assertSessionHas('error');
        $this->vehicle->update(['stnk_expires_on' => null, 'status' => 'maintenance']);
        $this->assign($request)->assertSessionHas('error');
        $this->vehicle->update(['status' => 'available']);

        $this->put(route('admin.kendaraan.drivers.update', $this->driver), ['license_type' => 'A', 'license_number' => '123', 'expires_on' => now()->subDay()->toDateString()])->assertSessionHasNoErrors();
        $this->assign($request)->assertSessionHas('error');
        $this->driver->driverLicense->update(['expires_on' => now()->addYear()]);
        $this->assign($this->tripRequest(['starts_at' => now()->subDays(2), 'ends_at' => now()->subDay()]))->assertSessionHas('error');
        $this->assertSame(0, VehicleAssignment::count());

        $this->get(route('admin.kendaraan.requests.show', $request))->assertOk()->assertSee('Tugaskan');
        $this->assign($request)->assertSessionHas('success');
        $this->assign($this->tripRequest(), $this->vehicle('B 2 A'))->assertSessionHas('error');
    }

    public function test_driver_can_decline_and_admin_reassigns_or_cancels(): void
    {
        $request = $this->tripRequest();
        $this->assign($request);
        $task = VehicleAssignment::firstOrFail();
        $this->actingAs($this->userWithRole('pengemudi'))->post(route('pengemudi.tasks.decline', $task), ['decline_reason' => 'Bukan saya'])->assertForbidden();
        $this->actingAs($this->driver)->post(route('pengemudi.tasks.decline', $task), ['decline_reason' => 'Sakit'])->assertSessionHas('success');
        $this->assertSame('approved', $request->fresh()->status);

        $other = $this->userWithRole('pengemudi');
        $this->actingAs($this->admin)->get(route('admin.kendaraan.requests.show', $request))->assertSee('Sakit');
        $this->assign($request, null, $other)->assertSessionHas('success');
        $this->assertSame([$other->id, 'assigned'], [$task->fresh()->driver_user_id, $task->fresh()->status]);

        $this->post(route('admin.kendaraan.requests.reject', $request), ['rejection_reason' => 'Acara batal'])->assertSessionHas('success');
        $this->assertSame(['cancelled', 'cancelled'], [$request->fresh()->status, $task->fresh()->status]);
        $this->assign($this->tripRequest(), null, $other)->assertSessionHas('success');
    }

    public function test_driver_cannot_depart_early_or_with_lower_odometer(): void
    {
        $this->assign($this->tripRequest(['starts_at' => now()->addDays(2), 'ends_at' => now()->addDays(3)]));
        $task = VehicleAssignment::firstOrFail();
        $this->actingAs($this->driver)->post(route('pengemudi.tasks.confirm', $task));
        $this->post(route('pengemudi.tasks.depart', $task), ['odometer_start' => 1000])->assertSessionHas('error');
        $this->post(route('pengemudi.tasks.depart', $task), ['odometer_start' => 10])->assertSessionHasErrors('odometer_start');
        $this->assertSame('available', $this->vehicle->fresh()->status);
    }

    public function test_problem_on_return_sends_vehicle_to_maintenance_until_service_is_recorded(): void
    {
        $task = $this->departedTask();
        $this->actingAs($this->admin)->post(route('admin.kendaraan.requests.reject', $task->vehicle_request_id), ['rejection_reason' => 'Batal'])->assertSessionHas('error');

        $this->actingAs($this->driver)->post(route('pengemudi.tasks.return', $task), ['odometer_end' => 1100, 'return_condition' => 'needs_repair'])->assertSessionHasErrors('return_notes');
        $this->post(route('pengemudi.tasks.return', $task), ['odometer_end' => 1100, 'return_condition' => 'needs_repair', 'return_notes' => 'Rem bunyi'])->assertSessionHas('success');
        $this->assertSame(['maintenance', 1100.0], [$this->vehicle->fresh()->status, $this->vehicle->fresh()->odometer]);

        $this->actingAs($this->admin)->post(route('admin.kendaraan.vehicles.expenses.store', $this->vehicle), ['type' => 'service', 'spent_on' => today()->toDateString(), 'cost' => 350000, 'vendor' => 'Bengkel Maju', 'receipt_number' => 'S-1', 'no_receipt_reason' => 'Nota asli di bendahara', 'description' => 'Ganti kampas', 'next_service_km' => 1101, 'make_available' => 1])->assertSessionHasNoErrors();
        $this->assertSame('available', $this->vehicle->fresh()->status);
        $this->get(route('admin.kendaraan.vehicles.show', $this->vehicle))->assertOk()->assertSee('95 km');
        $this->get(route('admin.kendaraan.vehicles.show', [$this->vehicle, 'tab' => 'biaya']))->assertOk()->assertSee('Ganti kampas');

        $this->vehicle->fresh()->raiseOdometer(1200);
        $this->get(route('admin.kendaraan.vehicles.index', ['status' => 'attention']))->assertOk()->assertSee('B 1 A');
    }

    public function test_driver_fuel_receipt_counts_only_after_admin_verifies_it(): void
    {
        Storage::fake('local');
        $task = $this->departedTask();
        $this->vehicle->update(['annual_budget' => 1000000, 'monthly_fuel_liters' => 10]);
        $fuel = ['vehicle_assignment_id' => $task->id, 'type' => 'fuel', 'spent_on' => today()->toDateString(), 'fuel_type' => 'Pertamax', 'liters' => 20, 'cost' => 270000, 'vendor' => 'SPBU 34.1', 'receipt_number' => 'STR-9', 'odometer' => 1050];

        $this->get(route('pengemudi.expenses.index'))->assertOk()->assertSee('Kirim Bukti');
        $this->post(route('pengemudi.expenses.store'), $fuel)->assertSessionHasErrors('no_receipt_reason');
        $this->post(route('pengemudi.expenses.store'), ['fuel_type' => 'Pertalite'] + $fuel)->assertSessionHasErrors('fuel_type');
        $this->post(route('pengemudi.expenses.store'), ['odometer' => 900, 'no_receipt_reason' => 'Printer rusak'] + $fuel)->assertSessionHasErrors('odometer');
        $this->post(route('pengemudi.expenses.store'), ['type' => 'tax', 'description' => 'Pajak', 'no_receipt_reason' => 'x'] + $fuel)->assertSessionHasErrors('type');
        $this->post(route('pengemudi.expenses.store'), $fuel + ['documents' => [UploadedFile::fake()->create('struk.pdf', 20)]])->assertSessionHasNoErrors();
        $this->post(route('pengemudi.expenses.store'), $fuel + ['no_receipt_reason' => 'x'])->assertSessionHasErrors('receipt_number');

        $expense = VehicleExpense::sole();
        $document = $expense->documents()->sole();
        $this->get(route('pengemudi.expenses.documents.download', [$expense, $document]))->assertOk();
        $this->actingAs($this->userWithRole('pengemudi'))->get(route('pengemudi.expenses.documents.download', [$expense, $document]))->assertForbidden();
        $this->post(route('pengemudi.expenses.store'), $fuel + ['no_receipt_reason' => 'x'])->assertSessionHasErrors('vehicle_assignment_id');

        $this->actingAs($this->admin)->get(route('admin.kendaraan.reports.index'))->assertOk()->assertDontSee('270.000');
        $this->get(route('admin.kendaraan.expenses.index'))->assertOk()->assertSee('STR-9')->assertSee('20 dari 10 L');
        $this->post(route('admin.kendaraan.expenses.decide', $expense), ['decision' => 'verify'])->assertSessionHas('success');
        $this->get(route('admin.kendaraan.reports.index'))->assertSee('270.000')->assertDontSee('27%')->assertSee('20,0 dari 60 L');
        $this->get(route('admin.kendaraan.vehicles.card', $this->vehicle))->assertOk()->assertSee('STR-9');
        $this->assertSame(1050.0, $this->vehicle->fresh()->odometer);
    }

    public function test_handover_letters_and_vehicle_documents_follow_bmd_rules(): void
    {
        Storage::fake('local');
        $this->vehicle->update(['category' => 'official']);
        $this->assign($this->tripRequest())->assertSessionHas('error');
        $this->vehicle->update(['category' => 'operational', 'item_code' => '1.3.2.02.01']);
        VehicleRequest::query()->delete();

        $task = $this->departedTask();
        $this->get(route('pengemudi.tasks.letter', $task))->assertOk()->assertSee('seluruh risiko yang melekat')->assertSee('1.3.2.02.01');
        $this->post(route('pengemudi.tasks.return', $task), ['odometer_end' => 1100, 'return_condition' => 'good']);
        $this->actingAs($this->admin)->get(route('admin.kendaraan.requests.letter', $task->vehicle_request_id))->assertOk()->assertSee('Berita Acara Penyerahan Kembali');

        $this->post(route('admin.kendaraan.vehicles.documents.store', $this->vehicle), ['kind' => 'BPKB', 'documents' => [UploadedFile::fake()->create('bpkb.pdf', 20)]])->assertSessionHasNoErrors();
        $this->get(route('admin.kendaraan.vehicles.show', $this->vehicle))->assertOk()->assertSee('bpkb.pdf');
        $this->assertSame('BPKB', $this->vehicle->documents()->sole()->title);
    }

    public function test_dummy_data_fills_only_empty_vehicle_columns(): void
    {
        $this->vehicle->update(['bpkb_number' => 'ASLI-1']);
        $this->seed(VehicleDummySeeder::class);

        $vehicle = $this->vehicle->fresh();
        $this->assertSame(['ASLI-1', 10000000.0, 200, 7.0], [$vehicle->bpkb_number, $vehicle->annual_budget, $vehicle->monthly_fuel_liters, $vehicle->km_per_liter]);
        $this->assertStringStartsWith('CONTOH', $vehicle->chassis_number);
        $this->assertSame('B 1 A', $vehicle->license_plate);
    }

    public function test_expense_is_approved_by_an_uninvolved_official_before_it_is_paid(): void
    {
        $recorder = $this->userWithRole('super_admin');
        $official = $this->userWithRole('kasubbag');
        $cost = ['type' => 'repair', 'spent_on' => today()->toDateString(), 'cost' => 450000, 'vendor' => 'Bengkel Maju', 'description' => 'Ganti aki', 'no_receipt_reason' => 'Nota hilang'];
        $payment = ['paid_on' => today()->toDateString(), 'payment_reference' => 'BKU-12'];

        $this->actingAs($recorder)->post(route('admin.kendaraan.vehicles.expenses.store', $this->vehicle), $cost)->assertSessionHasNoErrors();
        $expense = VehicleExpense::sole();
        $this->post(route('admin.keuangan.vehicle-payments.pay', $expense), $payment)->assertSessionHas('error');
        $this->post(route('pejabat.approvals.decide', ['vehicle-expense', $expense->id]), ['decision' => 'approve'])->assertSessionHas('error');
        $this->assertSame([0, 1], [RequestApproval::pendingCount($recorder), RequestApproval::pendingCount($official)]);

        $this->actingAs($official)->get(route('pejabat.approvals.index'))->assertOk()->assertSee('Perbaikan Rp 450.000')->assertSee('Tanpa struk: Nota hilang');
        $this->post(route('pejabat.approvals.decide', ['vehicle-expense', $expense->id]), ['decision' => 'approve'])->assertSessionHas('success');
        $this->post(route('admin.keuangan.vehicle-payments.pay', $expense), $payment)->assertForbidden();
        $this->get(route('pejabat.approvals.index', ['tab' => 'riwayat']))->assertOk()->assertSee('B 1 A');

        $this->actingAs($this->admin)->post(route('admin.keuangan.vehicle-payments.pay', $expense), $payment)->assertForbidden();
        $this->actingAs($this->userWithRole('bendahara'))->get(route('admin.keuangan.vehicle-payments.index'))->assertOk()->assertSee('Catat pembayaran');
        $this->post(route('admin.keuangan.vehicle-payments.pay', $expense), ['payment_reference' => ''] + $payment)->assertSessionHasErrors('payment_reference');
        $this->post(route('admin.keuangan.vehicle-payments.pay', $expense), $payment)->assertSessionHas('success');
        $this->assertSame(['paid', $official->id], [$expense->fresh()->status, (int) $expense->fresh()->approved_by]);
        $this->actingAs($this->admin)->get(route('admin.kendaraan.expenses.index'))->assertSee('BKU-12');
        $this->get(route('admin.kendaraan.reports.index'))->assertSee('450.000');
    }

    public function test_official_rejection_removes_expense_from_the_report(): void
    {
        $expense = $this->vehicle->expenses()->create(['recorded_by_user_id' => $this->driver->id, 'verified_by_user_id' => $this->admin->id, 'type' => 'repair', 'spent_on' => today(), 'cost' => 450000, 'description' => 'Ganti aki', 'status' => 'verified']);

        $this->actingAs($this->userWithRole('kepala_bagian'))->post(route('pejabat.approvals.decide', ['vehicle-expense', $expense->id]), ['decision' => 'reject', 'note' => 'Harga tidak wajar'])->assertSessionHas('success');
        $this->assertSame(['rejected', 'Harga tidak wajar'], [$expense->fresh()->status, $expense->fresh()->rejection_reason]);
        $this->actingAs($this->admin)->get(route('admin.kendaraan.reports.index'))->assertOk()->assertDontSee('450.000');
    }
}
