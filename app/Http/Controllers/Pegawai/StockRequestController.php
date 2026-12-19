<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\StockRequest;
use App\Models\StockRequestItem;
use App\Models\SupplyItem;
use App\Support\RequestDocuments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StockRequestController extends Controller
{
    public function index(Request $request)
    {
        $mine = fn () => StockRequest::where('requester_user_id', auth()->id());
        $status = $request->query('status');

        return view('pegawai.stock-requests.index', [
            'requests' => $mine()->with(['items.supplyItem', 'documents'])
                ->when(is_string($status) && isset(StockRequest::STATUS_LABELS[$status]), fn ($q) => $q->where('status', $status))
                ->searchSimbu(['request_number', 'purpose', 'items.supplyItem.name'])->latest()->latest('id')->paginateSimbu(),
            'counts' => $mine()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function create()
    {
        $items = SupplyItem::where('is_active', true)->orderBy('name')->get();

        return view('pegawai.stock-requests.create', compact('items'));
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'purpose' => 'required|string',
            'needed_at' => 'nullable|date|after_or_equal:today',
            'items' => 'required|array',
            'items.*.id' => ['nullable', 'integer', Rule::exists('supply_items', 'id')->where('is_active', true)],
            'items.*.qty' => 'nullable|numeric|min:0',
        ]);
        RequestDocuments::validate($r);
        $rows = [];
        foreach ($d['items'] as $row) {
            if (! empty($row['id']) && ! empty($row['qty']) && (float) $row['qty'] > 0) {
                $id = (int) $row['id'];
                $rows[$id] = ['id' => $id, 'qty' => ($rows[$id]['qty'] ?? 0) + (float) $row['qty']];
            }
        }
        if (empty($rows)) {
            return back()->withErrors(['items' => 'Minimal 1 item harus diisi.'])->withInput();
        }
        DB::transaction(function () use ($d, $rows, $r) {
            $year = now()->year;
            $seq = (StockRequest::whereYear('created_at', $year)->count() ?? 0) + 1;
            $req = StockRequest::create([
                'request_number' => "ATK-{$year}-".str_pad($seq, 4, '0', STR_PAD_LEFT),
                'requester_user_id' => auth()->id(),
                'purpose' => $d['purpose'], 'needed_at' => $d['needed_at'] ?? null,
                'status' => 'submitted',
            ]);
            foreach ($rows as $row) {
                StockRequestItem::create([
                    'stock_request_id' => $req->id, 'supply_item_id' => $row['id'],
                    'requested_quantity' => $row['qty'],
                ]);
            }
            RequestDocuments::store($req, $r);
        });

        return redirect()->route('pegawai.stock-requests.index')->with('success', 'Permintaan terkirim.');
    }

    public function show(StockRequest $stockRequest)
    {
        return redirect()->route('pegawai.stock-requests.index');
    }
}
