<?php

namespace App\Http\Controllers\Admin\Arsip;

use App\Http\Controllers\Controller;
use App\Models\ArchiveClassification;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ArchiveClassificationController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q'));
        $items = ArchiveClassification::withCount('records')
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('code', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%")))
            ->when(in_array($request->query('status'), ['active', 'inactive'], true), fn ($q) => $q->where('is_active', $request->query('status') === 'active'))
            ->latest()->latest('id')->paginateSimbu();

        return view('admin.arsip.classifications.index', [
            'items' => $items,
            'editing' => ArchiveClassification::find($request->integer('edit')) ?? new ArchiveClassification(['is_active' => true]),
            'total' => ArchiveClassification::count(),
            'unsetTotal' => ArchiveClassification::whereNull('final_disposition')->count(),
            'activeTotal' => ArchiveClassification::where('is_active', true)->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $classification = ArchiveClassification::create($this->validated($request) + ['is_active' => true]);
        ActivityLogger::log('archive.classification.created', $classification, 'Klasifikasi: '.$classification->code);

        return redirect()->route('admin.arsip.classifications.index')->with('success', 'Klasifikasi ditambahkan.');
    }

    public function update(Request $request, ArchiveClassification $classification): RedirectResponse
    {
        $data = $this->validated($request, $classification) + ['is_active' => $request->boolean('is_active')];

        DB::transaction(function () use ($classification, $data) {
            $classification->update($data);
            if ($classification->wasChanged('retention_active_months')) {
                $classification->records()->where('archive_status', 'active')->each(function ($record) {
                    $record->refreshRetention();
                    $record->save();
                });
            }
        });
        ActivityLogger::log('archive.classification.updated', $classification, 'Klasifikasi diubah: '.$classification->code);

        return redirect()->route('admin.arsip.classifications.index')->with('success', 'Klasifikasi diperbarui.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?ArchiveClassification $classification = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:60', Rule::unique('archive_classifications', 'code')->ignore($classification)],
            'name' => 'required|string|max:180',
            'retention_active_months' => 'nullable|integer|min:1|max:1200',
            'final_disposition' => ['nullable', Rule::in(array_keys(ArchiveClassification::FINAL_LABELS))],
        ], ['code.unique' => 'Kode klasifikasi sudah dipakai.']);
    }
}
