<?php

namespace Tests\Feature;

use App\Models\BmdAsset;
use App\Models\BmdTransaction;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BmdFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        config(['bmd.location_code' => '', 'auth.password_max_days' => 0]);
        $role = Role::firstOrCreate(['code' => 'pengurus_bmd'], ['name' => 'Pengurus BMD', 'is_active' => true]);
        $user = User::factory()->create();
        $user->roles()->attach($role->id, ['valid_from' => now()->subDay()]);
        $this->actingAs($user);
    }

    private function fields(array $data = []): array
    {
        return $data + ['group_code' => '1.3.2', 'item_code' => '1.3.2.10.01.02.002', 'name' => 'Laptop', 'acquisition_method' => 'purchase', 'acquired_on' => '2024-03-05',
            'acquisition_document' => 'SPK-1', 'acquisition_value' => 10000000, 'is_capitalized' => 1, 'condition' => 'good', 'quantity' => 1, 'details' => ['brand' => 'Lenovo', 'certificate_number' => 'bukan milik golongan ini']];
    }

    private function asset(array $data = []): BmdAsset
    {
        $this->post(route('admin.barang-daerah.assets.store'), $this->fields($data))->assertSessionHasNoErrors();

        return BmdAsset::latest('id')->firstOrFail();
    }

    private function transact(BmdAsset $asset, string $type, array $data = [])
    {
        return $this->post(route('admin.barang-daerah.assets.transactions.store', $asset), $data + ['type' => $type, 'transaction_date' => now()->toDateString(), 'document_number' => 'BA-1', 'description' => 'Uji']);
    }

    private function reportRow(string $code, array $query = []): array
    {
        return $this->get(route('admin.barang-daerah.reports.index', $query))->assertOk()->viewData('rows')->firstWhere('code', $code);
    }

    public function test_item_code_must_match_its_group_and_each_unit_gets_its_own_nibar(): void
    {
        $store = route('admin.barang-daerah.assets.store');
        $this->get(route('admin.barang-daerah.assets.create'))->assertOk();
        $this->post($store, $this->fields(['item_code' => '1.3.1.01.01.01.001']))->assertSessionHasErrors('item_code');
        $this->post($store, $this->fields(['item_code' => '1.3.2']))->assertSessionHasErrors('item_code');
        $this->post($store, $this->fields(['acquisition_document' => '']))->assertSessionHasErrors('acquisition_document');

        $this->asset(['quantity' => 3, 'documents' => [UploadedFile::fake()->create('bast.pdf', 5, 'application/pdf')]]);
        $this->assertSame(['2024.132100102002.000001', '2024.132100102002.000002', '2024.132100102002.000003'], BmdAsset::orderBy('id')->pluck('bmd_code')->all());
        $asset = BmdAsset::firstOrFail();
        $this->assertSame(['brand' => 'Lenovo'], $asset->details);
        $this->assertSame(3, BmdTransaction::where('type', 'acquisition')->count());
        $this->get(route('admin.barang-daerah.assets.show', $asset))->assertOk()->assertSee('SPK-1')->assertSee('bast.pdf');
        $this->get(route('admin.barang-daerah.assets.documents.download', [$asset, $asset->documents()->firstOrFail()]))->assertOk();
        $this->get(route('admin.barang-daerah.assets.documents.download', [BmdAsset::latest('id')->first(), $asset->documents()->firstOrFail()]))->assertNotFound();
    }

    public function test_every_transaction_needs_a_source_document_and_updates_the_asset(): void
    {
        $asset = $this->asset();
        $room = Room::create(['room_code' => 'R1', 'name' => 'Ruang Rapat', 'capacity' => 10, 'status' => 'available']);
        $this->transact($asset, 'placement', ['room_id' => $room->id, 'document_number' => ''])->assertSessionHasErrors('document_number');
        $this->transact($asset, 'placement', ['room_id' => $room->id, 'holder_name' => 'Budi'])->assertSessionHas('success');
        $this->get(route('admin.barang-daerah.room-cards.index', ['room' => $room->id]))->assertOk()->assertSee($asset->bmd_code)->assertSee('Budi');

        $this->transact($asset, 'maintenance', ['cost' => 250000])->assertSessionHas('success');
        $this->assertEquals(10000000, $asset->refresh()->acquisition_value);
        $this->transact($asset, 'capital', ['cost' => 2000000])->assertSessionHas('success');
        $this->assertEquals(12000000, $asset->refresh()->acquisition_value);

        $this->transact($asset, 'inventory', ['found' => 1])->assertSessionHasErrors('condition');
        $this->transact($asset, 'inventory', ['found' => 0])->assertSessionHas('success');
        $this->assertSame('missing', $asset->refresh()->bmd_status);
        $this->transact($asset, 'inventory', ['found' => 1, 'condition' => 'major_damage'])->assertSessionHas('success');
        $this->assertSame(['active', 'major_damage'], array_values($asset->refresh()->only('bmd_status', 'condition')));
    }

    public function test_deleted_asset_leaves_the_list_but_keeps_its_card(): void
    {
        $asset = $this->asset();
        $this->transact($asset, 'deletion')->assertSessionHasErrors('reason');
        $this->transact($asset, 'deletion', ['reason' => 'destruction', 'document_number' => 'SK-9'])->assertSessionHas('success');

        $this->transact($asset, 'condition', ['condition' => 'good'])->assertSessionHas('error');
        $this->put(route('admin.barang-daerah.assets.update', $asset), $this->fields())->assertSessionHas('error');
        $this->get(route('admin.barang-daerah.assets.show', $asset))->assertOk()->assertSee('SK-9')->assertSee('Pemusnahan');
        $this->assertStringNotContainsString($asset->bmd_code, $this->get(route('admin.barang-daerah.reports.export'))->assertOk()->streamedContent());
    }

    public function test_semester_report_follows_document_dates_and_reclassification(): void
    {
        $this->travelTo('2027-09-10');
        $old = $this->asset();
        $this->asset(['acquired_on' => '2027-08-01', 'acquisition_value' => 5000000]);
        $this->transact($old, 'capital', ['cost' => 1000000]);
        $row = $this->reportRow('1.3.2', ['year' => 2027, 'semester' => 2]);
        $this->assertEquals([1, 10000000, 1, 6000000, 0, 0], array_values(array_slice($row, 2)));
        $this->assertEquals(0, $this->reportRow('1.3.2', ['year' => 2027, 'semester' => 1])['added_count']);

        $update = route('admin.barang-daerah.assets.update', $old);
        $nibar = $old->bmd_code;
        $moved = $this->fields(['group_code' => '1.5.4', 'item_code' => '1.5.4.01.01.01.001', 'acquisition_value' => 11000000]);
        $this->put($update, $moved)->assertSessionHasErrors(['transaction_date', 'document_number']);
        $this->put($update, $moved + ['transaction_date' => '2027-09-01', 'document_number' => 'BA-2', 'description' => 'Rusak berat'])->assertSessionHas('success');
        $this->assertSame($nibar, $old->refresh()->bmd_code);
        $this->assertEquals([1, 10000000, 1, 6000000, 1, 11000000], array_values(array_slice($this->reportRow('1.3.2'), 2)));
        $this->assertEquals(11000000, $this->reportRow('1.5.4')['added_value']);
    }

    public function test_old_data_without_group_can_be_completed_and_inventory_deadline_is_flagged(): void
    {
        $legacy = BmdAsset::create(['bmd_code' => 'BMD-1', 'name' => 'Aset lama', 'year_acquired' => 2020, 'acquisition_value' => 1000000, 'condition' => 'good', 'bmd_status' => 'active']);
        $index = route('admin.barang-daerah.assets.index');
        $this->get($index.'?status=unclassified')->assertOk()->assertSee('BMD-1');
        $this->get(route('admin.barang-daerah.assets.edit', $legacy))->assertOk()->assertSee('Lengkapi Data BMD');
        $this->put(route('admin.barang-daerah.assets.update', $legacy), $this->fields(['name' => 'Aset lama', 'acquired_on' => now()->subYears(6)->toDateString(), 'transaction_date' => now()->toDateString(), 'document_number' => 'BA-3', 'description' => 'Melengkapi data']))->assertSessionHas('success');
        $this->assertStringEndsWith('.132100102002.000001', $legacy->refresh()->bmd_code);

        $this->get($index.'?status=inventory_due')->assertSee('Aset lama');
        $this->transact($legacy, 'inventory', ['found' => 1, 'condition' => 'good']);
        $this->get($index.'?status=inventory_due')->assertDontSee('Aset lama');
    }

    public function test_export_neutralizes_spreadsheet_formulas(): void
    {
        $this->asset(['name' => '=HYPERLINK("x")']);
        $this->assertStringContainsString("'=HYPERLINK", $this->get(route('admin.barang-daerah.reports.export'))->streamedContent());
    }
}
