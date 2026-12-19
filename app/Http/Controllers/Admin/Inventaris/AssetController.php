<?php

namespace App\Http\Controllers\Admin\Inventaris;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q'));
        $assets = Asset::with('category')
            ->when(isset(Asset::STATUS_LABELS[$request->query('status')]), fn ($q) => $q->where('status', $request->query('status')))
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('asset_code', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%")->orWhere('brand', 'like', "%{$term}%")
                ->orWhereHas('category', fn ($q) => $q->where('name', 'like', "%{$term}%"))))
            ->latest()->latest('id')->paginateSimbu();

        return view('admin.inventaris.assets.index', [
            'assets' => $assets,
            'counts' => Asset::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'damagedCount' => Asset::where('condition', '!=', 'good')->where('status', '!=', 'retired')->count(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Asset(['condition' => 'good', 'status' => 'available']));
    }

    public function store(Request $request): RedirectResponse
    {
        $asset = Asset::create($this->validated($request) + ['status' => 'available', 'created_by_user_id' => $request->user()->id]);
        ActivityLogger::log('asset.created', $asset, 'Aset: '.$asset->asset_code);

        return redirect()->route('admin.inventaris.assets.show', $asset)->with('success', 'Aset ditambahkan.');
    }

    public function show(Asset $asset): View
    {
        $asset->load(['category', 'loans' => fn ($q) => $q->with('requester')->latest()->latest('id')]);

        return view('admin.inventaris.assets.show', compact('asset'));
    }

    public function edit(Asset $asset): View
    {
        return $this->form($asset);
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        DB::transaction(function () use ($request, $asset) {
            $asset = Asset::lockForUpdate()->findOrFail($asset->id);
            $asset->fill($this->validated($request, $asset));
            $changed = array_keys($asset->getDirty());
            $old = array_intersect_key($asset->getOriginal(), array_flip($changed));
            $asset->save();
            ActivityLogger::log('asset.updated', $asset, 'Aset diubah: '.$asset->asset_code, $old, $asset->only($changed));
        });

        return redirect()->route('admin.inventaris.assets.show', $asset)->with('success', 'Perubahan tersimpan.');
    }

    private function form(Asset $asset): View
    {
        return view('admin.inventaris.assets.form', [
            'asset' => $asset,
            'categories' => AssetCategory::where('is_active', true)->orWhere('id', $asset->asset_category_id)->orderBy('name')->get(),
        ]);
    }

    /**
     * Status hanya bisa diatur saat aset tidak sedang dipinjam. Status "dipinjam" berasal dari proses peminjaman.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Asset $asset = null): array
    {
        $rules = [
            'asset_code' => ['required', 'string', 'max:60', Rule::unique('assets', 'asset_code')->ignore($asset)],
            'asset_category_id' => ['required', Rule::exists('asset_categories', 'id')
                ->where(fn ($q) => $q->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $asset?->asset_category_id)))],
            'name' => 'required|string|max:180',
            'brand' => 'nullable|string|max:100',
            'condition' => ['sometimes', Rule::in(array_keys(Asset::CONDITION_LABELS))],
            'notes' => 'nullable|string',
        ];
        if ($asset && $asset->status !== 'loaned') {
            $rules['status'] = ['required', Rule::in(['available', 'maintenance', 'retired'])];
        }

        return $request->validate($rules, [
            'asset_code.unique' => 'Kode aset sudah dipakai.',
            'asset_category_id.exists' => 'Kategori tidak tersedia atau sudah dinonaktifkan.',
        ]);
    }
}
