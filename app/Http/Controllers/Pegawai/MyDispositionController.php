<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\LetterDisposition;
use App\Models\LetterDispositionUpdate;
use App\Support\DispositionHierarchy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MyDispositionController extends Controller
{
    public function index(Request $request): View
    {
        return $this->list($request, LetterDisposition::ACTIVE_STATUSES, false);
    }

    public function history(Request $request): View
    {
        return $this->list($request, array_merge(LetterDisposition::SUBMITTED_STATUSES, LetterDisposition::CLOSED_STATUSES), true);
    }

    /** @param  list<string>  $statuses */
    private function list(Request $request, array $statuses, bool $isHistory): View
    {
        $mine = fn () => LetterDisposition::forUser(Auth::id())->whereIn('status', $statuses);
        $status = $request->query('status');

        return view('pegawai.my-dispositions.index', [
            'dispositions' => $mine()->with(['incomingLetter', 'fromUser'])
                ->when(in_array($status, $statuses, true), fn ($q) => $q->where('status', $status))
                ->searchSimbu(['instruction', 'incomingLetter.subject', 'fromUser.name'])
                ->latest()->latest('id')->paginateSimbu(),
            'counts' => $mine()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'labels' => array_intersect_key(LetterDisposition::STATUS_LABELS, array_flip($statuses)),
            'urgentCount' => $mine()->whereIn('priority', ['urgent', 'immediate'])->count(),
            'overdueCount' => $mine()->overdue()->count(),
            'isHistory' => $isHistory,
        ]);
    }

    /** Penerima bisa mengerjakan. Pengirim dan atasannya hanya melihat, misalnya dari Pantau Disposisi. */
    public function show(LetterDisposition $disposition): View
    {
        $user = Auth::user();
        abort_unless($disposition->isVisibleTo($user), 403, 'Anda tidak terlibat dalam disposisi ini.');

        $isRecipient = (int) $disposition->to_user_id === (int) $user->id;
        $disposition->load(['incomingLetter.documents', 'fromUser', 'toUser', 'children.toUser', 'updates' => fn ($q) => $q->with('documents')->latest()]);

        return view('pegawai.my-dispositions.show', [
            'disposition' => $disposition,
            'isRecipient' => $isRecipient,
            'canTrack' => $user->hasAnyRole(['super_admin', 'admin_persuratan', 'kepala_bagian']),
            'canForward' => $isRecipient && $disposition->isForwardable() && DispositionHierarchy::canDispose($user),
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
