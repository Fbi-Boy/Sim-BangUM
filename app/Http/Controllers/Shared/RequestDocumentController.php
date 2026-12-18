<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Support\RequestApproval;
use App\Support\RequestDocuments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RequestDocumentController extends Controller
{
    /** Unduh lampiran pengajuan pegawai. */
    public function download(Request $request, Document $document): StreamedResponse
    {
        abort_unless(in_array($document->documentable_type, RequestApproval::TYPES, true) && $document->documentable, 404);
        abort_unless(RequestDocuments::isVisibleTo($document->documentable, $request->user()), 403, 'Anda tidak terlibat dalam pengajuan ini.');

        return Storage::disk($document->disk)->download($document->path, $document->original_filename);
    }
}
