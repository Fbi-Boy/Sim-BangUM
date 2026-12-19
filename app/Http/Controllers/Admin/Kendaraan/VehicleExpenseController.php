<?php

namespace App\Http\Controllers\Admin\Kendaraan;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Vehicle;
use App\Models\VehicleExpense;
use App\Support\ActivityLogger;
use App\Support\VehicleExpenseRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VehicleExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $term = trim((string) $request->query('q'));
        $totals = VehicleExpense::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.kendaraan.expenses.index', [
            'expenses' => VehicleExpense::with(['vehicle', 'recorder', 'approver', 'documents', 'assignment.request'])
                ->when(isset(VehicleExpense::STATUS_LABELS[$status]), fn ($q) => $q->where('status', $status))
                ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('receipt_number', 'like', "%{$term}%")->orWhere('vendor', 'like', "%{$term}%")->orWhere('description', 'like', "%{$term}%")
                    ->orWhereHas('vehicle', fn ($q) => $q->where('license_plate', 'like', "%{$term}%"))
                    ->orWhereHas('recorder', fn ($q) => $q->where('name', 'like', "%{$term}%"))))
                ->latest()->latest('id')->paginateSimbu(),
            'counts' => collect(VehicleExpense::STATUS_LABELS)->map(fn ($label, $key) => (int) ($totals[$key] ?? 0)),
        ]);
    }

    /** Catatan admin langsung menunggu persetujuan pejabat, sekaligus memperbarui jadwal servis atau pajak. */
    public function store(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $data = VehicleExpenseRecorder::validate($request, array_keys(VehicleExpense::TYPE_LABELS));
        $schedule = $request->validate([
            'next_service_on' => 'nullable|date|after:spent_on',
            'next_service_km' => 'nullable|numeric|max:9999999|gt:'.max($vehicle->odometer, (float) $request->input('odometer')),
            'tax_due_on' => 'nullable|date|after:spent_on',
            'stnk_expires_on' => 'nullable|date|after:spent_on',
        ]);

        DB::transaction(function () use ($request, $data, $schedule, $vehicle) {
            VehicleExpenseRecorder::store($request, $data, $vehicle, null, true);
            $vehicle = Vehicle::findOrFail($vehicle->id);
            if ($data['type'] === 'service') {
                $vehicle->update(['next_service_on' => $schedule['next_service_on'] ?? null, 'next_service_km' => $schedule['next_service_km'] ?? null]);
            }
            if ($data['type'] === 'tax') {
                $vehicle->update(array_filter(Arr::only($schedule, ['tax_due_on', 'stnk_expires_on'])));
            }
            if ($vehicle->status === 'maintenance' && $request->boolean('make_available')) {
                $vehicle->update(['status' => 'available']);
            }
        });

        return back()->with('success', 'Catatan biaya disimpan dan diteruskan ke pejabat untuk disetujui.');
    }

    public function decide(Request $request, VehicleExpense $expense): RedirectResponse
    {
        $data = $request->validate(['decision' => 'required|in:verify,reject', 'rejection_reason' => 'nullable|required_if:decision,reject|string|max:300']);

        $error = DB::transaction(function () use ($request, $expense, $data) {
            $expense = VehicleExpense::lockForUpdate()->findOrFail($expense->id);
            if ($expense->status !== 'submitted') {
                return 'Catatan ini sudah diproses.';
            }
            if ((int) $expense->recorded_by_user_id === (int) $request->user()->id) {
                return 'Anda tidak bisa memverifikasi bukti sendiri.';
            }
            if ($data['decision'] === 'verify') {
                VehicleExpenseRecorder::verify($expense, $request->user());
            } else {
                $expense->update(['status' => 'rejected', 'verified_by_user_id' => $request->user()->id, 'verified_at' => now(), 'rejection_reason' => $data['rejection_reason']]);
                ActivityLogger::log('vehicle.expense.rejected', $expense, $data['rejection_reason']);
            }

            return null;
        });

        return $error ? back()->with('error', $error) : back()->with('success', $data['decision'] === 'verify' ? 'Bukti diverifikasi dan diteruskan ke pejabat untuk disetujui.' : 'Bukti ditolak.');
    }

    public function download(VehicleExpense $expense, Document $document): StreamedResponse
    {
        abort_unless($expense->documents()->whereKey($document->id)->exists(), 404);

        return Storage::disk($document->disk)->download($document->path, $document->original_filename);
    }

    /** Daftar hasil pemeliharaan per semester (Permendagri 19/2016 Pasal 323) beserta realisasi terhadap pagu. */
    public function report(Request $request): View
    {
        $year = min(max($request->integer('year', now()->year), 2000), now()->year);
        $semester = $request->integer('semester', now()->month <= 6 ? 1 : 2) === 1 ? 1 : 2;
        $start = Carbon::create($year, $semester === 1 ? 1 : 7, 1);
        $range = [$start->toDateString(), $start->copy()->addMonths(5)->endOfMonth()->toDateString()];

        $sum = fn (array $types) => fn ($q) => $q->verified()->whereIn('type', $types)->whereDate('spent_on', '>=', $range[0])->whereDate('spent_on', '<=', $range[1]);

        return view('admin.kendaraan.reports.index', [
            'year' => $year, 'semester' => $semester,
            'vehicles' => Vehicle::orderBy('license_plate')
                ->withSum(['expenses as maintenance_cost' => $sum(VehicleExpense::MAINTENANCE_TYPES)], 'cost')
                ->withSum(['expenses as fuel_cost' => $sum(['fuel'])], 'cost')
                ->withSum(['expenses as fuel_liters' => $sum(['fuel'])], 'liters')
                ->withSum(['expenses as other_cost' => $sum(['tax', 'toll', 'other'])], 'cost')
                ->withSum(['expenses as budget_used' => fn ($q) => $q->verified()->whereIn('type', VehicleExpense::MAINTENANCE_TYPES)->whereYear('spent_on', $year)], 'cost')
                ->get(),
        ]);
    }
}
