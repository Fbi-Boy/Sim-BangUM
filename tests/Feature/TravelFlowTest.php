<?php

namespace Tests\Feature;

use App\Models\CashRequest;
use App\Models\OfficialTravelRequest;
use App\Models\Role;
use App\Models\User;
use App\Support\RequestApproval;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class TravelFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;

    private User $colleague;

    private User $admin;

    private User $head;

    private User $treasurer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->travelTo('2026-12-01 08:00');
        $this->employee = $this->userWithRole('pegawai');
        $this->colleague = $this->userWithRole('pegawai');
        $this->admin = $this->userWithRole('admin_perjalanan_dinas');
        $this->head = $this->userWithRole('kepala_bagian');
        $this->treasurer = $this->userWithRole('bendahara');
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
        return $overrides + ['purpose' => 'Rapat koordinasi', 'purpose_type' => 'duty', 'basis' => 'Und-01', 'scope' => 'outside', 'province' => 'Jawa Timur', 'destination' => 'Surabaya',
            'departure_at' => '2026-12-07 07:00', 'return_at' => '2026-12-09 17:00', 'transport_mode' => 'kereta'];
    }

    private function submit(array $overrides = []): OfficialTravelRequest
    {
        $this->actingAs($this->employee)->post(route('pegawai.travel-requests.store'), $this->form($overrides))->assertSessionHasNoErrors();

        return OfficialTravelRequest::latest('id')->firstOrFail();
    }

    private function verify(OfficialTravelRequest $travel, array ...$people): TestResponse
    {
        $input = [];
        foreach ($travel->participants as $index => $person) {
            $input[$person->id] = ($people[$index] ?? []) + ['position' => 'Staf', 'tier' => 'gol_3', 'lodging_mode' => 'hotel', 'transport' => 300000];
        }

        return $this->actingAs($this->admin)->post(route('admin.perjalanan-dinas.requests.verify', $travel), ['people' => $input]);
    }

    private function approve(OfficialTravelRequest $travel, ?User $by = null): TestResponse
    {
        return $this->actingAs($by ?? $this->head)->post(route('pejabat.approvals.decide', ['travel-request', $travel->id]), ['decision' => 'approve']);
    }

    private function approved(array $overrides = []): OfficialTravelRequest
    {
        $travel = $this->submit($overrides);
        $this->verify($travel)->assertSessionHas('success');
        $this->approve($travel)->assertSessionHas('success');

        return $travel->fresh();
    }

    /** @return array<string, mixed> */
    private function report(OfficialTravelRequest $travel, float $transport, float $hotel, array $overrides = []): array
    {
        $ids = $travel->participants->pluck('id');

        return $overrides + ['actual_return_at' => $travel->return_at->format('Y-m-d H:i'), 'report_notes' => 'Hasil rapat', 'transport' => $ids->mapWithKeys(fn ($id) => [$id => $transport])->all(),
            'lodging' => $ids->mapWithKeys(fn ($id) => [$id => $hotel])->all(), 'documents' => [UploadedFile::fake()->create('spd.pdf', 10)]];
    }

    private function pay(CashRequest $cash): TestResponse
    {
        return $this->actingAs($this->treasurer)->post(route('admin.keuangan.cash-requests.pay', $cash), ['paid_on' => today()->toDateString(), 'payment_reference' => 'TRF-1']);
    }

    public function test_trip_goes_from_cost_check_to_settlement(): void
    {
        $travel = $this->submit(['participant_ids' => [$this->colleague->id]]);
        $this->assertSame(0, RequestApproval::pendingCount($this->head));
        $this->approve($travel)->assertSessionHas('error');

        $this->actingAs($this->admin)->get(route('admin.perjalanan-dinas.requests.show', $travel))->assertOk()->assertSee('Teruskan ke Kabag');
        $this->verify($travel, [], ['tier' => 'gol_12', 'lodging_mode' => 'allowance'])->assertSessionHas('success');
        $this->assertEquals([[750000, 300000, 1628000], [675000, 300000, 488400]], $travel->participants()->get()->map(fn ($p) => [$p->daily_amount, $p->transport_amount, $p->lodging_amount])->all());

        $this->assertSame([1, 0], [RequestApproval::pendingCount($this->head), RequestApproval::pendingCount($this->userWithRole('kasubbag'))]);
        $this->approve($travel, $this->userWithRole('kasubbag'))->assertSessionHas('error');
        $this->actingAs($this->head)->get(route('pejabat.approvals.index'))->assertOk()->assertSee('Rp 4.141.400');
        $this->approve($travel)->assertSessionHas('success');
        $this->assertSame('090/001/426/2026', $travel->fresh()->assignment_number);

        $cash = $travel->cash()->sole();
        $this->assertSame(['approved', 4141400.0], [$cash->status, $cash->amount]);
        $this->pay($cash)->assertSessionHas('success');
        $this->get(route('admin.keuangan.cash-requests.index'))->assertOk()->assertSee('Surat tugas dan rincian biaya');

        foreach ([$this->employee, $this->colleague, $this->head, $this->admin, $this->treasurer] as $reader) {
            $this->actingAs($reader)->get(route('travel-requests.print', $travel))->assertOk()->assertSee('SURAT PERJALANAN DINAS');
        }
        $this->actingAs($this->userWithRole('pegawai'))->get(route('travel-requests.print', $travel))->assertForbidden();
        $this->actingAs($this->colleague)->get(route('pegawai.travel-requests.index'))->assertSee('Surabaya');

        $this->actingAs($this->employee)->post(route('pegawai.travel-requests.report', $travel), $this->report($travel, 250000, 1500000))->assertSessionHas('error');
        $this->travelTo('2026-12-10 08:00');
        $this->actingAs($this->colleague)->post(route('pegawai.travel-requests.report', $travel), $this->report($travel, 250000, 1500000))->assertForbidden();
        $this->actingAs($this->employee)->get(route('pegawai.travel-requests.show', $travel))->assertOk()->assertSee('16-12-2026');
        $this->post(route('pegawai.travel-requests.report', $travel), $this->report($travel, 250000, 1700000))->assertSessionHasErrors('lodging.'.$travel->participants->first()->id);
        $this->post(route('pegawai.cash-requests.report', $cash), ['used_amount' => 1])->assertForbidden();
        $this->post(route('pegawai.travel-requests.report', $travel), $this->report($travel, 250000, 1500000))->assertSessionHas('success');
        $this->assertSame(['reported', 3913400.0, 228000.0], [$travel->fresh()->status, $cash->fresh()->used_amount, $cash->fresh()->difference()]);

        $settle = route('admin.keuangan.cash-requests.settle', $cash);
        $this->actingAs($this->treasurer)->post($settle, ['decision' => 'return', 'rejection_reason' => 'Nota hotel buram'])->assertSessionHas('success');
        $this->actingAs($this->employee)->get(route('pegawai.travel-requests.show', $travel))->assertSee('Nota hotel buram')->assertSee('Kirim LPJ');
        $this->post(route('pegawai.travel-requests.report', $travel), $this->report($travel, 250000, 1500000))->assertSessionHas('success');
        $this->actingAs($this->treasurer)->post($settle, ['decision' => 'accept', 'settlement_reference' => 'STS-1'])->assertSessionHas('success');
        $this->assertSame(['completed', 'settled'], [$travel->fresh()->status, $cash->fresh()->status]);
    }

    public function test_trip_without_advance_is_paid_after_the_report_and_early_return_cuts_the_allowance(): void
    {
        $travel = $this->approved();
        $this->travelTo('2026-12-10 08:00');
        $this->actingAs($this->employee)->post(route('pegawai.travel-requests.report', $travel), $this->report($travel, 100000, 800000, ['actual_return_at' => '2026-12-08 20:00']))->assertSessionHasNoErrors();

        $cash = $travel->cash()->sole();
        $this->assertSame(['reported', 0.0, 1400000.0], [$cash->status, $cash->amount, $cash->used_amount]);
        $this->pay($cash)->assertSessionHas('error');
        $this->post(route('admin.keuangan.cash-requests.settle', $cash), ['decision' => 'accept', 'settlement_reference' => 'TRF-2'])->assertSessionHas('success');
        $this->assertSame('completed', $travel->fresh()->status);
    }

    public function test_rates_follow_region_duration_and_training(): void
    {
        $cases = [
            [['province' => 'DKI Jakarta', 'transport_mode' => 'udara'], ['tier' => 'eselon_3a'], [1590000, 300000, 1984000, 0]],
            [['purpose_type' => 'training', 'province' => 'DI Yogyakarta', 'departure_at' => '2026-12-14 07:00', 'return_at' => '2026-12-15 17:00'], ['lodging_mode' => 'shared'], [260000, 300000, 0, 0]],
            [['departure_at' => '2026-12-21 07:00', 'return_at' => '2026-12-21 14:00'], [], [0, 300000, 0, 0]],
            [['scope' => 'local', 'transport_mode' => 'darat', 'departure_at' => '2026-12-22 07:00', 'return_at' => '2026-12-22 14:00'], ['tier' => 'pppk_10'], [0, 75000, 0, 0]],
            [['scope' => 'local', 'transport_mode' => 'dinas', 'departure_at' => '2026-12-23 07:00', 'return_at' => '2026-12-23 14:00'], ['tier' => 'pppk_10'], [0, 0, 0, 0]],
            [['departure_at' => '2026-12-28 07:00', 'return_at' => '2026-12-28 20:00'], ['tier' => 'eselon_2b'], [400000, 300000, 0, 150000]],
        ];
        foreach ($cases as [$fields, $person, $expected]) {
            $travel = $this->submit($fields);
            $this->verify($travel, $person)->assertSessionHas('success');
            $row = $travel->participants()->sole();
            $this->assertEquals($expected, [$row->daily_amount, $row->transport_amount, $row->lodging_amount, $row->representation_amount]);
        }

        $local = OfficialTravelRequest::where('transport_mode', 'dinas')->sole();
        $this->approve($local)->assertSessionHas('success');
        $this->assertNull($local->cash);
        $this->actingAs($this->employee)->get(route('travel-requests.print', $local))->assertSee('FORM BUKTI KEHADIRAN')->assertDontSee('KUITANSI');
        $this->travelTo('2026-12-24 08:00');
        $this->post(route('pegawai.travel-requests.report', $local), $this->report($local, 0, 0))->assertSessionHas('success');
        $this->assertSame('completed', $local->fresh()->status);
    }

    public function test_overlapping_past_and_self_approved_trips_are_refused(): void
    {
        $this->submit(['participant_ids' => [$this->colleague->id]]);
        $this->actingAs($this->colleague)->post(route('pegawai.travel-requests.store'), $this->form(['departure_at' => '2026-12-09 08:00', 'return_at' => '2026-12-10 08:00']))->assertSessionHasErrors('departure_at');
        $this->post(route('pegawai.travel-requests.store'), $this->form(['departure_at' => '2026-11-20 08:00']))->assertSessionHasErrors('departure_at');

        $withHead = $this->submit(['participant_ids' => [$this->head->id], 'departure_at' => '2026-12-14 07:00', 'return_at' => '2026-12-14 20:00']);
        $this->verify($withHead)->assertSessionHas('success');
        $this->approve($withHead)->assertSessionHas('error');

        $this->travelTo('2026-12-15 08:00');
        $this->approve($withHead, $this->userWithRole('kepala_bagian'))->assertSessionHas('error');
        $this->actingAs($this->admin)->post(route('admin.perjalanan-dinas.requests.return', $withHead), ['rejection_reason' => 'Jadwal lewat'])->assertSessionHas('success');

        $this->actingAs($this->employee)->get(route('pegawai.travel-requests.edit', $withHead))->assertOk();
        $this->put(route('pegawai.travel-requests.update', $withHead), $this->form(['departure_at' => '2026-12-21 07:00', 'return_at' => '2026-12-21 20:00']))->assertSessionHasNoErrors();
        $this->assertSame(['submitted', 1], [$withHead->fresh()->status, $withHead->participants()->count()]);
    }

    public function test_cancelling_returns_the_advance_or_claims_the_cancellation_cost(): void
    {
        $unpaid = $this->approved();
        $cancel = fn ($travel, $data = []) => $this->actingAs($this->employee)->post(route('pegawai.travel-requests.cancel', $travel), $data + ['rejection_reason' => 'Rapat ditunda']);
        $cancel($unpaid)->assertSessionHas('success');
        $this->assertSame(['cancelled', 'cancelled'], [$unpaid->fresh()->status, $unpaid->cash->fresh()->status]);

        $paid = $this->approved();
        $this->pay($paid->cash)->assertSessionHas('success');
        $cancel($paid, ['cancellation_cost' => 50000])->assertSessionHasErrors('documents');
        $cancel($paid, ['cancellation_cost' => 50000, 'documents' => [UploadedFile::fake()->create('batal.pdf', 5)]])->assertSessionHas('success');
        $this->assertSame(['reported', 50000.0], [$paid->cash->fresh()->status, $paid->cash->fresh()->used_amount]);
        $this->actingAs($this->treasurer)->post(route('admin.keuangan.cash-requests.settle', $paid->cash), ['decision' => 'accept', 'settlement_reference' => 'STS-9'])->assertSessionHas('success');
        $this->assertSame('cancelled', $paid->fresh()->status);
    }
}
