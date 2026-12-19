<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetLoan;
use App\Models\Role;
use App\Models\StockRequest;
use App\Models\SupplyCategory;
use App\Models\SupplyItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Asset $asset;

    private SupplyItem $item;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = $this->userWithRole('admin_inventaris');
        $category = AssetCategory::create(['code' => 'LPT', 'name' => 'Laptop', 'is_active' => true]);
        $this->asset = Asset::create(['asset_code' => 'A-1', 'asset_category_id' => $category->id, 'name' => 'Laptop rapat', 'condition' => 'good', 'status' => 'available', 'created_by_user_id' => $this->admin->id]);
        $supplyCategory = SupplyCategory::create(['code' => 'KRT', 'name' => 'Kertas', 'is_active' => true]);
        $this->item = SupplyItem::create(['sku' => 'A4', 'supply_category_id' => $supplyCategory->id, 'name' => 'Kertas A4', 'unit' => 'rim', 'minimum_stock' => 5, 'current_stock' => 10, 'is_active' => true]);
        $this->actingAs($this->admin);
    }

    private function userWithRole(string $code): User
    {
        $role = Role::firstOrCreate(['code' => $code], ['name' => $code, 'is_active' => true]);
        $user = User::factory()->create();
        $user->roles()->attach($role->id, ['valid_from' => now()->subDay()]);

        return $user;
    }

    private function loan(array $data = []): AssetLoan
    {
        return AssetLoan::create($data + ['loan_number' => 'L-'.AssetLoan::count(), 'asset_id' => $this->asset->id, 'requester_user_id' => User::factory()->create()->id,
            'starts_at' => now()->subDays(3), 'expected_return_at' => now()->subDay(), 'purpose' => 'Rapat', 'status' => 'approved']);
    }

    private function assetFields(array $data = []): array
    {
        return $data + ['asset_code' => 'A-1', 'asset_category_id' => $this->asset->asset_category_id, 'name' => 'Laptop rapat', 'condition' => 'good'];
    }

    public function test_late_loan_returned_broken_puts_asset_into_repair(): void
    {
        $loan = $this->loan();
        $show = route('admin.inventaris.loans.show', $loan);
        $this->get($show)->assertOk()->assertSee('Serahkan Aset');
        $this->post(route('admin.inventaris.loans.issue', $loan))->assertSessionHas('success');
        $this->get(route('admin.inventaris.loans.index', ['status' => 'overdue']))->assertOk()->assertSee($loan->loan_number);
        $this->get(route('admin.inventaris.loans.index', ['status' => 'issued']))->assertDontSee($loan->loan_number);
        $this->get($show)->assertOk()->assertSee('Terlambat');

        $return = route('admin.inventaris.loans.return', $loan);
        $this->post($return)->assertSessionHasErrors('return_condition');
        $this->post($return, ['return_condition' => 'major_damage'])->assertSessionHasErrors('return_note');
        $this->post($return, ['return_condition' => 'major_damage', 'return_note' => 'Layar pecah'])->assertSessionHas('success');
        $this->assertSame(['maintenance', 'major_damage'], array_values($this->asset->refresh()->only('status', 'condition')));
        $this->get($show)->assertOk()->assertSee('Layar pecah');
        $this->post($return, ['return_condition' => 'good'])->assertSessionHas('error');

        $next = $this->loan(['status' => 'submitted']);
        $this->actingAs($this->userWithRole('kepala_bagian'))->post(route('pejabat.approvals.decide', ['asset-loan', $next->id]), ['decision' => 'approve'])->assertSessionHas('error');
        $next->update(['status' => 'approved']);
        $this->actingAs($this->admin)->post(route('admin.inventaris.loans.issue', $next))->assertSessionHas('error');
    }

    public function test_asset_can_be_edited_but_status_is_locked_while_loaned(): void
    {
        $update = route('admin.inventaris.assets.update', $this->asset);
        $this->get(route('admin.inventaris.assets.edit', $this->asset))->assertOk();
        $this->put($update, $this->assetFields(['status' => 'loaned']))->assertSessionHasErrors('status');
        $this->put($update, $this->assetFields(['status' => 'maintenance', 'name' => 'Laptop aula']))->assertSessionHas('success');
        $this->assertSame(['maintenance', 'Laptop aula'], array_values($this->asset->refresh()->only('status', 'name')));

        $this->asset->update(['status' => 'loaned']);
        $this->put($update, $this->assetFields(['status' => 'available']))->assertSessionHas('success');
        $this->assertSame('loaned', $this->asset->refresh()->status);
        $this->get(route('admin.inventaris.assets.index', ['q' => 'rapat', 'status' => 'loaned']))->assertOk()->assertSee('A-1');
    }

    public function test_every_stock_change_is_written_to_the_stock_card(): void
    {
        $stock = route('admin.inventaris.supply-items.stock', $this->item);
        $this->post($stock, ['type' => 'in', 'quantity' => 0])->assertSessionHasErrors('quantity');
        $this->post($stock, ['type' => 'in', 'quantity' => 2.5, 'note' => 'Faktur 12'])->assertSessionHas('success');
        $this->post($stock, ['type' => 'adjustment', 'quantity' => 8])->assertSessionHasErrors('note');
        $this->post($stock, ['type' => 'adjustment', 'quantity' => 8, 'note' => 'Basah'])->assertSessionHas('success');

        $request = StockRequest::create(['request_number' => 'ATK-1', 'requester_user_id' => $this->admin->id, 'purpose' => 'Rapat', 'status' => 'approved']);
        $request->items()->create(['supply_item_id' => $this->item->id, 'requested_quantity' => 4, 'approved_quantity' => 4]);
        $issue = route('admin.inventaris.stock-requests.issue', $request);
        $this->get(route('admin.inventaris.stock-requests.index'))->assertOk()->assertSee('Sisa gudang');
        $this->post($issue)->assertSessionHas('success');
        $this->post($issue)->assertSessionHas('error');

        $this->assertEquals(4, $this->item->refresh()->current_stock);
        $this->assertEquals([2.5, -4.5, -4.0], $this->item->transactions()->orderBy('id')->pluck('quantity')->all());
        $this->assertEquals([12.5, 8.0, 4.0], $this->item->transactions()->orderBy('id')->pluck('balance_after')->all());
        $this->get(route('admin.inventaris.supply-items.show', $this->item))->assertOk()->assertSee('Faktur 12')->assertSee('ATK-1');
        $this->get(route('admin.inventaris.supply-items.index', ['status' => 'low']))->assertOk()->assertSee('Kertas A4');
    }

    public function test_failed_issue_leaves_stock_untouched(): void
    {
        $other = SupplyItem::create(['sku' => 'B5', 'supply_category_id' => $this->item->supply_category_id, 'name' => 'Kertas B5', 'unit' => 'rim', 'minimum_stock' => 0, 'current_stock' => 1, 'is_active' => true]);
        $request = StockRequest::create(['request_number' => 'ATK-1', 'requester_user_id' => $this->admin->id, 'purpose' => 'Rapat', 'status' => 'approved']);
        $request->items()->create(['supply_item_id' => $this->item->id, 'requested_quantity' => 4]);
        $request->items()->create(['supply_item_id' => $other->id, 'requested_quantity' => 3]);

        $this->post(route('admin.inventaris.stock-requests.issue', $request))->assertSessionHas('error', 'Stok kurang: Kertas B5');
        $this->assertEquals(10, $this->item->refresh()->current_stock);
        $this->assertSame(0, $this->item->transactions()->count());
        $this->assertSame('approved', $request->refresh()->status);
    }

    public function test_new_item_starts_with_opening_stock_and_can_be_deactivated(): void
    {
        $fields = ['sku' => 'PLP', 'supply_category_id' => $this->item->supply_category_id, 'name' => 'Pulpen', 'unit' => 'pcs', 'minimum_stock' => 2];
        $this->post(route('admin.inventaris.supply-items.store'), $fields + ['current_stock' => 20])->assertSessionHasNoErrors();
        $item = SupplyItem::where('sku', 'PLP')->firstOrFail();
        $this->assertEquals(20, $item->current_stock);
        $this->assertSame(['opening'], $item->transactions()->pluck('type')->all());

        $this->get(route('admin.inventaris.supply-items.edit', $item))->assertOk();
        $this->put(route('admin.inventaris.supply-items.update', $item), $fields + ['current_stock' => 999])->assertSessionHas('success');
        $this->assertEquals(20, $item->refresh()->current_stock);
        $this->assertFalse($item->is_active);

        $this->actingAs($this->userWithRole('pegawai'));
        $store = route('pegawai.stock-requests.store');
        $this->post($store, ['purpose' => 'Rapat', 'items' => [['id' => $item->id, 'qty' => 1]]])->assertSessionHasErrors('items.0.id');
        $this->post($store, ['purpose' => 'Rapat', 'items' => [['id' => $this->item->id, 'qty' => 1], ['id' => $this->item->id, 'qty' => 2]]])->assertSessionHas('success');
        $this->assertEquals(3, StockRequest::firstOrFail()->items()->sole()->requested_quantity);
    }

    public function test_inactive_category_cannot_be_used_for_new_assets(): void
    {
        $id = $this->asset->asset_category_id;
        $this->get(route('admin.inventaris.categories.index', ['edit' => $id]))->assertOk()->assertSee('Laptop');
        $this->get(route('admin.inventaris.categories.index', ['type' => 'supply']))->assertOk()->assertSee('Kertas');
        $this->post(route('admin.inventaris.categories.store', 'asset'), ['code' => 'LPT', 'name' => 'Ganda'])->assertSessionHasErrors('code');
        $this->put(route('admin.inventaris.categories.update', ['asset', $id]), ['code' => 'LPT', 'name' => 'Laptop'])->assertSessionHas('success');

        $this->post(route('admin.inventaris.assets.store'), $this->assetFields(['asset_code' => 'A-2']))->assertSessionHasErrors('asset_category_id');
        $this->put(route('admin.inventaris.assets.update', $this->asset), $this->assetFields(['status' => 'available']))->assertSessionHas('success');
    }
}
