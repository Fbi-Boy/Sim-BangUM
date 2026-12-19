<?php

namespace Tests\Feature\Disposition;

use App\Models\Document;
use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DispositionFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $kabag;

    private User $kasubbag;

    private User $pegawai;

    private IncomingLetter $letter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->admin = $this->userWithRole('admin_persuratan');
        $this->kabag = $this->userWithRole('kepala_bagian');
        $this->kasubbag = $this->userWithRole('kasubbag');
        $this->pegawai = $this->userWithRole('pegawai');

        $this->letter = IncomingLetter::create([
            'register_year' => now()->year,
            'agenda_sequence' => 1,
            'received_at' => now(),
            'sender_name' => 'Dinas Kominfo',
            'subject' => 'Undangan rapat koordinasi',
            'registered_by_user_id' => $this->admin->id,
            'status' => IncomingLetter::STATUS_REGISTERED,
        ]);
    }

    private function userWithRole(string $code): User
    {
        $role = Role::firstOrCreate(['code' => $code], ['name' => $code, 'is_active' => true]);
        $user = User::factory()->create();
        $user->roles()->attach($role->id, ['valid_from' => now()->subDay()]);

        return $user;
    }

    private function forwardToKabag(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.persuratan.incoming-letters.forward', $this->letter), ['directed_to_user_id' => $this->kabag->id])
            ->assertRedirect();
    }

    private function kabagDisposesTo(User $to, array $extra = []): LetterDisposition
    {
        $this->actingAs($this->kabag)
            ->post(route('pejabat.dispositions.letters.store', $this->letter), $extra + [
                'to_user_ids' => [$to->id],
                'instruction' => 'Tindak lanjuti',
                'priority' => 'normal',
                'due_at' => now()->addDays(7)->toDateString(),
            ])
            ->assertSessionHasNoErrors();

        return LetterDisposition::where('to_user_id', $to->id)->latest('id')->firstOrFail();
    }

    private function forwardTo(LetterDisposition $parent, User $from, User $to, array $extra = [])
    {
        return $this->actingAs($from)
            ->post(route('pejabat.dispositions.forward.store', $parent), $extra + [
                'to_user_ids' => [$to->id],
                'instruction' => 'Kerjakan',
                'priority' => 'normal',
            ]);
    }

    private function workAndSubmit(LetterDisposition $d, User $as): void
    {
        $this->actingAs($as)->post(route('dispositions.update', $d), ['status' => 'in_progress', 'progress_note' => 'Mulai'])->assertSessionHasNoErrors();
        $this->actingAs($as)->post(route('dispositions.submit', $d), ['progress_note' => 'Selesai dikerjakan'])->assertRedirect(route('dispositions.index'));
    }

    public function test_admin_forwards_letter_to_kabag(): void
    {
        $this->forwardToKabag();

        $this->letter->refresh();
        $this->assertSame(IncomingLetter::STATUS_AWAITING_DIRECTION, $this->letter->status);
        $this->assertSame($this->kabag->id, (int) $this->letter->directed_to_user_id);
    }

    public function test_admin_can_only_forward_to_kabag(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.persuratan.incoming-letters.forward', $this->letter), ['directed_to_user_id' => $this->pegawai->id])
            ->assertSessionHasErrors('directed_to_user_id');
    }

    public function test_admin_cannot_create_disposition(): void
    {
        $this->forwardToKabag();

        $this->actingAs($this->admin)
            ->post(route('pejabat.dispositions.letters.store', $this->letter), ['to_user_ids' => [$this->pegawai->id], 'instruction' => 'x', 'priority' => 'normal'])
            ->assertForbidden();
    }

    public function test_full_cascade_kabag_kasubbag_pegawai_until_letter_completed(): void
    {
        $this->forwardToKabag();
        $top = $this->kabagDisposesTo($this->kasubbag);
        $this->assertSame(IncomingLetter::STATUS_IN_PROCESS, $this->letter->fresh()->status);

        $this->forwardTo($top, $this->kasubbag, $this->pegawai)->assertSessionHasNoErrors();
        $this->assertSame(LetterDisposition::STATUS_DELEGATED, $top->fresh()->status);

        $child = LetterDisposition::where('parent_disposition_id', $top->id)->firstOrFail();
        $this->assertSame($this->kasubbag->id, (int) $child->from_user_id);
        $this->assertTrue($child->due_at->equalTo($top->due_at), 'Anak mewarisi tenggat induk');

        $this->workAndSubmit($child, $this->pegawai);

        // Kasubbag mereview hasil pegawai -> induk naik ke review Kabag
        $this->actingAs($this->kasubbag)->post(route('pejabat.reviews.approve', $child))->assertRedirect();
        $this->assertSame(LetterDisposition::STATUS_APPROVED, $child->fresh()->status);
        $this->assertSame(LetterDisposition::STATUS_SUBMITTED, $top->fresh()->status);

        // Kabag approve -> surat selesai
        $this->actingAs($this->kabag)->post(route('pejabat.reviews.approve', $top))->assertRedirect();
        $this->assertSame(LetterDisposition::STATUS_APPROVED, $top->fresh()->status);
        $this->assertSame(IncomingLetter::STATUS_COMPLETED, $this->letter->fresh()->status);
    }

    public function test_parent_waits_for_all_children(): void
    {
        $pegawai2 = $this->userWithRole('pegawai');
        $this->forwardToKabag();
        $top = $this->kabagDisposesTo($this->kasubbag);
        $this->forwardTo($top, $this->kasubbag, $this->pegawai, ['to_user_ids' => [$this->pegawai->id, $pegawai2->id]])->assertSessionHasNoErrors();

        [$c1, $c2] = LetterDisposition::where('parent_disposition_id', $top->id)->orderBy('id')->get()->all();
        $this->workAndSubmit($c1, $this->pegawai);
        $this->actingAs($this->kasubbag)->post(route('pejabat.reviews.approve', $c1));

        $this->assertSame(LetterDisposition::STATUS_DELEGATED, $top->fresh()->status);

        $this->workAndSubmit($c2, $pegawai2);
        $this->actingAs($this->kasubbag)->post(route('pejabat.reviews.approve', $c2));

        $this->assertSame(LetterDisposition::STATUS_SUBMITTED, $top->fresh()->status);
    }

    public function test_kabag_direct_to_pegawai_closes_letter(): void
    {
        $this->forwardToKabag();
        $d = $this->kabagDisposesTo($this->pegawai);
        $this->workAndSubmit($d, $this->pegawai);

        $this->actingAs($this->kabag)->post(route('pejabat.reviews.approve', $d));

        $this->assertSame(IncomingLetter::STATUS_COMPLETED, $this->letter->fresh()->status);
    }

    public function test_returned_result_goes_back_to_receiver(): void
    {
        $this->forwardToKabag();
        $d = $this->kabagDisposesTo($this->pegawai);
        $this->workAndSubmit($d, $this->pegawai);

        $this->actingAs($this->kabag)->post(route('pejabat.reviews.reject', $d), ['reason' => 'Lengkapi lampiran'])->assertRedirect();

        $this->assertSame(LetterDisposition::STATUS_RETURNED, $d->fresh()->status);
        $this->actingAs($this->pegawai)->post(route('dispositions.submit', $d), ['progress_note' => 'Sudah dilengkapi'])->assertRedirect();
        $this->assertSame(LetterDisposition::STATUS_SUBMITTED, $d->fresh()->status);
    }

    public function test_pegawai_cannot_forward_or_review(): void
    {
        $this->forwardToKabag();
        $d = $this->kabagDisposesTo($this->pegawai);

        $this->forwardTo($d, $this->pegawai, $this->userWithRole('pegawai'))->assertForbidden();
        $this->actingAs($this->pegawai)->post(route('pejabat.reviews.approve', $d))->assertForbidden();
    }

    public function test_kasubbag_cannot_dispose_to_kabag(): void
    {
        $this->forwardToKabag();
        $top = $this->kabagDisposesTo($this->kasubbag);

        $this->forwardTo($top, $this->kasubbag, $this->kabag)->assertSessionHasErrors('to_user_ids.0');
    }

    public function test_child_due_date_cannot_exceed_parent(): void
    {
        $this->forwardToKabag();
        $top = $this->kabagDisposesTo($this->kasubbag, ['due_at' => now()->addDays(3)->toDateString()]);

        $this->forwardTo($top, $this->kasubbag, $this->pegawai, ['due_at' => now()->addDays(10)->toDateString()])
            ->assertSessionHasErrors('due_at');
    }

    public function test_delegated_disposition_cannot_be_submitted_while_children_open(): void
    {
        $this->forwardToKabag();
        $top = $this->kabagDisposesTo($this->kasubbag);
        $this->forwardTo($top, $this->kasubbag, $this->pegawai);

        $this->actingAs($this->kasubbag)->post(route('dispositions.submit', $top), ['progress_note' => 'x'])->assertSessionHas('error');
        $this->actingAs($this->kasubbag)->post(route('dispositions.update', $top), ['status' => 'in_progress', 'progress_note' => 'x'])->assertSessionHas('error');
        $this->assertSame(LetterDisposition::STATUS_DELEGATED, $top->fresh()->status);
    }

    public function test_other_kabag_cannot_dispose_letter_directed_elsewhere(): void
    {
        $otherKabag = $this->userWithRole('kepala_bagian');
        $this->forwardToKabag();

        $this->actingAs($otherKabag)
            ->post(route('pejabat.dispositions.letters.store', $this->letter), ['to_user_ids' => [$this->pegawai->id], 'instruction' => 'x', 'priority' => 'normal'])
            ->assertForbidden();
    }

    public function test_admin_cannot_forward_to_kabag_with_expired_role(): void
    {
        $this->kabag->roles()->updateExistingPivot($this->kabag->roles()->first()->id, ['valid_until' => now()->subMinute()]);

        $this->actingAs($this->admin)
            ->post(route('admin.persuratan.incoming-letters.forward', $this->letter), ['directed_to_user_id' => $this->kabag->id])
            ->assertSessionHasErrors('directed_to_user_id');
    }

    public function test_only_involved_users_can_download_attachment(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('letters/surat.pdf', 'isi surat');
        $document = Document::create([
            'title' => 'surat.pdf', 'documentable_type' => IncomingLetter::class, 'documentable_id' => $this->letter->id,
            'disk' => 'local', 'path' => 'letters/surat.pdf', 'original_filename' => 'surat.pdf',
            'mime_type' => 'application/pdf', 'file_size_bytes' => 9, 'uploaded_by_user_id' => $this->admin->id,
        ]);
        $this->forwardToKabag();
        $this->kabagDisposesTo($this->pegawai);
        $url = route('letters.documents.download', [$this->letter, $document]);

        $this->actingAs($this->pegawai)->get($url)->assertOk()->assertDownload('surat.pdf');
        $this->actingAs($this->kasubbag)->get($url)->assertForbidden();
    }

    public function test_legacy_completed_disposition_does_not_block_letter_completion(): void
    {
        $this->forwardToKabag();
        LetterDisposition::create([
            'incoming_letter_id' => $this->letter->id, 'from_user_id' => $this->kabag->id, 'to_user_id' => $this->kasubbag->id,
            'instruction' => 'Data lama', 'priority' => 'normal', 'status' => 'completed',
        ]);
        $disposition = $this->kabagDisposesTo($this->pegawai);
        $this->workAndSubmit($disposition, $this->pegawai);
        $this->actingAs($this->kabag)->post(route('pejabat.reviews.approve', $disposition));

        $this->assertSame(IncomingLetter::STATUS_COMPLETED, $this->letter->fresh()->status);
    }

    public function test_result_attachment_reaches_every_reviewer_but_not_outsiders(): void
    {
        Storage::fake('local');
        $this->forwardToKabag();
        $top = $this->kabagDisposesTo($this->kasubbag);
        $this->forwardTo($top, $this->kasubbag, $this->pegawai);
        $child = LetterDisposition::where('parent_disposition_id', $top->id)->firstOrFail();
        $this->actingAs($this->pegawai)->post(route('dispositions.update', $child), ['status' => 'in_progress', 'progress_note' => 'Mulai']);

        $this->post(route('dispositions.submit', $child), ['progress_note' => 'x', 'documents' => [UploadedFile::fake()->create('virus.exe', 5)]])
            ->assertSessionHasErrors('documents.0');
        $this->post(route('dispositions.submit', $child), ['progress_note' => 'Selesai', 'documents' => [UploadedFile::fake()->create('laporan.pdf', 5, 'application/pdf')]])
            ->assertSessionHasNoErrors();

        $document = Document::where('original_filename', 'laporan.pdf')->firstOrFail();
        $url = route('dispositions.documents.download', [$child, $document]);
        $this->get(route('dispositions.show', $child))->assertOk()->assertSee($url);
        $this->actingAs($this->kasubbag)->get(route('pejabat.reviews.show', $child))->assertOk()->assertSee($url);
        $this->post(route('pejabat.reviews.approve', $child));
        $this->actingAs($this->kabag)->get(route('pejabat.reviews.show', $top))->assertOk()->assertSee($url);
        $this->get($url)->assertOk()->assertDownload('laporan.pdf');
        $this->actingAs($this->userWithRole('pegawai'))->get($url)->assertForbidden();
    }

    public function test_cancelling_updates_descendants_parent_and_letter(): void
    {
        $this->forwardToKabag();
        $top = $this->kabagDisposesTo($this->kasubbag);
        $this->forwardTo($top, $this->kasubbag, $this->pegawai);
        $child = LetterDisposition::where('parent_disposition_id', $top->id)->firstOrFail();

        $this->actingAs($this->kabag)->post(route('pejabat.dispositions.cancel', $child), ['reason' => 'x'])->assertForbidden();
        $this->actingAs($this->kasubbag)->post(route('pejabat.dispositions.cancel', $child), ['reason' => 'Salah orang'])->assertSessionHas('success');
        $this->assertSame(LetterDisposition::STATUS_CANCELLED, $child->fresh()->status);
        $this->assertSame(LetterDisposition::STATUS_IN_PROGRESS, $top->fresh()->status);

        $this->forwardTo($top->fresh(), $this->kasubbag, $this->pegawai);
        $second = LetterDisposition::where('parent_disposition_id', $top->id)->latest('id')->firstOrFail();
        $this->actingAs($this->kabag)->post(route('pejabat.dispositions.cancel', $top), ['reason' => 'Batal'])->assertSessionHas('success');
        $this->assertSame(LetterDisposition::STATUS_CANCELLED, $second->fresh()->status);
        $this->assertSame(IncomingLetter::STATUS_AWAITING_DIRECTION, $this->letter->fresh()->status);
    }

    public function test_dashboards_show_real_disposition_data(): void
    {
        $this->forwardToKabag();
        $this->actingAs($this->kabag)->get('/dashboard')->assertOk()->assertSee('Surat menunggu disposisi')->assertSee('1 menunggu disposisi');

        $this->kabagDisposesTo($this->pegawai);
        $this->actingAs($this->pegawai)->get('/dashboard')->assertOk()->assertSee('Disposisi untuk Anda');
        foreach (['super_admin', 'pengemudi', 'auditor', 'admin_persuratan', 'petugas_arsip'] as $role) {
            $this->actingAs($this->userWithRole($role))->get('/dashboard')->assertOk();
        }
    }

    public function test_sender_can_view_disposition_detail_without_work_forms(): void
    {
        $this->forwardToKabag();
        $top = $this->kabagDisposesTo($this->kasubbag);

        $this->actingAs($this->kabag)->get(route('dispositions.show', $top))->assertOk()
            ->assertSee('Kembali ke Pantau Disposisi')
            ->assertDontSee('Simpan Progres')
            ->assertDontSee('Teruskan Disposisi');

        $this->forwardTo($top, $this->kasubbag, $this->pegawai);
        $child = $top->children()->firstOrFail();
        $this->actingAs($this->kabag)->get(route('dispositions.show', $child))->assertOk()->assertDontSee('Simpan Progres');
        $this->actingAs($this->kabag)
            ->post(route('dispositions.update', $child), ['status' => 'accepted', 'progress_note' => 'x'])
            ->assertForbidden();

        $this->actingAs($this->pegawai)->get(route('dispositions.show', $child))->assertOk()->assertSee('Simpan Progres');
        $this->actingAs($this->pegawai)->get(route('dispositions.show', $top))->assertForbidden();
        $this->actingAs($this->userWithRole('pegawai'))->get(route('dispositions.show', $child))->assertForbidden();
    }

    public function test_pages_render(): void
    {
        $this->forwardToKabag();
        $top = $this->kabagDisposesTo($this->kasubbag);

        $this->actingAs($this->admin)->get(route('admin.persuratan.incoming-letters.show', $this->letter))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.persuratan.incoming-letters.index'))->assertOk()->assertSee('Sedang Ditindaklanjuti');
        $this->actingAs($this->admin)->get(route('disposition-tracking'))->assertOk();
        $this->actingAs($this->kabag)->get(route('pejabat.dispositions.index'))->assertOk();
        $this->actingAs($this->kasubbag)->get(route('dispositions.index'))->assertOk();
        $this->actingAs($this->kasubbag)->get(route('dispositions.show', $top))->assertOk()->assertSee('Teruskan Disposisi');
        $this->actingAs($this->kasubbag)->get(route('pejabat.dispositions.forward.create', $top))->assertOk();
        $this->actingAs($this->pegawai)->get(route('dispositions.history'))->assertOk()->assertSee('Disposisi yang hasilnya sudah Anda kirim');
    }
}
