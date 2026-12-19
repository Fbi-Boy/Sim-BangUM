<?php

namespace App\Http\Controllers\Admin\Inventaris;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetLoan;
use App\Support\ActivityLogger;
use App\Support\RequestApproval;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssetLoanController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q'));
        $loans = AssetLoan::with(['asset', 'requester', 'documents'])
            ->withStatus($request->query('status'))
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('loan_number', 'like', "%{$term}%")
                ->orWhereHas('asset', fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('asset_code', 'like', "%{$term}%"))
                ->orWhereHas('requester', fn ($q) => $q->where('name', 'like', "%{$term}%"))))
            ->latest()->latest('id')->paginateSimbu();

        return view('admin.inventaris.loans.index', [
            'loans' => $loans,
            'counts' => collect(AssetLoan::STATUS_LABELS)->map(fn ($label, $status) => AssetLoan::withStatus($status)->count()),
        ]);
    }

    public function show(AssetLoan $loan): View
    {
        $loan->load(['asset.category', 'requester', 'documents']);

        return view('admin.inventaris.loans.show', compact('loan'));
    }

    public function issue(AssetLoan $loan): RedirectResponse
    {
        $error = DB::transaction(function () use ($loan) {
            $loan = AssetLoan::lockForUpdate()->findOrFail($loan->id);
            if ($loan->status !== 'approved') {
                return 'Peminjaman harus disetujui pejabat dulu.';
            }
            $asset = Asset::lockForUpdate()->findOrFail($loan->asset_id);
            if ($asset->status !== 'available') {
                return 'Aset tidak bisa diserahkan karena statusnya '.$asset->statusLabel().'.';
            }
            $loan->update(['status' => 'issued', 'issued_at' => now()]);
            $asset->update(['status' => 'loaned']);
            ActivityLogger::log('asset_loan.issued', $loan, 'Aset diserahkan: '.$loan->loan_number);

            return null;
        });

        return $error ? back()->with('error', $error) : back()->with('success', 'Aset diserahkan ke peminjam.');
    }

    public function cancel(Request $request, AssetLoan $loan): RedirectResponse
    {
        $data = $request->validate(['rejection_reason' => 'required|string|max:500']);

        return RequestApproval::cancel($loan, $request->user(), $data['rejection_reason'])
            ? back()->with('success', 'Peminjaman dibatalkan.')
            : back()->with('error', 'Hanya peminjaman yang sudah disetujui yang bisa dibatalkan.');
    }

    /** Aset yang kembali rusak berat masuk perbaikan, jadi tidak langsung bisa dipinjam lagi. */
    public function return(Request $request, AssetLoan $loan): RedirectResponse
    {
        $data = $request->validate([
            'return_condition' => ['required', Rule::in(array_keys(Asset::CONDITION_LABELS))],
            'return_note' => 'required_unless:return_condition,good|nullable|string|max:500',
        ], [
            'return_condition.required' => 'Pilih kondisi aset saat kembali.',
            'return_note.required_unless' => 'Jelaskan kerusakannya.',
        ]);

        $returned = DB::transaction(function () use ($loan, $data) {
            $loan = AssetLoan::lockForUpdate()->findOrFail($loan->id);
            if ($loan->status !== 'issued') {
                return false;
            }
            $loan->update($data + ['status' => 'returned', 'returned_at' => now()]);
            $loan->asset->update([
                'condition' => $data['return_condition'],
                'status' => $data['return_condition'] === 'major_damage' ? 'maintenance' : 'available',
            ]);
            ActivityLogger::log('asset_loan.returned', $loan, 'Aset kembali: '.$loan->loan_number.', kondisi '.$loan->asset->conditionLabel());

            return true;
        });

        return $returned
            ? redirect()->route('admin.inventaris.loans.show', $loan)->with('success', 'Pengembalian dicatat.')
            : back()->with('error', 'Hanya aset yang sedang dipinjam yang bisa dikembalikan.');
    }
}
