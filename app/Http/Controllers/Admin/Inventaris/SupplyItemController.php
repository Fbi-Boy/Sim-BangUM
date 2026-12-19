<?php

namespace App\Http\Controllers\Admin\Inventaris;

use App\Http\Controllers\Controller;
use App\Models\SupplyCategory;
use App\Models\SupplyItem;
use App\Support\ActivityLogger;
use App\Support\StockLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupplyItemController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q'));
        $items = SupplyItem::with('category')
            ->withStockState($request->query('status'))
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('sku', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%")
                ->orWhereHas('category', fn ($q) => $q->where('name', 'like', "%{$term}%"))))
            ->latest()->latest('id')->paginateSimbu();

        return view('admin.inventaris.supply-items.index', [
            'items' => $items,
            'counts' => collect(SupplyItem::STOCK_LABELS)->map(fn ($label, $state) => SupplyItem::withStockState($state)->count()),
        ]);
    }

    public function create(): View
    {
        return $this->form(new SupplyItem(['is_active' => true]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $stock = (float) $request->validate(['current_stock' => 'required|numeric|min:0|max:9999999'])['current_stock'];

        $item = DB::transaction(function () use ($data, $stock, $request) {
            $item = SupplyItem::create($data + ['is_active' => true, 'current_stock' => 0]);
            StockLedger::move($item->id, 'opening', $stock, $request->user());

            return $item;
        });
        ActivityLogger::log('supply_item.created', $item, 'Item ATK: '.$item->sku);

        return redirect()->route('admin.inventaris.supply-items.show', $item)->with('success', 'Item ditambahkan.');
    }

    public function show(SupplyItem $supplyItem): View
    {
        return view('admin.inventaris.supply-items.show', [
            'item' => $supplyItem->load('category'),
            'transactions' => $supplyItem->transactions()->with(['user', 'stockRequest'])->latest('id')->paginateSimbu(),
        ]);
    }

    public function edit(SupplyItem $supplyItem): View
    {
        return $this->form($supplyItem);
    }

    public function update(Request $request, SupplyItem $supplyItem): RedirectResponse
    {
        $supplyItem->update($this->validated($request, $supplyItem) + ['is_active' => $request->boolean('is_active')]);
        ActivityLogger::log('supply_item.updated', $supplyItem, 'Item ATK diubah: '.$supplyItem->sku);

        return redirect()->route('admin.inventaris.supply-items.show', $supplyItem)->with('success', 'Perubahan tersimpan.');
    }

    /** Barang masuk menambah stok. Penyesuaian menyamakan stok dengan hasil hitung fisik. */
    public function updateStock(Request $request, SupplyItem $supplyItem): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['in', 'adjustment'])],
            'quantity' => ['required', 'numeric', 'max:9999999', $request->input('type') === 'in' ? 'gt:0' : 'min:0'],
            'note' => 'required_if:type,adjustment|nullable|string|max:255',
        ], [
            'quantity.gt' => 'Jumlah barang masuk harus lebih dari 0.',
            'note.required_if' => 'Alasan penyesuaian wajib diisi.',
        ]);

        if ($data['type'] === 'in') {
            StockLedger::move($supplyItem->id, 'in', (float) $data['quantity'], $request->user(), $data['note'] ?? null);
        } else {
            StockLedger::adjustTo($supplyItem->id, (float) $data['quantity'], $request->user(), $data['note']);
        }
        $supplyItem->refresh();
        ActivityLogger::log('supply_item.stock', $supplyItem, $supplyItem->sku.' sekarang '.SupplyItem::formatQuantity($supplyItem->current_stock).' '.$supplyItem->unit);

        return back()->with('success', 'Stok sekarang '.SupplyItem::formatQuantity($supplyItem->current_stock).' '.$supplyItem->unit.'.');
    }

    private function form(SupplyItem $item): View
    {
        return view('admin.inventaris.supply-items.form', [
            'item' => $item,
            'categories' => SupplyCategory::where('is_active', true)->orWhere('id', $item->supply_category_id)->orderBy('name')->get(),
        ]);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?SupplyItem $item = null): array
    {
        return $request->validate([
            'sku' => ['required', 'string', 'max:60', Rule::unique('supply_items', 'sku')->ignore($item)],
            'supply_category_id' => ['required', Rule::exists('supply_categories', 'id')
                ->where(fn ($q) => $q->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $item?->supply_category_id)))],
            'name' => 'required|string|max:180',
            'unit' => 'required|string|max:30',
            'minimum_stock' => 'required|numeric|min:0|max:9999999',
        ], [
            'sku.unique' => 'SKU sudah dipakai.',
            'supply_category_id.exists' => 'Kategori tidak tersedia atau sudah dinonaktifkan.',
        ]);
    }
}
