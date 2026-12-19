<?php

namespace App\Http\Controllers\Admin\Arsip;

use App\Http\Controllers\Controller;
use App\Models\ArchiveClassification;
use App\Models\ArchiveRecord;
use App\Models\Document;
use App\Models\IncomingLetter;
use App\Models\OutgoingLetter;
use App\Support\ActivityLogger;
use App\Support\RequestDocuments;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArchiveRecordController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q'));
        $records = ArchiveRecord::with(['classification', 'source'])
            ->withStatus($request->query('status'))
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('archive_code', 'like', "%{$term}%")
                ->orWhere('title', 'like', "%{$term}%")
                ->orWhere('physical_location', 'like', "%{$term}%")
                ->orWhereHas('classification', fn ($q) => $q->where('code', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%"))))
            ->latest()->latest('id')->paginateSimbu();

        return view('admin.arsip.records.index', [
            'records' => $records,
            'counts' => collect(ArchiveRecord::STATUS_LABELS)->map(fn ($label, $status) => ArchiveRecord::withStatus($status)->count()),
            'readyCount' => IncomingLetter::readyForArchive()->count() + OutgoingLetter::readyForArchive()->count(),
        ]);
    }

    /** Surat yang sudah tuntas di Persuratan dan menunggu didaftarkan. */
    public function ready(Request $request): View
    {
        $counts = collect(['incoming' => IncomingLetter::readyForArchive()->count(), 'outgoing' => OutgoingLetter::readyForArchive()->count()]);
        $incoming = IncomingLetter::readyForArchive()
            ->search($request->query('q'), ['subject', 'sender_name', 'external_letter_number'])
            ->selectRaw("id, 'incoming' as kind, register_year, agenda_sequence, subject, sender_name as party, confidentiality, updated_at as ready_at");
        $outgoing = OutgoingLetter::readyForArchive()
            ->search($request->query('q'), ['subject', 'recipient_name', 'official_letter_number'])
            ->selectRaw("id, 'outgoing' as kind, register_year, agenda_sequence, subject, recipient_name as party, null as confidentiality, sent_at as ready_at");

        $letters = IncomingLetter::query()
            ->fromSub($incoming->toBase()->unionAll($outgoing->toBase()), 'letters')
            ->when($counts->has($request->query('status')), fn ($q) => $q->where('kind', $request->query('status')))
            ->withCasts(['ready_at' => 'datetime'])
            ->orderByDesc('ready_at')->orderByDesc('id')->paginateSimbu();

        return view('admin.arsip.records.ready', compact('letters', 'counts'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        $record = new ArchiveRecord;
        $source = null;
        if ($request->filled('source')) {
            $source = $this->findSource($request->query('source'));
            if (! $source) {
                return $this->sourceUnavailable();
            }
            $record->fill($this->prefill($source));
        }

        return $this->form($record, $source);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $source = $request->filled('source') ? $this->findSource($request->input('source')) : null;
        if ($request->filled('source') && ! $source) {
            return $this->sourceUnavailable();
        }

        $record = new ArchiveRecord($data + [
            'archive_code' => ArchiveRecord::nextCode(),
            'registered_by_user_id' => $request->user()->id,
            'archive_status' => 'active',
            'source_type' => $source ? $source::class : null,
            'source_id' => $source?->id,
        ]);
        $record->refreshRetention();
        $record->save();
        RequestDocuments::store($record, $request, 'archives');
        ActivityLogger::log('archive.record.created', $record, 'Arsip: '.$record->title);

        return $this->backToRecord($record, 'success', 'Arsip terdaftar dengan kode '.$record->archive_code.'.');
    }

    public function show(ArchiveRecord $record): View
    {
        $record->load(['classification', 'registeredBy', 'disposedBy', 'documents', 'source.documents']);

        return view('admin.arsip.records.show', compact('record'));
    }

    public function edit(ArchiveRecord $record): View|RedirectResponse
    {
        return $record->isEditable() ? $this->form($record, $record->source) : $this->locked($record);
    }

    public function update(Request $request, ArchiveRecord $record): RedirectResponse
    {
        if (! $record->isEditable()) {
            return $this->locked($record);
        }
        $record->fill($this->validated($request, $record));
        $record->refreshRetention();
        $changed = array_keys($record->getDirty());
        $old = array_intersect_key($record->getOriginal(), array_flip($changed));
        $record->save();
        RequestDocuments::store($record, $request, 'archives');
        ActivityLogger::log('archive.record.updated', $record, 'Arsip diubah: '.$record->archive_code, $old, $record->only($changed));

        return $this->backToRecord($record, 'success', 'Perubahan tersimpan.');
    }

    /** Penetapan akhir setelah masa aktif habis. Data arsip tetap disimpan sebagai bukti. */
    public function dispose(Request $request, ArchiveRecord $record): RedirectResponse
    {
        if (! $record->isDue()) {
            return $this->backToRecord($record, 'error', 'Nasib akhir hanya bisa ditetapkan setelah masa aktif habis.');
        }
        $planned = $record->classification->final_disposition;
        $data = $request->validate([
            'decision' => ['required', Rule::in($planned ? [$planned] : array_keys(ArchiveClassification::FINAL_LABELS))],
            'disposal_reference' => 'required_if:decision,destroyed|nullable|string|max:120',
        ], [
            'decision.in' => 'Keputusan tidak sesuai dengan ketentuan klasifikasi.',
            'disposal_reference.required_if' => 'Nomor berita acara wajib diisi untuk pemusnahan.',
        ]);

        $record->update([
            'archive_status' => $data['decision'],
            'disposal_reference' => $data['disposal_reference'] ?? null,
            'disposed_at' => now(),
            'disposed_by_user_id' => $request->user()->id,
        ]);
        ActivityLogger::log('archive.record.disposed', $record, $record->archive_code.': '.$record->statusLabel());

        return $this->backToRecord($record, 'success', 'Nasib akhir arsip ditetapkan: '.$record->statusLabel().'.');
    }

    public function download(ArchiveRecord $record, Document $document): StreamedResponse
    {
        $isOwn = $document->documentable_type === ArchiveRecord::class && (int) $document->documentable_id === (int) $record->id;
        $isFromSource = $record->source_id && $document->documentable_type === $record->source_type
            && (int) $document->documentable_id === (int) $record->source_id;
        abort_unless($isOwn || $isFromSource, 404);

        return Storage::disk($document->disk)->download($document->path, $document->original_filename);
    }

    public function deleteDocument(ArchiveRecord $record, Document $document): RedirectResponse
    {
        $document = $record->documents()->findOrFail($document->id);
        if (! $record->isEditable()) {
            return $this->locked($record);
        }
        $document->delete();
        Storage::disk($document->disk)->delete($document->path);
        ActivityLogger::log('archive.document.deleted', $record, 'Lampiran dihapus: '.$document->original_filename);

        return $this->backToRecord($record, 'success', 'Lampiran dihapus.');
    }

    private function form(ArchiveRecord $record, ?Model $source): View
    {
        return view('admin.arsip.records.form', [
            'record' => $record,
            'source' => $source,
            'sourceKey' => $source ? array_search($source::class, ArchiveRecord::SOURCES, true).'-'.$source->id : null,
            'classifications' => ArchiveClassification::where('is_active', true)
                ->orWhere('id', $record->archive_classification_id)->orderBy('code')->get(),
        ]);
    }

    /** Kunci sumber berbentuk "incoming-12" atau "outgoing-7". */
    private function findSource(mixed $key): ?Model
    {
        if (! is_string($key) || ! preg_match('/^(incoming|outgoing)-(\d+)$/', $key, $match)) {
            return null;
        }

        return ArchiveRecord::SOURCES[$match[1]]::readyForArchive()->with('documents')->find((int) $match[2]);
    }

    /** @return array<string, mixed> */
    private function prefill(IncomingLetter|OutgoingLetter $letter): array
    {
        $isIncoming = $letter instanceof IncomingLetter;
        $number = $isIncoming ? $letter->external_letter_number : $letter->official_letter_number;

        return [
            'title' => mb_substr($letter->subject, 0, 200),
            'record_date' => $letter->letter_date ?? ($isIncoming ? $letter->received_at : $letter->sent_at),
            'description' => collect([
                $isIncoming ? 'Surat masuk dari '.$letter->sender_name : 'Surat keluar kepada '.($letter->recipient_name ?? '-'),
                $number ? 'Nomor surat '.$number : null,
                $isIncoming ? $letter->summary : $letter->body_summary,
            ])->filter()->implode("\n"),
        ];
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?ArchiveRecord $record = null): array
    {
        $data = $request->validate([
            'archive_classification_id' => ['required', Rule::exists('archive_classifications', 'id')
                ->where(fn ($q) => $q->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $record?->archive_classification_id)))],
            'title' => 'required|string|max:200',
            'description' => 'nullable|string',
            'record_date' => 'nullable|date|after:1900-01-01|before_or_equal:today',
            'physical_location' => 'nullable|string|max:180',
        ], [
            'archive_classification_id.exists' => 'Klasifikasi tidak tersedia atau sudah dinonaktifkan.',
            'record_date.after' => 'Tahun pada tanggal dokumen tidak wajar.',
            'record_date.before_or_equal' => 'Tanggal dokumen tidak boleh di masa depan.',
        ]);
        RequestDocuments::validate($request);

        return $data;
    }

    private function sourceUnavailable(): RedirectResponse
    {
        return redirect()->route('admin.arsip.ready-letters.index')->with('error', 'Surat tidak tersedia atau sudah didaftarkan.');
    }

    private function locked(ArchiveRecord $record): RedirectResponse
    {
        return $this->backToRecord($record, 'error', 'Arsip yang nasib akhirnya sudah ditetapkan tidak bisa diubah.');
    }

    private function backToRecord(ArchiveRecord $record, string $type, string $message): RedirectResponse
    {
        return redirect()->route('admin.arsip.records.show', $record)->with($type, $message);
    }
}
