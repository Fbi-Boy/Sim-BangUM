<?php

namespace App\Http\Controllers\Pejabat;

use App\Http\Controllers\Controller;
use App\Models\ApprovalLog;
use App\Models\AssetLoan;
use App\Models\CashRequest;
use App\Models\Event;
use App\Models\OfficialTravelRequest;
use App\Models\RoomBooking;
use App\Models\StockRequest;
use App\Models\VehicleExpense;
use App\Models\VehicleRequest;
use App\Support\RequestApproval;
use Illuminate\Http\Request;

class ApprovalInboxController extends Controller
{
    public function index()
    {
        return view('pejabat.approvals.inbox', [
            'asset_loans' => AssetLoan::with(['asset', 'requester', 'documents'])->where('status', 'submitted')->get(),
            'vehicle_requests' => VehicleRequest::with(['requester', 'documents'])->where('status', 'submitted')->get(),
            'room_bookings' => RoomBooking::with(['room', 'requester', 'documents'])->where('status', 'submitted')->get(),
            'stock_requests' => StockRequest::with(['requester', 'items.supplyItem', 'documents'])->where('status', 'submitted')->get(),
            'travel_requests' => RequestApproval::canDecide('travel-request', auth()->user()) ? OfficialTravelRequest::with(['requester', 'participants', 'documents', 'verifier'])->where('status', 'verified')->get() : collect(),
            'vehicle_expenses' => VehicleExpense::with(['vehicle', 'requester', 'verifier', 'documents'])->where('status', 'verified')->get(),
            'cash_requests' => RequestApproval::canDecide('cash-request', auth()->user()) ? CashRequest::with(['requester', 'documents'])->where('status', 'submitted')->get() : collect(),
            'events' => Event::with(['requester', 'room', 'documents'])->where('status', 'submitted')->get(),
            'open_advances' => CashRequest::whereIn('status', ['paid', 'reported'])->selectRaw('requester_user_id, count(*) as total')->groupBy('requester_user_id')->pluck('total', 'requester_user_id'),
            'history' => ApprovalLog::with('subject.requester')->where('approver_user_id', auth()->id())
                ->when(in_array(request()->query('status'), ['approved', 'rejected', 'cancelled'], true), fn ($q) => $q->where('decision', request()->query('status')))
                ->latest('id')->paginateSimbu(),
            'decisionCounts' => ApprovalLog::where('approver_user_id', auth()->id())->selectRaw('decision, count(*) as total')->groupBy('decision')->pluck('total', 'decision'),
        ]);
    }

    public function decide(Request $request, string $type, int $id)
    {
        abort_unless(isset(RequestApproval::TYPES[$type]), 404);
        $data = $request->validate([
            'decision' => 'required|in:approve,reject',
            'note' => 'required_if:decision,reject|nullable|string|max:500',
        ], ['note.required_if' => 'Alasan penolakan wajib diisi.']);

        $approve = $data['decision'] === 'approve';
        $error = RequestApproval::decide($type, $id, $request->user(), $approve, $data['note'] ?? null);

        return $error
            ? back()->with('error', $error)
            : back()->with('success', $approve ? 'Pengajuan disetujui.' : 'Pengajuan ditolak.');
    }
}
