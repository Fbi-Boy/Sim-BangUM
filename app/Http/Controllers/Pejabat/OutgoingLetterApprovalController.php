<?php

namespace App\Http\Controllers\Pejabat;

use App\Http\Controllers\Controller;
use App\Models\OutgoingLetter;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Kepala Bagian menyetujui atau mengembalikan surat keluar. */
class OutgoingLetterApprovalController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('filter') === 'all' ? 'all' : 'submitted';
        $letters = OutgoingLetter::with(['createdBy', 'reviewedBy'])
            ->when($filter === 'submitted', fn ($q) => $q->where('status', 'submitted'), fn ($q) => $q->where('status', '!=', 'draft'))
            ->searchSimbu(['subject', 'recipient_name', 'official_letter_number'])
            ->latest('submitted_at')->latest('id')
            ->paginateSimbu();
        $counts = OutgoingLetter::where('status', '!=', 'draft')->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('pejabat.outgoing-letters.index', compact('letters', 'counts'));
    }

    public function show(OutgoingLetter $outgoingLetter)
    {
        abort_if($outgoingLetter->status === 'draft', 404);
        $outgoingLetter->load(['createdBy', 'reviewedBy', 'incomingLetter', 'documents']);

        return view('admin.persuratan.outgoing-letters.show', ['letter' => $outgoingLetter, 'asApprover' => true]);
    }

    public function decide(Request $request, OutgoingLetter $outgoingLetter)
    {
        $data = $request->validate([
            'decision' => 'required|in:approve,return',
            'note' => 'required_if:decision,return|nullable|string|max:1000',
        ], ['note.required_if' => 'Catatan perbaikan wajib diisi.']);

        $approve = $data['decision'] === 'approve';
        $error = DB::transaction(function () use ($request, $outgoingLetter, $approve, $data) {
            $letter = OutgoingLetter::lockForUpdate()->findOrFail($outgoingLetter->id);
            if ($letter->status !== 'submitted') {
                return 'Surat ini sudah diproses.';
            }
            if ((int) $letter->created_by_user_id === (int) $request->user()->id) {
                return 'Anda tidak bisa menyetujui surat yang Anda buat sendiri.';
            }
            $letter->update([
                'status' => $approve ? 'approved' : 'returned',
                'reviewed_by_user_id' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => $data['note'] ?? null,
            ]);
            ActivityLogger::log('letter.outgoing.'.($approve ? 'approved' : 'returned'), $letter, 'Catatan: '.($data['note'] ?? '-'));

            return null;
        });

        return $error
            ? back()->with('error', $error)
            : redirect()->route('pejabat.outgoing-letters.index')->with('success', $approve ? 'Surat keluar disetujui.' : 'Surat dikembalikan untuk diperbaiki.');
    }
}
