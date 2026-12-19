<?php

namespace App\Http\Controllers\Admin\Persuratan;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Support\ActivityLogger;
use App\Support\DispositionHierarchy;
use App\Support\RequestDocuments;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class IncomingLetterController extends Controller
{
    private const LETTER_MESSAGES = [
        'received_at.before_or_equal' => 'Tanggal diterima tidak boleh di masa depan.',
        'letter_date.before_or_equal' => 'Tanggal surat tidak boleh di masa depan.',
        'letter_date.after' => 'Tahun pada tanggal surat tidak wajar.',
        'received_at.after' => 'Tahun pada tanggal diterima tidak wajar.',
    ];

    public function index(Request $request)
    {
        $counts = IncomingLetter::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $letters = IncomingLetter::latest()->latest('id')
            ->search($request->query('q'), ['subject', 'sender_name', 'external_letter_number'])
            ->when(isset(IncomingLetter::STATUS_LABELS[$request->query('status')]), fn ($q) => $q->where('status', $request->query('status')))
            ->paginateSimbu();

        return view('admin.persuratan.incoming-letters.index', compact('letters', 'counts'));
    }

    public function create()
    {
        return view('admin.persuratan.incoming-letters.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            ...$this->letterRules(),
            'document' => 'nullable|array',
            'document.*' => 'file|mimes:pdf,jpg,jpeg,png,doc,docx|max:10240',
        ], self::LETTER_MESSAGES);

        unset($data['document']);

        $year = now()->year;
        $seq = (IncomingLetter::where('register_year', $year)->max('agenda_sequence') ?? 0) + 1;
        $data['register_year'] = $year;
        $data['agenda_sequence'] = $seq;
        $data['received_at'] = $this->receivedAt($data['received_at'] ?? null);
        $data['registered_by_user_id'] = Auth::id();
        $data['status'] = 'registered';

        $letter = IncomingLetter::create($data);

        $uploadedCount = 0;
        if ($request->hasFile('document')) {
            foreach ($request->file('document') as $file) {
                if (! $file->isValid()) {
                    continue;
                }
                $path = $file->store('letters/'.$letter->id, 'local');
                Document::create([
                    'title' => $file->getClientOriginalName(),
                    'documentable_type' => IncomingLetter::class,
                    'documentable_id' => $letter->id,
                    'disk' => 'local',
                    'path' => $path,
                    'original_filename' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'file_size_bytes' => $file->getSize(),
                    'uploaded_by_user_id' => Auth::id(),
                ]);
                $uploadedCount++;
            }
        }

        ActivityLogger::log('letter.incoming.created', $letter, 'Surat masuk: '.$letter->subject.' · '.$uploadedCount.' lampiran');

        return redirect()->route('admin.persuratan.incoming-letters.show', $letter)
            ->with('success', 'Surat terdaftar dengan '.$uploadedCount.' lampiran.');
    }

    public function show(IncomingLetter $incomingLetter)
    {
        $incomingLetter->load([
            'recipientUnit', 'registeredBy', 'documents', 'directedTo', 'replies',
            'dispositions' => fn ($q) => $q->with(['fromUser', 'toUser'])->oldest(),
        ]);

        return view('admin.persuratan.incoming-letters.show', [
            'incomingLetter' => $incomingLetter,
            'dispositions' => $incomingLetter->dispositions,
            'heads' => DispositionHierarchy::heads(),
        ]);
    }

    /**
     * Admin persuratan tidak menunjuk pelaksana. Surat hanya diteruskan ke
     * Kepala Bagian, yang kemudian memberi disposisi.
     */
    public function forwardToHead(Request $request, IncomingLetter $incomingLetter)
    {
        if (! in_array($incomingLetter->status, [IncomingLetter::STATUS_REGISTERED, IncomingLetter::STATUS_AWAITING_DIRECTION])) {
            return back()->with('error', 'Surat sudah didisposisikan, tidak bisa diteruskan ulang.');
        }
        if ($incomingLetter->topDispositions()->where('status', '!=', LetterDisposition::STATUS_CANCELLED)->exists()) {
            return back()->with('error', 'Surat sudah didisposisikan, tidak bisa diteruskan ulang.');
        }

        $data = $request->validate([
            'directed_to_user_id' => ['required', 'integer', Rule::in(DispositionHierarchy::heads()->pluck('id'))],
        ], [
            'directed_to_user_id.in' => 'Penerima harus Kepala Bagian.',
        ]);

        $incomingLetter->update([
            'directed_to_user_id' => $data['directed_to_user_id'],
            'forwarded_at' => now(),
            'status' => IncomingLetter::STATUS_AWAITING_DIRECTION,
        ]);

        ActivityLogger::log('letter.incoming.forwarded', $incomingLetter, 'Diteruskan ke Kepala Bagian user #'.$data['directed_to_user_id']);

        return redirect()->route('admin.persuratan.incoming-letters.show', $incomingLetter)
            ->with('success', 'Surat diteruskan ke Kepala Bagian.');
    }

    public function downloadDocument(IncomingLetter $incomingLetter, Document $document)
    {
        if ($document->documentable_type !== IncomingLetter::class || $document->documentable_id !== $incomingLetter->id) {
            abort(404);
        }

        return Storage::disk($document->disk)->download($document->path, $document->original_filename);
    }

    public function edit(IncomingLetter $incomingLetter)
    {
        if (! $incomingLetter->isEditable()) {
            return $this->backToLetter($incomingLetter, 'error', 'Surat yang sudah selesai tidak bisa diubah.');
        }

        return view('admin.persuratan.incoming-letters.edit', ['letter' => $incomingLetter]);
    }

    public function update(Request $request, IncomingLetter $incomingLetter)
    {
        if (! $incomingLetter->isEditable()) {
            return $this->backToLetter($incomingLetter, 'error', 'Surat yang sudah selesai tidak bisa diubah.');
        }
        $data = $request->validate($this->letterRules(), self::LETTER_MESSAGES);
        RequestDocuments::validate($request);
        $data['received_at'] = $this->receivedAt($data['received_at'] ?? null, $incomingLetter->received_at);

        $incomingLetter->fill($data);
        $changed = array_keys($incomingLetter->getDirty());
        $old = array_intersect_key($incomingLetter->getOriginal(), array_flip($changed));
        $incomingLetter->save();
        RequestDocuments::store($incomingLetter, $request, 'letters');
        ActivityLogger::log('letter.incoming.updated', $incomingLetter, 'Surat masuk diubah · '.count($request->file('documents', [])).' lampiran baru', $old, $incomingLetter->only($changed));

        return $this->backToLetter($incomingLetter, 'success', 'Perubahan tersimpan.');
    }

    /** Lampiran hanya bisa dihapus sebelum surat diteruskan, supaya yang dibaca Kabag tidak berubah diam-diam. */
    public function deleteDocument(IncomingLetter $incomingLetter, Document $document)
    {
        $document = $incomingLetter->documents()->findOrFail($document->id);
        if ($incomingLetter->status !== IncomingLetter::STATUS_REGISTERED) {
            return $this->backToLetter($incomingLetter, 'error', 'Lampiran surat yang sudah diteruskan tidak bisa dihapus.');
        }
        $document->delete();
        Storage::disk($document->disk)->delete($document->path);
        ActivityLogger::log('letter.incoming.document-deleted', $incomingLetter, 'Lampiran dihapus: '.$document->original_filename);

        return $this->backToLetter($incomingLetter, 'success', 'Lampiran dihapus.');
    }

    public function archive(IncomingLetter $incomingLetter)
    {
        if ($incomingLetter->status !== IncomingLetter::STATUS_COMPLETED) {
            return $this->backToLetter($incomingLetter, 'error', 'Hanya surat yang sudah selesai yang bisa diserahkan ke arsip.');
        }
        $incomingLetter->update(['status' => IncomingLetter::STATUS_ARCHIVED]);
        ActivityLogger::log('letter.incoming.archived', $incomingLetter, 'Surat masuk diserahkan ke petugas arsip');

        return $this->backToLetter($incomingLetter, 'success', 'Surat diserahkan ke petugas arsip.');
    }

    private function letterRules(): array
    {
        return [
            'sender_name' => 'required|string|max:180',
            'subject' => 'required|string|max:250',
            'letter_date' => 'nullable|date|after:1990-01-01|before_or_equal:today',
            'received_at' => 'nullable|date|after:1990-01-01|before_or_equal:today',
            'external_letter_number' => 'nullable|string|max:120',
            'confidentiality' => ['sometimes', Rule::in(array_keys(IncomingLetter::CONFIDENTIALITY_LABELS))],
            'urgency' => ['sometimes', Rule::in(array_keys(IncomingLetter::URGENCY_LABELS))],
            'summary' => 'nullable|string',
        ];
    }

    /** Form hanya mengisi tanggal. Jamnya dipertahankan bila tanggalnya tidak berubah. */
    private function receivedAt(?string $date, ?Carbon $current = null): Carbon
    {
        $current ??= now();

        return $date === null || Carbon::parse($date)->isSameDay($current) ? $current : Carbon::parse($date)->startOfDay();
    }

    private function backToLetter(IncomingLetter $letter, string $type, string $message)
    {
        return redirect()->route('admin.persuratan.incoming-letters.show', $letter)->with($type, $message);
    }
}
