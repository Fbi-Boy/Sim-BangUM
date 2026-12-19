<?php

namespace Tests\Feature;

use App\Models\CashRequest;
use App\Models\Role;
use App\Models\User;
use App\Support\RequestApproval;
use App\Support\RequestMenus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CashRequestFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;

    private User $head;

    private User $treasurer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->employee = $this->userWithRole('pegawai');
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
    private function files(string $name): array
    {
        return ['documents' => [UploadedFile::fake()->create($name, 20)]];
    }

    private function submit(array $overrides = []): CashRequest
    {
        $this->actingAs($this->employee)->post(route('pegawai.cash-requests.store'), $overrides + ['kind' => 'advance', 'purpose' => 'Konsumsi rapat', 'basis' => 'ST-01', 'amount' => 500000, 'needed_on' => today()->toDateString()] + $this->files('surat-tugas.pdf'))
            ->assertSessionHasNoErrors();

        return CashRequest::latest('id')->firstOrFail();
    }

    private function approve(CashRequest $cash, ?User $by = null)
    {
        return $this->actingAs($by ?? $this->head)->post(route('pejabat.approvals.decide', ['cash-request', $cash->id]), ['decision' => 'approve']);
    }

    private function pay(CashRequest $cash)
    {
        return $this->actingAs($this->treasurer)->post(route('admin.keuangan.cash-requests.pay', $cash), ['paid_on' => today()->toDateString(), 'payment_reference' => 'TRF-1']);
    }

    public function test_advance_goes_from_approval_to_payment_to_accountability(): void
    {
        $this->actingAs($this->employee)->post(route('pegawai.cash-requests.store'), ['kind' => 'advance', 'purpose' => 'Rapat', 'basis' => 'ST', 'amount' => 1])->assertSessionHasErrors(['documents', 'needed_on']);
        $cash = $this->submit();
        $this->pay($cash)->assertSessionHas('error');

        $deputy = $this->userWithRole('kasubbag');
        $this->approve($cash, $deputy)->assertSessionHas('error');
        $this->assertSame([0, 1], [RequestApproval::pendingCount($deputy), RequestApproval::pendingCount($this->head)]);
        $this->actingAs($this->head)->get(route('pejabat.approvals.index'))->assertOk()->assertSee('Uang panjar Rp 500.000')->assertSee('surat-tugas.pdf');
        $this->approve($cash)->assertSessionHas('success');

        $this->actingAs($this->treasurer)->get(route('admin.keuangan.cash-requests.index'))->assertOk()->assertSee('Catat pembayaran');
        $this->get(route('requests.documents.download', $cash->documents()->first()))->assertOk();
        $this->pay($cash)->assertSessionHas('success');

        $report = route('pegawai.cash-requests.report', $cash);
        $this->actingAs($this->userWithRole('pegawai'))->post($report, ['used_amount' => 1])->assertForbidden();
        $this->actingAs($this->employee)->post($report, ['used_amount' => 450000])->assertSessionHasErrors('documents');
        $this->post($report, ['used_amount' => 450000] + $this->files('nota.pdf'))->assertSessionHas('success');

        $settle = route('admin.keuangan.cash-requests.settle', $cash);
        $this->actingAs($this->treasurer)->get(route('admin.keuangan.cash-requests.index'))->assertSee('Sisa disetor Rp 50.000');
        $this->post($settle, ['decision' => 'accept'])->assertSessionHasErrors('settlement_reference');
        $this->post($settle, ['decision' => 'return', 'rejection_reason' => 'Nota tidak terbaca'])->assertSessionHas('success');
        $this->actingAs($this->employee)->get(route('pegawai.cash-requests.index'))->assertOk()->assertSee('Nota tidak terbaca')->assertSee('Kirim LPJ');
        $this->post($report, ['used_amount' => 450000] + $this->files('nota-2.pdf'))->assertSessionHas('success');
        $this->actingAs($this->treasurer)->post($settle, ['decision' => 'accept', 'settlement_reference' => 'STS-1'])->assertSessionHas('success');
        $this->assertSame(['settled', 50000.0, null], [$cash->fresh()->status, $cash->fresh()->difference(), $cash->fresh()->rejection_reason]);
    }

    public function test_reimbursement_is_settled_when_paid(): void
    {
        $cash = $this->submit(['kind' => 'reimburse', 'needed_on' => null]);
        $this->approve($cash);
        $this->pay($cash)->assertSessionHas('success');

        $this->assertSame('settled', $cash->fresh()->status);
        $this->actingAs($this->employee)->post(route('pegawai.cash-requests.report', $cash), ['used_amount' => 1] + $this->files('nota.pdf'))->assertSessionHas('error');
    }

    public function test_approver_cannot_also_pay(): void
    {
        $admin = $this->userWithRole('super_admin');
        $cash = $this->submit();
        $this->approve($cash, $admin)->assertSessionHas('success');

        $this->post(route('admin.keuangan.cash-requests.pay', $cash), ['paid_on' => today()->toDateString(), 'payment_reference' => 'X'])->assertSessionHas('error');
        $this->assertSame('approved', $cash->fresh()->status);
    }

    /** @param  list<string>  $allowed */
    #[DataProvider('roleMenus')]
    public function test_each_role_only_reaches_request_menus_that_fit(string $role, array $allowed): void
    {
        $this->actingAs($this->userWithRole($role));
        $dashboard = $this->get('/dashboard')->assertOk()->getContent();

        foreach (array_keys(RequestMenus::MENUS) as $menu) {
            $url = route("pegawai.$menu.index");
            $fits = in_array($menu, $allowed, true);
            $this->assertSame($fits ? 200 : 403, $this->get($url)->getStatusCode(), "$role: $menu");
            $this->assertSame($fits, str_contains($dashboard, '<a href="'.$url.'" class="sb-subitem'), "$role: sidebar $menu");
        }
    }

    /** @return array<string, array{string, list<string>}> */
    public static function roleMenus(): array
    {
        return [
            'pegawai' => ['pegawai', array_keys(RequestMenus::MENUS)],
            'pengemudi' => ['pengemudi', ['travel-requests', 'cash-requests']],
            'admin kendaraan' => ['admin_kendaraan', ['asset-loans', 'stock-requests', 'room-bookings', 'travel-requests', 'cash-requests']],
            'kepala bagian' => ['kepala_bagian', ['room-bookings', 'vehicle-requests', 'travel-requests']],
            'auditor' => ['auditor', []],
            'super admin' => ['super_admin', []],
        ];
    }
}
