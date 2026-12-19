<?php

namespace App\Http\Controllers\Admin\Inventaris;

use App\Http\Controllers\Controller;
use App\Models\StockRequest;
use App\Support\ActivityLogger;
use App\Support\RequestApproval;
use App\Support\StockLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StockRequestController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q'));
        $requests = StockRequest::with(['requester', 'items.supplyItem', 'documents'])
            ->when(isset(StockRequest::STATUS_LABELS[$request->query('status')]), fn ($q) => $q->where('status', $request->query('status')))
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('request_number', 'like', "%{$term}%")->orWhere('purpose', 'like', "%{$term}%")
                ->orWhereHas('requester', fn ($q) => $q->where('name', 'like', "%{$term}%"))
                ->orWhereHas('items.supplyItem', fn ($q) => $q->where('name', 'like', "%{$term}%"))))
            ->latest()->latest('id')->paginateSimbu();

        return view('admin.inventaris.stock-requests.index', [
            'requests' => $requests,
            'counts' => StockRequest::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function issue(Request $request, StockRequest $stockRequest): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request, $stockRequest) {
                $stockRequest = StockRequest::lockForUpdate()->findOrFail($stockRequest->id);
                if ($stockRequest->status !== 'approved') {
                    throw new \RuntimeException('Permintaan harus disetujui pejabat dulu, atau sudah pernah dikeluarkan.');
                }
                foreach ($stockRequest->items()->orderBy('supply_item_id')->get() as $item) {
                    $quantity = (float) ($item->approved_quantity ?? $item->requested_quantity);
                    if ($quantity <= 0) {
                        continue;
                    }
                    StockLedger::move($item->supply_item_id, 'out', -$quantity, $request->user(), null, $stockRequest);
                    $item->update(['issued_quantity' => $quantity]);
                }
                $stockRequest->update(['status' => 'issued']);
                ActivityLogger::log('stock_request.issued', $stockRequest, 'Stok dikeluarkan: '.$stockRequest->request_number);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Stok dikeluarkan.');
    }

    public function reject(Request $request, StockRequest $stockRequest): RedirectResponse
    {
        $data = $request->validate(['rejection_reason' => 'required|string|max:500']);

        return RequestApproval::cancel($stockRequest, $request->user(), $data['rejection_reason'])
            ? back()->with('success', 'Permintaan dibatalkan.')
            : back()->with('error', 'Hanya permintaan yang sudah disetujui yang bisa dibatalkan.');
    }
}
