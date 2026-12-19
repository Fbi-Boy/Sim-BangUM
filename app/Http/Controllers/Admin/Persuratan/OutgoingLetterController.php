<?php

namespace App\Http\Controllers\Admin\Persuratan;

use App\Http\Controllers\Concerns\HandlesPeriodReports;
use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\IncomingLetter;
use App\Models\OutgoingLetter;
use App\Support\ActivityLogger;
use App\Support\RequestDocuments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Alur: draft -> diajukan -> disetujui / dikembalikan Kepala Bagian -> diberi nomor dan dikirim.
 */
class OutgoingLetterController extends Controller
{
    use HandlesPeriodReports;

    public function index(Request $request)
    {
        $query = OutgoingLetter::latest()->latest('id');

        // ?report=1 -> halaman laporan | ?export=xlsx -> spreadsheet, untuk ?period=weekly|monthly|yearly
        // Periode disaring dari tanggal pendaftaran (created_at) karena letter_date boleh kosong.
        if ($out = $this->periodOutput($request, $query, 'created_at', 'Laporan Surat Keluar', [
            'No. Agenda' => fn ($l) => $l->agendaNumber(),
            'No. Surat' => fn ($l) => $l->official_letter_number ?? '-',
            'Perihal' => fn ($l) => $l->subject,
            'Tujuan' => fn ($l) => $l->recipient_name ?? '-',
            'Tgl Surat' => fn ($l) => $l->letter_date?->format('d-m-Y') ?? '-',
            'Status' => fn ($l) => $l->statusLabel(),
            'Dibuat' => fn ($l) => $l->created_at?->format('d-m-Y H:i'),
        ], 'surat-keluar')) {
            return $out;
        }

        $counts = OutgoingLetter::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $letters = $query
            ->search($request->query('q'), ['subject', 'recipient_name', 'official_letter_number'])
            ->when(isset(OutgoingLetter::STATUS_LABELS[$request->query('status')]), fn ($q) => $q->where('status', $request->query('status')))
            ->paginateSimbu();

        return view('admin.persuratan.outgoing-letters.index', compact('letters', 'counts'));
    }

    public function create(Request $request)
    {
        $replyTo = IncomingLetter::find($request->query('reply_to'));

        return $this->form(new OutgoingLetter([
            'incoming_letter_id' => $replyTo?->id,
            'recipient_name' => $replyTo?->sender_name,
            'subject' => $replyTo ? 'Balasan: '.$replyTo->subject : null,
        ]));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $letter = DB::transaction(function () use ($request, $data) {
            $year = now()->year;
            $letter = OutgoingLetter::create($data + [
                'register_year' => $year,
                'agenda_sequence' => (OutgoingLetter::where('register_year', $year)->lockForUpdate()->max('agenda_sequence') ?? 0) + 1,
                'created_by_user_id' => Auth::id(),
                'status' => 'draft',
            ]);
            RequestDocuments::store($letter, $request, 'outgoing-letters');

            return $letter;
        });
        ActivityLogger::log('letter.outgoing.created', $letter, 'Surat keluar: '.$letter->subject);

        return redirect()->route('admin.persuratan.outgoing-letters.show', $letter)
            ->with('success', 'Draft tersimpan. Ajukan ke Kepala Bagian bila isinya sudah benar.');
    }

    public function show(OutgoingLetter $outgoingLetter)
    {
        $outgoingLetter->load(['createdBy', 'reviewedBy', 'incomingLetter', 'documents']);

        return view('admin.persuratan.outgoing-letters.show', ['letter' => $outgoingLetter, 'asApprover' => false]);
    }

    public function edit(OutgoingLetter $outgoingLetter)
    {
        if (! $outgoingLetter->isEditable()) {
            return $this->backToLetter($outgoingLetter, 'error', 'Surat yang sudah diajukan tidak bisa diubah.');
        }

        return $this->form($outgoingLetter);
    }

