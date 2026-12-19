<?php

namespace App\Http\Controllers\Admin\Inventaris;

use App\Http\Controllers\Controller;
use App\Models\AssetCategory;
use App\Models\SupplyCategory;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Kategori aset dan kategori ATK dalam satu halaman, dibedakan dengan {type}. */
class CategoryController extends Controller
{
    private const MODELS = ['asset' => AssetCategory::class, 'supply' => SupplyCategory::class];

    private const RELATIONS = ['asset' => 'assets', 'supply' => 'items'];

    public function index(Request $request): View
    {
        $type = $request->query('type') === 'supply' ? 'supply' : 'asset';
        $model = self::MODELS[$type];

        return view('admin.inventaris.categories.index', [
            'type' => $type,
            'items' => $model::withCount(self::RELATIONS[$type].' as used_count')
                ->when(in_array($request->query('status'), ['active', 'inactive'], true), fn ($q) => $q->where('is_active', $request->query('status') === 'active'))
                ->searchSimbu(['code', 'name'])->latest()->latest('id')->paginateSimbu(),
            'counts' => collect(['active' => $model::where('is_active', true)->count(), 'inactive' => $model::where('is_active', false)->count()]),
            'unusedCount' => $model::doesntHave(self::RELATIONS[$type])->count(),
            'editing' => $model::find($request->integer('edit')) ?? new $model(['is_active' => true]),
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $category = self::MODELS[$type]::create($this->validated($request, $type) + ['is_active' => true]);
        ActivityLogger::log('inventory_category.created', $category, 'Kategori: '.$category->name);

        return redirect()->route('admin.inventaris.categories.index', ['type' => $type])->with('success', 'Kategori ditambahkan.');
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $category = self::MODELS[$type]::findOrFail($id);
        $category->update($this->validated($request, $type, $id) + ['is_active' => $request->boolean('is_active')]);
        ActivityLogger::log('inventory_category.updated', $category, 'Kategori diubah: '.$category->name);

        return redirect()->route('admin.inventaris.categories.index', ['type' => $type])->with('success', 'Kategori diperbarui.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, string $type, ?int $id = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique((new (self::MODELS[$type]))->getTable(), 'code')->ignore($id)],
            'name' => 'required|string|max:140',
        ], ['code.unique' => 'Kode kategori sudah dipakai.']);
    }
}
