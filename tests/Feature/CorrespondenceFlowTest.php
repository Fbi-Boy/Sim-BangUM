<?php

namespace Tests\Feature;

use App\Models\IncomingLetter;
use App\Models\OutgoingLetter;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CorrespondenceFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $kabag;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->admin = $this->userWithRole('admin_persuratan');
        $this->kabag = $this->userWithRole('kepala_bagian');
    }

    private function userWithRole(string $code): User
    {
        $role = Role::firstOrCreate(['code' => $code], ['name' => $code, 'is_active' => true]);
        $user = User::factory()->create();
        $user->roles()->attach($role->id, ['valid_from' => now()->subDay()]);

        return $user;
    }

    private function incoming(array $data = []): IncomingLetter
    {
        return IncomingLetter::create($data + ['register_year' => now()->year, 'agenda_sequence' => IncomingLetter::count() + 1, 'received_at' => now(),
            'sender_name' => 'Dinas Kominfo', 'subject' => 'Undangan rapat', 'registered_by_user_id' => $this->admin->id, 'status' => 'registered']);
    }

    private function outgoing(array $data = []): OutgoingLetter
    {
        return OutgoingLetter::create($data + ['register_year' => now()->year, 'agenda_sequence' => OutgoingLetter::count() + 1, 'subject' => 'Balasan undangan',
            'recipient_name' => 'Dinas Kominfo', 'created_by_user_id' => $this->admin->id, 'status' => 'draft'])->fresh();
    }

    public function test_outgoing_letter_goes_from_draft_through_revision_to_sent(): void
    {
        $incoming = $this->incoming();
        $this->actingAs($this->admin)->get(route('admin.persuratan.outgoing-letters.create', ['reply_to' => $incoming->id]))->assertOk()->assertSee('Balasan: Undangan rapat');
        $this->post(route('admin.persuratan.outgoing-letters.store'), ['subject' => 'Balasan', 'recipient_name' => 'Dinas Kominfo', 'incoming_letter_id' => $incoming->id,
            'documents' => [UploadedFile::fake()->create('konsep.pdf', 10, 'application/pdf')]])->assertSessionHasNoErrors();
        $letter = OutgoingLetter::firstOrFail();
        $document = $letter->documents()->firstOrFail();
        $adminShow = route('admin.persuratan.outgoing-letters.show', $letter);
        $decide = route('pejabat.outgoing-letters.decide', $letter);
        $this->get($adminShow)->assertOk()->assertSee('konsep.pdf');
        $this->get(route('admin.persuratan.incoming-letters.show', $incoming))->assertOk()->assertSee('Surat Balasan');
        $this->actingAs($this->kabag)->get(route('pejabat.outgoing-letters.show', $letter))->assertNotFound();

        $this->actingAs($this->admin)->post(route('admin.persuratan.outgoing-letters.submit', $letter))->assertSessionHas('success');
        $this->put(route('admin.persuratan.outgoing-letters.update', $letter), ['subject' => 'Diam-diam', 'recipient_name' => 'X'])->assertSessionHas('error');
        $this->delete(route('admin.persuratan.outgoing-letters.documents.delete', [$letter, $document]))->assertSessionHas('error');

        $this->actingAs($this->kabag)->get(route('pejabat.outgoing-letters.index'))->assertOk()->assertSee('Balasan');
        $this->get(route('pejabat.outgoing-letters.show', $letter))->assertOk()->assertSee('konsep.pdf');
        $this->get(route('outgoing-letters.documents.download', [$letter, $document]))->assertOk();
        $this->post($decide, ['decision' => 'return'])->assertSessionHasErrors('note');
        $this->post($decide, ['decision' => 'return', 'note' => 'Perbaiki tujuan'])->assertSessionHas('success');

        $this->actingAs($this->admin)->get($adminShow)->assertSee('Perbaiki tujuan');
        $this->put(route('admin.persuratan.outgoing-letters.update', $letter), ['subject' => 'Balasan', 'recipient_name' => 'Kepala Dinas Kominfo'])->assertSessionHas('success');
        $this->post(route('admin.persuratan.outgoing-letters.submit', $letter));
        $this->actingAs($this->kabag)->post($decide, ['decision' => 'approve'])->assertSessionHas('success');
        $this->post($decide, ['decision' => 'approve'])->assertSessionHas('error');

        $today = now()->toDateString();
        $send = ['official_letter_number' => '005/1/UM', 'letter_date' => $today, 'sent_at' => $today];
        $this->actingAs($this->admin)->get($adminShow)->assertOk()->assertSee('Tandai Terkirim');
        $this->post(route('admin.persuratan.outgoing-letters.send', $letter), $send)->assertSessionHas('success');
        $this->assertSame(['sent', '005/1/UM', 'Kepala Dinas Kominfo'], array_values($letter->refresh()->only('status', 'official_letter_number', 'recipient_name')));

        $other = $this->outgoing(['status' => 'approved']);
        $this->post(route('admin.persuratan.outgoing-letters.send', $other), $send)->assertSessionHasErrors('official_letter_number');
    }

    public function test_only_heads_approve_outgoing_letters_and_never_their_own(): void
    {
        $letter = $this->outgoing(['status' => 'submitted', 'submitted_at' => now()]);
        $this->actingAs($this->userWithRole('kasubbag'))->post(route('pejabat.outgoing-letters.decide', $letter), ['decision' => 'approve'])->assertForbidden();
        $this->actingAs($this->admin)->post(route('pejabat.outgoing-letters.decide', $letter), ['decision' => 'approve'])->assertForbidden();

        $super = $this->userWithRole('super_admin');
        $own = $this->outgoing(['status' => 'submitted', 'submitted_at' => now(), 'created_by_user_id' => $super->id]);
        $this->actingAs($super)->post(route('pejabat.outgoing-letters.decide', $own), ['decision' => 'approve'])->assertSessionHas('error');
        $this->assertSame('submitted', $own->refresh()->status);

        $draft = $this->outgoing();
        $this->post(route('admin.persuratan.outgoing-letters.send', $draft), [])->assertSessionHas('error');
        $this->assertSame('draft', $draft->refresh()->status);
    }

    public function test_incoming_letter_can_be_corrected_and_archived_at_the_right_time(): void
    {
        $this->actingAs($this->admin)->post(route('admin.persuratan.incoming-letters.store'), ['sender_name' => 'BPKAD', 'subject' => 'Permintaan data',
            'received_at' => now()->subDay()->toDateString(), 'confidentiality' => 'confidential', 'urgency' => 'urgent'])->assertSessionHasNoErrors();
        $letter = IncomingLetter::firstOrFail();
        $this->assertTrue($letter->received_at->isYesterday());
        $this->get(route('admin.persuratan.incoming-letters.index'))->assertOk()->assertSee('Rahasia')->assertSee('Segera');

        $fields = ['sender_name' => 'BPKAD Kota', 'subject' => 'Permintaan data', 'received_at' => now()->subDay()->toDateString()];
        $this->get(route('admin.persuratan.incoming-letters.edit', $letter))->assertOk();
        $this->put(route('admin.persuratan.incoming-letters.update', $letter), ['received_at' => now()->addDay()->toDateString()] + $fields)->assertSessionHasErrors('received_at');
        $this->put(route('admin.persuratan.incoming-letters.update', $letter), $fields + ['letter_date' => '0027-12-17'])->assertSessionHasErrors('letter_date');
        $this->put(route('admin.persuratan.incoming-letters.update', $letter), $fields + ['documents' => [UploadedFile::fake()->create('susulan.pdf', 10, 'application/pdf')]])->assertSessionHas('success');
        $this->assertSame('BPKAD Kota', $letter->refresh()->sender_name);
        $document = $letter->documents()->firstOrFail();
        $delete = route('admin.persuratan.incoming-letters.documents.delete', [$letter, $document]);

        $letter->update(['status' => 'in_process']);
        $this->delete($delete)->assertSessionHas('error');
        $this->post(route('admin.persuratan.incoming-letters.archive', $letter))->assertSessionHas('error');
        $letter->update(['status' => 'completed']);
        $this->put(route('admin.persuratan.incoming-letters.update', $letter), $fields)->assertSessionHas('error');
        $this->post(route('admin.persuratan.incoming-letters.archive', $letter))->assertSessionHas('success');
        $this->assertSame('archived', $letter->refresh()->status);

        $letter->update(['status' => 'registered']);
        $this->delete($delete)->assertSessionHas('success');
        $this->assertSame(0, $letter->documents()->count());
        Storage::disk('local')->assertMissing($document->path);
    }

    public function test_search_covers_letters_outside_the_current_page(): void
    {
        $this->incoming(['subject' => 'Surat paling lama']);
        $this->travel(1)->minutes();
        foreach (range(1, 12) as $i) {
            $this->incoming();
        }
        $index = fn (array $query) => $this->actingAs($this->admin)->get(route('admin.persuratan.incoming-letters.index', $query))->assertOk();
        $index([])->assertDontSee('Surat paling lama');
        $index(['q' => 'paling lama'])->assertSee('Surat paling lama')->assertDontSee('Undangan rapat');
        $index(['q' => now()->year.'/0001'])->assertSee('Surat paling lama')->assertDontSee('Undangan rapat');
        $index(['status' => 'completed'])->assertDontSee('Undangan rapat');
    }
}
