<?php

namespace App\Http\Controllers\Admin\Kendaraan;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\VehicleExpense;
use App\Support\ActivityLogger;
use App\Support\RequestDocuments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VehicleController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q'));
        $vehicles = Vehicle::withStatus($request->query('status'))
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('license_plate', 'like', "%{$term}%")->orWhere('make', 'like', "%{$term}%")->orWhere('model', 'like', "%{$term}%")))
            ->latest()->latest('id')->paginateSimbu();

        return view('admin.kendaraan.vehicles.index', [
            'vehicles' => $vehicles,
            'counts' => collect(Vehicle::FILTER_LABELS)->map(fn ($label, $status) => Vehicle::withStatus($status)->count()),
            'totalCount' => Vehicle::count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.kendaraan.vehicles.form', ['vehicle' => new Vehicle]);
    }

    public function store(Request $request): RedirectResponse
    {
        $vehicle = Vehicle::create($this->validated($request) + ['status' => 'available']);
        ActivityLogger::log('vehicle.created', $vehicle, 'Kendaraan ditambahkan: '.$vehicle->license_plate);

        return redirect()->route('admin.kendaraan.vehicles.show', $vehicle)->with('success', 'Kendaraan ditambahkan.');
    }

    public function show(Vehicle $vehicle): View
    {
        return view('admin.kendaraan.vehicles.show', [
            'vehicle' => $vehicle,
            'trips' => $vehicle->assignments()->released()->with(['request', 'driver'])->latest('planned_start_at')->latest('id')->limit(20)->get(),
            'expenses' => $vehicle->expenses()->verified()->with(['recorder', 'documents'])->latest('spent_on')->latest('id')->limit(20)->get(),
            'budgetUsed' => (float) $vehicle->expenses()->verified()->whereIn('type', VehicleExpense::MAINTENANCE_TYPES)->whereYear('spent_on', now()->year)->sum('cost'),
            'fuelLiters' => $vehicle->fuelLitersIn(now()),
            'documents' => $vehicle->documents()->latest('id')->get()->groupBy('title'),
        ]);
    }

    public function edit(Vehicle $vehicle): View
    {
        return view('admin.kendaraan.vehicles.form', compact('vehicle'));
    }

    public function update(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $data = $this->validated($request, $vehicle);
        DB::transaction(function () use ($data, $vehicle) {
            $vehicle = Vehicle::lockForUpdate()->findOrFail($vehicle->id);
            $status = $data['status'] ?? $vehicle->status;
            if ($status !== $vehicle->status) {
                if ($vehicle->status === 'in_use') {
                    throw ValidationException::withMessages(['status' => 'Kendaraan sedang dipakai. Status berubah setelah pengemudi mencatat kembali.']);
                }
                if ($status !== 'available' && ($task = $this->upcoming($vehicle))) {
                    throw ValidationException::withMessages(['status' => "Kendaraan masih ditugaskan untuk {$task->request->request_number}. Ganti dulu mobilnya di Permohonan."]);
                }
            }
            $old = $vehicle->only(array_keys($data));
            $vehicle->update($data);
            ActivityLogger::log('vehicle.updated', $vehicle, 'Data kendaraan diubah: '.$vehicle->license_plate, $old, $vehicle->only(array_keys($data)));
        });

        return redirect()->route('admin.kendaraan.vehicles.show', $vehicle)->with('success', 'Data kendaraan disimpan.');
    }

    /** Simpan BPKB, STNK, BAST, dan dokumen lain (Permendagri 19/2016 Pasal 308). */
    public function storeDocument(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $data = $request->validate(['kind' => ['required', Rule::in(Vehicle::DOCUMENT_KINDS)], 'documents' => 'required|array']);
        RequestDocuments::validate($request);
        DB::transaction(function () use ($request, $vehicle, $data) {
            $lastId = (int) $vehicle->documents()->max('id');
            RequestDocuments::store($vehicle, $request, 'vehicles');
            $vehicle->documents()->where('id', '>', $lastId)->update(['title' => $data['kind']]);
            ActivityLogger::log('vehicle.document.stored', $vehicle, $data['kind'].' '.$vehicle->license_plate);
        });

        return back()->with('success', 'Dokumen disimpan.');
    }

    public function downloadDocument(Vehicle $vehicle, Document $document): StreamedResponse
    {
        abort_unless($vehicle->documents()->whereKey($document->id)->exists(), 404);

        return Storage::disk($document->disk)->download($document->path, $document->original_filename);
    }

    /** Kartu pemeliharaan (Permendagri 19/2016 Pasal 324) dan riwayat BBM setahun, untuk dicetak. */
    public function card(Request $request, Vehicle $vehicle): View
    {
        $year = min(max($request->integer('year', now()->year), 2000), now()->year);
        $expenses = $vehicle->expenses()->verified()->whereYear('spent_on', $year)->orderBy('spent_on')->orderBy('id')->get();

        return view('admin.kendaraan.vehicles.card', [
            'vehicle' => $vehicle, 'year' => $year,
            'maintenance' => $expenses->whereIn('type', VehicleExpense::MAINTENANCE_TYPES),
            'fuel' => $expenses->where('type', 'fuel'),
        ]);
    }

    private function upcoming(Vehicle $vehicle): ?VehicleAssignment
    {
        return $vehicle->assignments()->with('request')->whereIn('status', ['assigned', 'confirmed'])
            ->whereHas('request', fn ($q) => $q->where('status', 'assigned'))->where('planned_end_at', '>', now())->first();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Vehicle $vehicle = null): array
    {
        $request->merge(['license_plate' => mb_strtoupper(trim(preg_replace('/\s+/', ' ', (string) $request->input('license_plate'))))]);

        return $request->validate([
            'license_plate' => ['required', 'string', 'max:20', Rule::unique('vehicles')->ignore($vehicle)],
            'make' => 'required|string|max:80',
            'model' => 'required|string|max:100',
            'manufacture_year' => 'nullable|integer|min:1950|max:'.(now()->year + 1),
            'passenger_capacity' => 'required|integer|min:1|max:100',
            'odometer' => 'required|numeric|max:9999999|min:'.($vehicle->odometer ?? 0),
            'category' => ['required', Rule::in(array_keys(Vehicle::CATEGORY_LABELS))],
            'item_code' => 'nullable|string|max:30',
            'engine_cc' => 'nullable|integer|min:0|max:20000',
            'color' => 'nullable|string|max:40',
            'chassis_number' => 'nullable|string|max:50',
            'engine_number' => 'nullable|string|max:50',
            'bpkb_number' => 'nullable|string|max:50',
            'equipment' => 'nullable|string|max:500',
            'annual_budget' => 'nullable|numeric|min:0|max:9999999999',
            'monthly_fuel_liters' => 'nullable|integer|min:0|max:5000',
            'km_per_liter' => 'nullable|numeric|min:0.1|max:100',
            'tax_due_on' => 'nullable|date',
            'stnk_expires_on' => 'nullable|date',
            'next_service_on' => 'nullable|date',
            'next_service_km' => 'nullable|numeric|min:0|max:9999999',
            'notes' => 'nullable|string|max:2000',
        ] + ($vehicle ? ['status' => ['required', Rule::in(array_unique([$vehicle->status, 'available', 'maintenance', 'retired']))]] : []), [
            'odometer.min' => 'Km tidak boleh lebih kecil dari catatan terakhir ('.Vehicle::km($vehicle->odometer ?? 0).').',
        ]);
    }
}
