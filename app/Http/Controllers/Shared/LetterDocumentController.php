<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\LetterDispositionUpdate;
use App\Models\OutgoingLetter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Unduh lampiran surat masuk untuk semua yang terlibat:
 * admin persuratan, Kabag tujuan, dan pengirim/penerima disposisi surat itu.
 */
class LetterDocumentController extends Controller
{
    public function download(IncomingLetter $incomingLetter, Document $document)
    {
        if ($document->documentable_type !== IncomingLetter::class || (int) $document->documentable_id !== $incomingLetter->id) {
            abort(404);
        }

        $user = Auth::user();
        $allowed = $user->hasAnyRole(['super_admin', 'admin_persuratan', 'auditor'])
            || (int) $incomingLetter->directed_to_user_id === (int) $user->id
            || $incomingLetter->dispositions()
                ->where(fn ($q) => $q->where('to_user_id', $user->id)->orWhere('from_user_id', $user->id))
                ->exists();

        abort_unless($allowed, 403, 'Anda tidak terlibat dalam surat ini.');

        return Storage::disk($document->disk)->download($document->path, $document->original_filename);
    }

    /** Unduh lampiran hasil pekerjaan sebuah disposisi. */
    public function downloadResult(LetterDisposition $disposition, Document $document)
    {
        abort_unless($document->documentable_type === LetterDispositionUpdate::class
            && $disposition->updates()->whereKey($document->documentable_id)->exists(), 404);
        abort_unless($disposition->isVisibleTo(Auth::user()), 403, 'Anda tidak terlibat dalam disposisi ini.');

        return Storage::disk($document->disk)->download($document->path, $document->original_filename);
    }

    /** Unduh lampiran surat keluar. Role dibatasi di rute. */
    public function downloadOutgoing(OutgoingLetter $outgoingLetter, Document $document)
    {
        $document = $outgoingLetter->documents()->findOrFail($document->id);

        return Storage::disk($document->disk)->download($document->path, $document->original_filename);
    }
}
