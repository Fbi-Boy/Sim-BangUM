<?php

namespace App\Http\Controllers\Admin\Kendaraan;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\VehicleRequest;
use App\Support\ActivityLogger;
use App\Support\RequestApproval;
use App\Support\VehicleSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VehicleRequestController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $term = trim((string) $request->query('q'));
        $requests = VehicleRequest::with(['vehicle', 'requester', 'documents', 'assignment.driver'])
            ->when(isset(VehicleRequest::STATUS_LABELS[$status]), fn ($q) => $q->where('status', $status))
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('request_number', 'like', "%{$term}%")->orWhere('destination', 'like', "%{$term}%")
                ->orWhereHas('requester', fn ($q) => $q->where('name', 'like', "%{$term}%"))
                ->orWhereHas('vehicle', fn ($q) => $q->where('license_plate', 'like', "%{$term}%"))))
            ->latest()->latest('id')->paginateSimbu();
        $totals = VehicleRequest::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.kendaraan.requests.index', [
            'requests' => $requests,
            'counts' => collect(VehicleRequest::STATUS_LABELS)->map(fn ($label, $key) => (int) ($totals[$key] ?? 0)),
            'availableCount' => Vehicle::where('status', 'available')->count(),
        ]);
    }

    /** Detail permohonan beserta mobil dan pengemudi yang bisa dipakai pada jadwalnya. */
    public function show(VehicleRequest $vehicleRequest): View
    {
        $vehicleRequest->load(['requester', 'vehicle', 'documents', 'assignment.driver', 'assignment.vehicle', 'assignment.assigner']);
        $vehicles = $drivers = collect();
        if ($vehicleRequest->isAssignable()) {
            $schedule = new VehicleSchedule($vehicleRequest);
            $vehicles = Vehicle::where('status', '!=', 'retired')->orderBy('license_plate')->get()
                ->map(fn ($v) => ['id' => $v->id, 'label' => $v->displayName().' ('.($v->passenger_capacity ?? '?').' orang)', 'problem' => $schedule->vehicleProblem($v)])->sortBy(fn ($v) => $v['problem'] !== null);
            $drivers = User::with('driverLicense')->whereHas('roles', fn ($q) => $q->where('code', 'pengemudi'))->orderBy('name')->get()
                ->map(fn ($d) => ['id' => $d->id, 'label' => $d->name.($d->driverLicense ? '' : ' (SIM belum dicatat)'), 'problem' => $schedule->driverProblem($d)])->sortBy(fn ($d) => $d['problem'] !== null);
        }

        return view('admin.kendaraan.requests.show', ['item' => $vehicleRequest, 'vehicles' => $vehicles, 'drivers' => $drivers]);
    }

    /** Surat pernyataan tanggung jawab, atau berita acara penyerahan kembali setelah mobil kembali. */
    public function letter(VehicleRequest $vehicleRequest): View
    {
        $task = $vehicleRequest->assignment;
        abort_unless($task && in_array($vehicleRequest->status, ['assigned', 'completed'], true), 404);

        return view('shared.vehicle-letter', ['task' => $task, 'back' => route('admin.kendaraan.requests.show', $vehicleRequest)]);
    }

    /** Tetapkan atau ganti kendaraan dan pengemudi untuk permohonan yang sudah disetujui pejabat. */
    public function assign(Request $request, VehicleRequest $vehicleRequest): RedirectResponse
    {
        $data = $request->validate(['vehicle_id' => 'required|exists:vehicles,id', 'driver_user_id' => 'required|exists:users,id']);

        $error = DB::transaction(function () use ($request, $vehicleRequest, $data) {
            $vehicle = Vehicle::lockForUpdate()->findOrFail($data['vehicle_id']);
            $driver = User::lockForUpdate()->findOrFail($data['driver_user_id']);
            $vehicleRequest = VehicleRequest::lockForUpdate()->findOrFail($vehicleRequest->id);
            if (! $vehicleRequest->isAssignable()) {
                return $vehicleRequest->status === 'submitted' ? 'Permohonan harus disetujui pejabat dulu.' : 'Penugasan permohonan ini tidak bisa diubah lagi.';
            }
            if ($vehicleRequest->ends_at->isPast()) {
                return 'Jadwal perjalanan sudah lewat. Batalkan permohonan ini.';
            }
            $schedule = new VehicleSchedule($vehicleRequest);
            if ($problem = $schedule->vehicleProblem($vehicle)) {
                return "{$vehicle->license_plate}: {$problem}.";
            }
            if ($problem = $schedule->driverProblem($driver)) {
                return "{$driver->name}: {$problem}.";
            }

            $vehicleRequest->update(['vehicle_id' => $vehicle->id, 'status' => 'assigned']);
            VehicleAssignment::updateOrCreate(['vehicle_request_id' => $vehicleRequest->id], [
                'vehicle_id' => $vehicle->id,
                'driver_user_id' => $driver->id,
                'assigned_by_user_id' => $request->user()->id,
                'planned_start_at' => $vehicleRequest->starts_at,
                'planned_end_at' => $vehicleRequest->ends_at,
                'decline_reason' => null,
                'status' => 'assigned',
            ]);
            ActivityLogger::log('vehicle.assignment.created', $vehicleRequest, "{$vehicle->license_plate} dengan pengemudi {$driver->name}");

            return null;
        });

        return $error ? back()->withInput()->with('error', $error) : back()->with('success', 'Ditugaskan ke pengemudi.');
    }

    public function cancel(Request $request, VehicleRequest $vehicleRequest): RedirectResponse
    {
        $data = $request->validate(['rejection_reason' => 'required|string|max:500']);

        $cancelled = DB::transaction(function () use ($request, $vehicleRequest, $data) {
            $vehicleRequest = VehicleRequest::lockForUpdate()->findOrFail($vehicleRequest->id);
            if (! $vehicleRequest->isAssignable()) {
                return false;
            }
            $vehicleRequest->assignment?->update(['status' => 'cancelled']);
            $vehicleRequest->status = 'approved';

            return RequestApproval::cancel($vehicleRequest, $request->user(), $data['rejection_reason']);
        });

        return $cancelled
            ? back()->with('success', 'Permohonan dibatalkan.')
            : back()->with('error', 'Hanya permohonan yang sudah disetujui dan belum berangkat yang bisa dibatalkan.');
    }
}
