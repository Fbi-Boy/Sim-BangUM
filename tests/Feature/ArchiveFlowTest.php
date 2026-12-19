<?php

namespace Tests\Feature;

use App\Models\ArchiveClassification;
use App\Models\ArchiveRecord;
use App\Models\IncomingLetter;
use App\Models\OutgoingLetter;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArchiveFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $archivist;

    private ArchiveClassification $classification;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $role = Role::firstOrCreate(['code' => 'petugas_arsip'], ['name' => 'Petugas Arsip', 'is_active' => true]);
        $this->archivist = User::factory()->create();
        $this->archivist->roles()->attach($role->id, ['valid_from' => now()->subDay()]);
        $this->classification = ArchiveClassification::create(['code' => '005.1', 'name' => 'Undangan', 'retention_active_months' => 24, 'is_active' => true]);
        $this->actingAs($this->archivist);
    }

    private function record(array $data = []): ArchiveRecord
    {
        $this->post(route('admin.arsip.records.store'), $data + ['archive_classification_id' => $this->classification->id, 'title' => 'Laporan'])->assertSessionHasNoErrors();

        return ArchiveRecord::latest('id')->firstOrFail();
    }

    public function test_handed_over_letter_is_registered_once_with_its_documents(): void
    {
        $letter = IncomingLetter::create(['register_year' => 2026, 'agenda_sequence' => 7, 'received_at' => now(), 'letter_date' => '2026-01-31', 'sender_name' => 'Dinas Kominfo',
            'subject' => 'Undangan rapat', 'registered_by_user_id' => $this->archivist->id, 'status' => 'completed']);
        Storage::disk('local')->put('letters/a.pdf', 'isi');
        $document = $letter->documents()->create(['title' => 'a.pdf', 'disk' => 'local', 'path' => 'letters/a.pdf', 'original_filename' => 'a.pdf', 'mime_type' => 'application/pdf', 'file_size_bytes' => 3, 'uploaded_by_user_id' => $this->archivist->id]);
        OutgoingLetter::create(['register_year' => 2026, 'agenda_sequence' => 3, 'subject' => 'Balasan terkirim', 'recipient_name' => 'BPKAD', 'created_by_user_id' => $this->archivist->id, 'status' => 'sent', 'sent_at' => now()]);

        $ready = route('admin.arsip.ready-letters.index');
        $this->get($ready)->assertOk()->assertSee('Balasan terkirim')->assertDontSee('Undangan rapat');
        $letter->update(['status' => 'archived']);
        $this->get($ready)->assertSee('Undangan rapat');
        $this->get($ready.'?status=outgoing')->assertDontSee('Undangan rapat');
        $this->get($ready.'?q=Kominfo')->assertSee('Undangan rapat')->assertDontSee('Balasan terkirim');

        $source = 'incoming-'.$letter->id;
        $this->get(route('admin.arsip.records.create', ['source' => $source]))->assertOk()->assertSee('2026/0007');
        $record = $this->record(['source' => $source, 'title' => 'Undangan rapat', 'record_date' => '2026-01-31']);
        $this->assertTrue($record->source->is($letter));
        $this->assertSame('2028-01-31', $record->retention_until->toDateString());
        $this->get(route('admin.arsip.records.show', $record))->assertOk()->assertSee('a.pdf');
        $this->get(route('admin.arsip.records.download', [$record, $document]))->assertOk();
        $this->get(route('admin.arsip.records.download', [$this->record(), $document]))->assertNotFound();

        $this->get($ready)->assertDontSee('Undangan rapat');
        $this->post(route('admin.arsip.records.store'), ['source' => $source, 'archive_classification_id' => $this->classification->id, 'title' => 'Ganda'])->assertSessionHas('error');
        $this->assertSame(1, ArchiveRecord::whereNotNull('source_id')->count());
    }

    public function test_codes_stay_unique_after_a_record_is_removed(): void
    {
        $first = $this->record();
        $second = $this->record();
        $first->delete();

        $this->assertSame((int) substr($second->archive_code, -4) + 1, (int) substr($this->record()->archive_code, -4));
    }

    public function test_record_can_be_corrected_until_its_final_decision(): void
    {
        $record = $this->record(['record_date' => now()->toDateString()]);
        $dispose = route('admin.arsip.records.dispose', $record);
        $fields = ['archive_classification_id' => $this->classification->id, 'title' => 'Laporan akhir'];
        $this->post($dispose, ['decision' => 'permanent'])->assertSessionHas('error');
        $this->get(route('admin.arsip.records.edit', $record))->assertOk();
        $this->put(route('admin.arsip.records.update', $record), $fields + ['record_date' => now()->addDay()->toDateString()])->assertSessionHasErrors('record_date');
        $this->put(route('admin.arsip.records.update', $record), $fields + ['record_date' => now()->subYears(3)->toDateString(),
            'documents' => [UploadedFile::fake()->create('scan.pdf', 10, 'application/pdf')]])->assertSessionHas('success');
        $this->assertTrue($record->refresh()->isDue());
        $this->get(route('admin.arsip.records.index', ['status' => 'due']))->assertOk()->assertSee('Laporan akhir');
        $this->get(route('admin.arsip.records.index', ['status' => 'active']))->assertDontSee('Laporan akhir');

        $this->post($dispose, ['decision' => 'destroyed'])->assertSessionHasErrors('disposal_reference');
        $this->classification->update(['final_disposition' => 'permanent']);
        $this->post($dispose, ['decision' => 'destroyed', 'disposal_reference' => 'BA-1'])->assertSessionHasErrors('decision');
        $this->classification->update(['final_disposition' => 'destroyed']);
        $this->post($dispose, ['decision' => 'destroyed', 'disposal_reference' => 'BA-1'])->assertSessionHas('success');
        $this->assertSame('destroyed', $record->refresh()->archive_status);
        $this->get(route('admin.arsip.records.show', $record))->assertOk()->assertSee('BA-1');

        $this->put(route('admin.arsip.records.update', $record), $fields)->assertSessionHas('error');
        $this->delete(route('admin.arsip.records.documents.delete', [$record, $record->documents()->firstOrFail()]))->assertSessionHas('error');
    }

    public function test_classification_change_updates_retention_and_inactive_one_is_not_selectable(): void
    {
        $record = $this->record(['record_date' => '2026-01-15']);
        $update = route('admin.arsip.classifications.update', $this->classification);
        $this->get(route('admin.arsip.classifications.index', ['edit' => $this->classification->id]))->assertOk()->assertSee('Ubah Klasifikasi');
        $this->put($update, ['code' => '005.1', 'name' => 'Undangan', 'retention_active_months' => 12])->assertSessionHas('success');

        $this->assertSame('2027-01-15', $record->refresh()->retention_until->toDateString());
        $this->assertFalse($this->classification->refresh()->is_active);
        $this->post(route('admin.arsip.records.store'), ['archive_classification_id' => $this->classification->id, 'title' => 'Baru'])->assertSessionHasErrors('archive_classification_id');
        $this->put(route('admin.arsip.records.update', $record), ['archive_classification_id' => $this->classification->id, 'title' => 'Tetap boleh'])->assertSessionHas('success');
    }

    public function test_other_roles_cannot_open_the_archive(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.arsip.ready-letters.index'))->assertForbidden();
    }
}
