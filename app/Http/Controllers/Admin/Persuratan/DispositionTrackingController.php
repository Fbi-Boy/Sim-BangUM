<?php

namespace App\Http\Controllers\Admin\Persuratan;

use App\Http\Controllers\Controller;
use App\Models\LetterDisposition;
use Illuminate\Http\Request;

/** Pantau semua disposisi yang belum selesai: siapa mengerjakan apa, dan mana yang terlambat. */
class DispositionTrackingController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('filter', 'open');   // open | overdue | submitted | all

        $dispositions = LetterDisposition::with(['incomingLetter', 'fromUser', 'toUser', 'parent.toUser'])
            ->when($filter === 'open', fn ($q) => $q->notClosed())
            ->when($filter === 'overdue', fn ($q) => $q->overdue())
            ->when($filter === 'submitted', fn ($q) => $q->submitted())
            ->when($request->filled('q'), fn ($q) => $q->whereHas('incomingLetter', fn ($l) => $l
                ->where('subject', 'like', '%'.$request->query('q').'%')
                ->orWhere('sender_name', 'like', '%'.$request->query('q').'%')))
            ->latest()->latest('id')
            ->paginateSimbu();

        $counts = [
            'open' => LetterDisposition::notClosed()->count(),
            'overdue' => LetterDisposition::overdue()->count(),
            'submitted' => LetterDisposition::submitted()->count(),
            'all' => LetterDisposition::count(),
        ];

        return view('admin.persuratan.dispositions.tracking', compact('dispositions', 'counts', 'filter'));
    }
}
