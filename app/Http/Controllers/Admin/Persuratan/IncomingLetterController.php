<?php

namespace App\Http\Controllers\Admin\Persuratan;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\IncomingLetter;
use App\Support\ActivityLogger;
use App\Support\DispositionHierarchy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class IncomingLetterController extends Controller
{
    public function index()
    {
        $letters = IncomingLetter::latest()->latest('id')->paginateSimbu();

        return view('admin.persuratan.incoming-letters.index', compact('letters'));
    }

    public function create()
    {
        return view('admin.persuratan.incoming-letters.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'sender_name' => 'required|string|max:180',
            'subject' => 'required|string|max:250',
            'letter_date' => 'nullable|date',
            'external_letter_number' => 'nullable|string|max:120',
            'summary' => 'nullable|string',
            'document' => 'nullable|array',
            'document.*' => 'file|mimes:pdf,jpg,jpeg,png,doc,docx|max:10240',
        ]);

        unset($data['document']);

        $year = now()->year;
        $seq = (IncomingLetter::where('register_year', $year)->max('agenda_sequence') ?? 0) + 1;
        $data['register_year'] = $year;
        $data['agenda_sequence'] = $seq;
        $data['received_at'] = now();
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
            'recipientUnit', 'registeredBy', 'documents', 'directedTo',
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
}
