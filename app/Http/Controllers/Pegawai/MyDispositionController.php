<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\LetterDisposition;
use App\Models\LetterDispositionUpdate;
use App\Support\DispositionHierarchy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MyDispositionController extends Controller
{
    public function index()
    {
        $dispositions = LetterDisposition::with(['incomingLetter', 'fromUser'])
            ->forUser(Auth::id())
            ->active() // termasuk delegated; exclude submitted, approved
            ->latest()->latest('id')
            ->paginateSimbu();

        return view('pegawai.my-dispositions.index', compact('dispositions'));
    }

    public function history()
    {
        $dispositions = LetterDisposition::with(['incomingLetter', 'fromUser'])
            ->forUser(Auth::id())
            ->whereIn('status', array_merge(LetterDisposition::SUBMITTED_STATUSES, LetterDisposition::CLOSED_STATUSES))
            ->latest()->latest('id')
            ->paginateSimbu();

        return view('pegawai.my-dispositions.index', [
            'dispositions' => $dispositions,
            'isHistory' => true,
        ]);
    }

    public function show(LetterDisposition $disposition)
    {
        if ((int) $disposition->to_user_id !== (int) Auth::id()) {
            abort(403, 'Bukan disposisi Anda.');
        }
        $disposition->load(['incomingLetter.documents', 'fromUser', 'children.toUser', 'updates' => fn ($q) => $q->with('documents')->latest()]);

        return view('pegawai.my-dispositions.show', [
            'disposition' => $disposition,
            'canForward' => $disposition->isForwardable() && DispositionHierarchy::canDispose(Auth::user()),
            'hasOpenChildren' => $disposition->hasOpenChildren(),
        ]);
    }

    public function updateStatus(Request $request, LetterDisposition $disposition)
    {
        if ((int) $disposition->to_user_id !== (int) Auth::id()) {
            abort(403);
        }
        if (! $disposition->isWorkable()) {
            return back()->with('error', 'Disposisi ini sedang diteruskan ke bawahan atau sudah dikirim, tidak bisa diubah.');
        }

        $data = $request->validate([
            'status' => 'required|in:accepted,in_progress',
            'progress_note' => 'required|string',
        ]);

        DB::transaction(function () use ($disposition, $data) {
            $disposition->update(['status' => $data['status']]);
            LetterDispositionUpdate::create([
                'letter_disposition_id' => $disposition->id,
                'updated_by_user_id' => Auth::id(),
                'status' => $data['status'],
                'progress_note' => $data['progress_note'],
            ]);
        });

        return back()->with('success', 'Progres diperbarui.');
    }

    /** Kirim hasil ke atasan untuk direview */
    public function submitResult(Request $request, LetterDisposition $disposition)
    {
        if ((int) $disposition->to_user_id !== (int) Auth::id()) {
            abort(403);
        }
        if (! in_array($disposition->status, ['in_progress', 'accepted', 'returned'])) {
            return back()->with('error', 'Terima atau kerjakan disposisi dulu sebelum mengirim hasil.');
        }
        if ($disposition->hasOpenChildren()) {
            return back()->with('error', 'Masih ada disposisi bawahan yang belum selesai.');
        }

        $data = $request->validate([
            'progress_note' => 'required|string|max:2000',
            'documents' => 'nullable|array|max:5',
            'documents.*' => 'file|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,ppt,pptx|max:10240',
        ], [
            'documents.max' => 'Maksimal 5 lampiran.',
            'documents.*.mimes' => 'Lampiran harus PDF, gambar, Word, Excel, atau PowerPoint.',
            'documents.*.max' => 'Ukuran tiap lampiran maksimal 10 MB.',
        ]);

        DB::transaction(function () use ($request, $disposition, $data) {
            $disposition->update(['status' => 'submitted', 'submitted_at' => now()]);
            $update = LetterDispositionUpdate::create([
                'letter_disposition_id' => $disposition->id,
                'updated_by_user_id' => Auth::id(),
                'status' => 'submitted',
                'progress_note' => $data['progress_note'],
            ]);

            foreach ($request->file('documents', []) as $file) {
                $update->documents()->create([
                    'title' => $file->getClientOriginalName(),
                    'disk' => 'local',
                    'path' => $file->store('dispositions/'.$disposition->id, 'local'),
                    'original_filename' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'file_size_bytes' => $file->getSize(),
                    'uploaded_by_user_id' => Auth::id(),
                ]);
            }
        });

        return redirect()->route('dispositions.index')
            ->with('success', 'Hasil dikirim ke atasan untuk direview.');
    }
}
