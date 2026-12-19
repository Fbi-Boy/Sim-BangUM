<?php

namespace App\Http\Controllers\Admin\BarangDaerah;

use App\Http\Controllers\Controller;
use App\Models\BmdAsset;
use App\Models\Document;
use App\Models\OrganizationalUnit;
use App\Models\Room;
use App\Support\ActivityLogger;
use App\Support\RequestDocuments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BmdAssetController extends Controller
{
    private const FIELD_LABELS = [
        'item_code' => 'kode barang', 'name' => 'nama', 'details' => 'spesifikasi', 'acquisition_method' => 'cara perolehan', 'acquired_on' => 'tanggal perolehan',
        'acquisition_document' => 'dokumen perolehan', 'acquisition_value' => 'nilai', 'is_capitalized' => 'intra/ekstrakomptabel', 'notes' => 'keterangan',
    ];

    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q'));
        $group = isset(BmdAsset::GROUPS[$request->query('group')]) ? $request->query('group') : null;
        $items = BmdAsset::with(['room', 'unit'])
            ->filtered($request->query('status'))
            ->when($group, fn ($q) => $q->where('group_code', $group))
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$term}%")->orWhere('bmd_code', 'like', "%{$term}%")
                ->orWhere('item_code', 'like', "%{$term}%")->orWhere('holder_name', 'like', "%{$term}%")
                ->orWhere('details', 'like', "%{$term}%")))
            ->latest()->latest('id')->paginateSimbu();

        return view('admin.barang-daerah.assets.index', [
            'items' => $items,
            'counts' => collect(BmdAsset::FILTER_LABELS)->map(fn ($label, $filter) => BmdAsset::filtered($filter)->count()),
            'totalCount' => BmdAsset::where('bmd_status', '!=', 'deleted')->count(),
            'totalValue' => BmdAsset::where('bmd_status', '!=', 'deleted')->sum('acquisition_value'),
        ]);
    }

    public function create(): View
    {
        return $this->form(new BmdAsset);
    }

    /** Barang sejenis bisa dicatat sekaligus, tetapi tiap unit tetap punya NIBAR sendiri. */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $placement = $request->validate($this->placementRules() + [
            'condition' => ['required', Rule::in(array_keys(BmdAsset::CONDITION_LABELS))],
            'quantity' => 'required|integer|min:1|max:100',
        ]);
        $quantity = (int) $placement['quantity'];
        unset($placement['quantity']);

        $assets = DB::transaction(function () use ($data, $placement, $quantity) {
            return collect(range(1, $quantity))->map(fn () => BmdAsset::create($data + $placement + [
                'bmd_code' => BmdAsset::nextNibar($data['item_code'], (int) $data['year_acquired']), 'bmd_status' => 'active',
            ]));
        });
        $assets->each(fn (BmdAsset $asset) => RequestDocuments::store($asset, $request, 'bmd'));
        $first = $assets->first();
        ActivityLogger::log('bmd.created', $first, "BMD: {$first->bmd_code} ({$quantity} unit)");

        return $quantity === 1
            ? $this->backToAsset($first, 'success', 'BMD dicatat dengan NIBAR '.$first->bmd_code.'.')
            : redirect()->route('admin.barang-daerah.assets.index')->with('success', "{$quantity} BMD dicatat, masing-masing dengan NIBAR sendiri.");
    }

    public function show(BmdAsset $asset): View
    {
        $asset->load(['unit', 'room', 'documents', 'transactions' => fn ($q) => $q->with('user')->orderBy('transaction_date')->orderBy('id')]);

        return view('admin.barang-daerah.assets.show', ['asset' => $asset] + $this->placementOptions());
    }

    public function edit(BmdAsset $asset): View|RedirectResponse
    {
        return $asset->isDeleted() ? $this->locked($asset) : $this->form($asset);
    }

    /** Perubahan data pokok adalah koreksi atau reklasifikasi, jadi wajib punya dokumen sumber. */
    public function update(Request $request, BmdAsset $asset): RedirectResponse
    {
        if ($asset->isDeleted()) {
            return $this->locked($asset);
        }
        $data = $this->validated($request);
        $source = $request->validate($this->sourceRules());

        DB::transaction(function () use ($asset, $data, $source) {
            $asset = BmdAsset::lockForUpdate()->findOrFail($asset->id);
            [$oldGroup, $oldValue] = [$asset->group_code, (float) $asset->acquisition_value];
            $asset->fill($data);
            // NIBAR tidak berubah. Pengecualian: data lama yang belum pernah punya NIBAR standar.
            if ($oldGroup === null) {
                $asset->bmd_code = BmdAsset::nextNibar($asset->item_code, (int) $asset->year_acquired);
            }
            $changed = array_keys($asset->getDirty());
            $old = array_intersect_key($asset->getOriginal(), array_flip($changed));
            $asset->save();

            $labels = collect(self::FIELD_LABELS)->only($changed)->implode(', ');
            $entry = ['description' => mb_substr($source['description'].($labels ? " (diubah: {$labels})" : ''), 0, 500)] + $source;
            if ($oldGroup !== $asset->group_code) {
                $asset->record('reclassification', ['group_code' => $oldGroup, 'value_change' => -$oldValue, 'quantity_change' => -1] + $entry);
                $asset->record('reclassification', ['value_change' => (float) $asset->acquisition_value, 'quantity_change' => 1] + $entry);
            } else {
                $asset->record('correction', ['value_change' => (float) $asset->acquisition_value - $oldValue] + $entry);
            }
            ActivityLogger::log('bmd.corrected', $asset, 'Koreksi BMD: '.$asset->bmd_code, $old, $asset->only($changed));
        });
        RequestDocuments::store($asset, $request, 'bmd');

        return $this->backToAsset($asset, 'success', 'Koreksi tersimpan dan tercatat di KIBAR.');
    }

    public function storeTransaction(Request $request, BmdAsset $asset): RedirectResponse
    {
        if ($asset->isDeleted()) {
            return $this->locked($asset);
        }
        $type = $request->validate(['type' => ['required', Rule::in(['placement', 'condition', 'capital', 'maintenance', 'utilization', 'inventory', 'deletion'])]])['type'];
        $source = $request->validate($this->sourceRules());
        $conditionRule = ['required', Rule::in(array_keys(BmdAsset::CONDITION_LABELS))];
        $extra = $request->validate(match ($type) {
            'placement' => $this->placementRules(),
            'condition' => ['condition' => $conditionRule],
            'capital', 'maintenance' => ['cost' => 'required|numeric|gt:0|max:9999999999999'],
            'inventory' => ['found' => 'required|boolean', 'condition' => ['exclude_if:found,0', ...$conditionRule]],
            'deletion' => ['reason' => ['required', Rule::in(array_keys(BmdAsset::DELETION_REASONS))]],
            default => [],
        });
        RequestDocuments::validate($request);

        DB::transaction(function () use ($asset, $type, $source, $extra) {
            $asset = BmdAsset::lockForUpdate()->findOrFail($asset->id);
            abort_if($asset->isDeleted(), 409);
            [$changes, $entry, $summary] = $this->effectOf($asset, $type, $source, $extra);
            $asset->update($changes);
            $asset->record($type, $entry + ['description' => mb_substr(collect([$summary, $source['description']])->filter()->implode('. '), 0, 500)] + $source);
            ActivityLogger::log('bmd.'.$type, $asset, $asset->bmd_code.': '.($summary ?? $source['description']));
        });
        RequestDocuments::store($asset, $request, 'bmd');

        return $this->backToAsset($asset, 'success', 'Transaksi tercatat di KIBAR.');
    }

    public function download(BmdAsset $asset, Document $document): StreamedResponse
    {
        $document = $asset->documents()->findOrFail($document->id);

        return Storage::disk($document->disk)->download($document->path, $document->original_filename);
    }

    /**
     * Akibat transaksi pada data barang, pada saldo laporan, dan ringkasannya.
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>, 2: ?string}
     */
    private function effectOf(BmdAsset $asset, string $type, array $source, array $extra): array
    {
        return match ($type) {
            'placement' => [$extra, [], collect([
                OrganizationalUnit::find($extra['organizational_unit_id'] ?? null)?->name,
                Room::find($extra['room_id'] ?? null)?->name,
                ($extra['holder_name'] ?? null) ? 'pemakai '.$extra['holder_name'] : null,
            ])->filter()->implode(', ') ?: 'Ditarik ke pengurus barang'],
            'condition' => [$extra, [], 'Kondisi '.BmdAsset::CONDITION_LABELS[$extra['condition']]],
            'capital' => [
                ['acquisition_value' => (float) $asset->acquisition_value + (float) $extra['cost']],
                ['cost' => $extra['cost'], 'value_change' => $extra['cost']], null,
            ],
            'maintenance' => [[], ['cost' => $extra['cost']], null],
            'inventory' => $extra['found']
                ? [['condition' => $extra['condition'], 'bmd_status' => 'active', 'last_inventoried_on' => $source['transaction_date']], [], 'Barang ada, kondisi '.BmdAsset::CONDITION_LABELS[$extra['condition']]]
                : [['bmd_status' => 'missing', 'last_inventoried_on' => $source['transaction_date']], [], 'Barang tidak ditemukan'],
            'deletion' => [
                ['bmd_status' => 'deleted'],
                ['value_change' => -(float) $asset->acquisition_value, 'quantity_change' => -1], BmdAsset::DELETION_REASONS[$extra['reason']],
            ],
            default => [[], [], null],
        };
    }

    private function form(BmdAsset $asset): View
    {
        return view('admin.barang-daerah.assets.form', ['asset' => $asset] + $this->placementOptions());
    }

    /** @return array<string, mixed> */
    private function placementOptions(): array
    {
        return ['units' => OrganizationalUnit::where('is_active', true)->orderBy('name')->get(), 'rooms' => Room::orderBy('name')->get()];
    }

    /** @return array<string, string> */
    private function placementRules(): array
    {
        return [
            'organizational_unit_id' => 'nullable|exists:organizational_units,id',
            'room_id' => 'nullable|exists:rooms,id',
            'holder_name' => 'nullable|string|max:150',
        ];
    }

    /** @return array<string, string> */
    private function sourceRules(): array
    {
        return [
            'transaction_date' => 'required|date|after:1900-01-01|before_or_equal:today',
            'document_number' => 'required|string|max:150',
            'description' => 'required|string|max:300',
        ];
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $group = isset(BmdAsset::GROUPS[$request->input('group_code')]) ? $request->input('group_code') : '1.3.1';
        $data = $request->validate([
            'group_code' => ['required', Rule::in(array_keys(BmdAsset::GROUPS))],
            'item_code' => ['required', 'regex:/^'.preg_quote($group, '/').'\.\d{2}\.\d{2}\.\d{2}\.\d{3}$/'],
            'name' => 'required|string|max:200',
            'acquisition_method' => ['required', Rule::in(array_keys(BmdAsset::ACQUISITION_METHODS))],
            'acquired_on' => 'required|date|after:1900-01-01|before_or_equal:today',
            'acquisition_document' => 'required|string|max:150',
            'acquisition_value' => 'required|numeric|min:0|max:9999999999999',
            'is_capitalized' => 'required|boolean',
            'notes' => 'nullable|string',
            'details' => 'nullable|array',
            'details.*' => 'nullable|string|max:200',
        ], [
            'item_code.regex' => "Kode barang harus 7 tingkat sesuai golongannya, contoh {$group}.01.01.01.001.",
            'acquired_on.before_or_equal' => 'Tanggal perolehan tidak boleh di masa depan.',
        ]);
        RequestDocuments::validate($request);

        $data['details'] = array_filter(array_intersect_key($data['details'] ?? [], BmdAsset::DETAIL_FIELDS[$group]), fn ($value) => filled($value));
        $data['year_acquired'] = (int) date('Y', strtotime($data['acquired_on']));

        return $data;
    }

    private function locked(BmdAsset $asset): RedirectResponse
    {
        return $this->backToAsset($asset, 'error', 'BMD yang sudah dihapuskan tidak bisa diubah.');
    }

    private function backToAsset(BmdAsset $asset, string $type, string $message): RedirectResponse
    {
        return redirect()->route('admin.barang-daerah.assets.show', $asset)->with($type, $message);
    }
}
