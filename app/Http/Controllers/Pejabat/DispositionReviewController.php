<?php

namespace App\Http\Controllers\Pejabat;

use App\Http\Controllers\Controller;
use App\Models\LetterDisposition;
use App\Models\LetterDispositionUpdate;
use App\Support\DispositionProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DispositionReviewController extends Controller
{
    public function index(Request $request)
    {
        $waiting = fn () => LetterDisposition::submitted()->where('from_user_id', Auth::id());

        return view('pejabat.reviews.index', [
            'dispositions' => $waiting()->with(['incomingLetter', 'toUser', 'fromUser'])
                ->when($request->query('status') === 'today', fn ($q) => $q->where('submitted_at', '>=', today()))
                ->when($request->query('status') === 'late', fn ($q) => $q->where('submitted_at', '<', now()->subDays(3)))
                ->searchSimbu(['instruction', 'incomingLetter.subject', 'toUser.name'])
                ->latest('submitted_at')->latest('id')->paginateSimbu(),
            'counts' => collect([
                'today' => $waiting()->where('submitted_at', '>=', today())->count(),
                'late' => $waiting()->where('submitted_at', '<', now()->subDays(3))->count(),
            ]),
            'total' => $waiting()->count(),
        ]);
    }

    public function show(LetterDisposition $disposition)
    {
        if ((int) $disposition->from_user_id !== (int) Auth::id()) {
            abort(403);
        }
        $disposition->load(['incomingLetter.documents', 'toUser', 'parent', 'children.toUser', 'children.updates.documents', 'updates' => fn ($q) => $q->with('documents')->latest()]);

        return view('pejabat.reviews.show', compact('disposition'));
    }

    public function approve(LetterDisposition $disposition)
    {
        if ((int) $disposition->from_user_id !== (int) Auth::id()) {
            abort(403);
        }
        if ($disposition->status !== LetterDisposition::STATUS_SUBMITTED) {
            return back()->with('error', 'Status tidak valid.');
        }

        $message = 'Hasil disetujui.';

        DB::transaction(function () use ($disposition, &$message) {
            $disposition->update([
                'status' => LetterDisposition::STATUS_APPROVED,
                'reviewed_at' => now(),
                'reviewed_by' => Auth::id(),
            ]);
            DispositionProgress::log($disposition, (int) Auth::id(), LetterDisposition::STATUS_APPROVED, 'Hasil disetujui oleh '.Auth::user()->name.'.');

            $message = trim($message.' '.DispositionProgress::afterClosed($disposition, (int) Auth::id()));
        });

        return redirect()->route('pejabat.reviews.index')->with('success', $message);
    }

    public function reject(Request $request, LetterDisposition $disposition)
    {
        if ((int) $disposition->from_user_id !== (int) Auth::id()) {
            abort(403);
        }
        if ($disposition->status !== 'submitted') {
            return back()->with('error', 'Status tidak valid.');
        }

        $data = $request->validate(['reason' => 'required|string|max:1000']);

        DB::transaction(function () use ($disposition, $data) {
            $disposition->update(['status' => 'returned']);
            LetterDispositionUpdate::create([
                'letter_disposition_id' => $disposition->id,
                'updated_by_user_id' => Auth::id(),
                'status' => 'returned',
                'progress_note' => 'Ditolak: '.$data['reason'],
            ]);
        });

        return redirect()->route('pejabat.reviews.index')->with('success', 'Hasil dikembalikan ke penerima disposisi.');
    }
}