    public function update(Request $request, OutgoingLetter $outgoingLetter)
    {
        if (! $outgoingLetter->isEditable()) {
            return $this->backToLetter($outgoingLetter, 'error', 'Surat yang sudah diajukan tidak bisa diubah.');
        }
        $data = $this->validated($request);
        DB::transaction(function () use ($request, $outgoingLetter, $data) {
            $outgoingLetter->update($data);
            RequestDocuments::store($outgoingLetter, $request, 'outgoing-letters');
        });
        ActivityLogger::log('letter.outgoing.updated', $outgoingLetter, 'Surat keluar diubah');

        return $this->backToLetter($outgoingLetter, 'success', 'Perubahan tersimpan.');
    }

    public function submit(OutgoingLetter $outgoingLetter)
    {
        if (! $outgoingLetter->isEditable()) {
            return $this->backToLetter($outgoingLetter, 'error', 'Surat ini sudah diajukan.');
        }
        if (blank($outgoingLetter->recipient_name)) {
            return $this->backToLetter($outgoingLetter, 'error', 'Isi tujuan surat dulu sebelum mengajukan.');
        }
        $outgoingLetter->update(['status' => 'submitted', 'submitted_at' => now(), 'reviewed_by_user_id' => null, 'reviewed_at' => null, 'review_note' => null]);
        ActivityLogger::log('letter.outgoing.submitted', $outgoingLetter, 'Diajukan ke Kepala Bagian');

        return $this->backToLetter($outgoingLetter, 'success', 'Surat diajukan ke Kepala Bagian.');
    }

    /** Beri nomor resmi dan catat pengiriman surat yang sudah disetujui. */
    public function send(Request $request, OutgoingLetter $outgoingLetter)
    {
        if ($outgoingLetter->status !== 'approved') {
            return $this->backToLetter($outgoingLetter, 'error', 'Hanya surat yang sudah disetujui yang bisa dikirim.');
        }
        $data = $request->validate([
            'official_letter_number' => ['required', 'string', 'max:120', Rule::unique('outgoing_letters')->ignore($outgoingLetter)],
            'letter_date' => 'required|date|after:1990-01-01|before_or_equal:sent_at',
            'sent_at' => 'required|date|before_or_equal:today',
        ], [
            'official_letter_number.unique' => 'Nomor surat ini sudah dipakai.',
            'letter_date.before_or_equal' => 'Tanggal surat tidak boleh setelah tanggal kirim.',
            'sent_at.before_or_equal' => 'Tanggal kirim tidak boleh di masa depan.',
        ]);
        $outgoingLetter->update($data + ['status' => 'sent']);
        ActivityLogger::log('letter.outgoing.sent', $outgoingLetter, 'Terkirim dengan nomor '.$data['official_letter_number']);

        return $this->backToLetter($outgoingLetter, 'success', 'Surat tercatat sudah dikirim.');
    }

    public function deleteDocument(OutgoingLetter $outgoingLetter, Document $document)
    {
        $document = $outgoingLetter->documents()->findOrFail($document->id);
        if (! $outgoingLetter->isEditable()) {
            return $this->backToLetter($outgoingLetter, 'error', 'Lampiran surat yang sudah diajukan tidak bisa dihapus.');
        }
        $document->delete();
        Storage::disk($document->disk)->delete($document->path);
        ActivityLogger::log('letter.outgoing.document-deleted', $outgoingLetter, 'Lampiran dihapus: '.$document->original_filename);

        return $this->backToLetter($outgoingLetter, 'success', 'Lampiran dihapus.');
    }

    private function form(OutgoingLetter $letter)
    {
        $incomingLetters = IncomingLetter::latest()->latest('id')->take(100)->get();
        if ($letter->incomingLetter && ! $incomingLetters->contains($letter->incomingLetter)) {
            $incomingLetters->push($letter->incomingLetter);
        }

        return view('admin.persuratan.outgoing-letters.form', compact('letter', 'incomingLetters'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'subject' => 'required|string|max:250',
            'recipient_name' => 'required|string|max:180',
            'incoming_letter_id' => 'nullable|integer|exists:incoming_letters,id',
            'body_summary' => 'nullable|string',
            'letter_date' => 'nullable|date|after:1990-01-01',
        ]);
        RequestDocuments::validate($request);

        return $data;
    }

    private function backToLetter(OutgoingLetter $letter, string $type, string $message)
    {
        return redirect()->route('admin.persuratan.outgoing-letters.show', $letter)->with($type, $message);
    }
}
