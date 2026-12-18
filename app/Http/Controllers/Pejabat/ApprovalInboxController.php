<?php

namespace App\Http\Controllers\Pejabat;

use App\Http\Controllers\Controller;
use App\Models\ApprovalLog;
use App\Models\AssetLoan;
use App\Models\OfficialTravelRequest;
use App\Models\RoomBooking;
use App\Models\StockRequest;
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
            'travel_requests' => OfficialTravelRequest::with(['requester', 'participants', 'documents'])->where('status', 'submitted')->get(),
            'history' => ApprovalLog::with('subject.requester')->where('approver_user_id', auth()->id())->latest('id')->take(10)->get(),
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
