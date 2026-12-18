<?php

namespace App\Http\Controllers\Admin\Kendaraan;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\VehicleRequest;
use App\Support\ActivityLogger;
use App\Support\RequestApproval;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VehicleController extends Controller
{
    public function index()
    {
        $vehicles = Vehicle::latest()->latest('id')->paginateSimbu();  // ⬅️ GANTI

        return view('admin.kendaraan.vehicles.index', compact('vehicles'));
    }

    public function create()
    {
        return view('admin.kendaraan.vehicles.create');
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'license_plate' => 'required|string|max:20|unique:vehicles,license_plate',
            'make' => 'nullable|string|max:80',
            'model' => 'nullable|string|max:100',
            'manufacture_year' => 'nullable|integer|min:1900|max:2100',
            'passenger_capacity' => 'nullable|integer|min:1|max:100',
        ]);
        $d['status'] = 'available';
        Vehicle::create($d);

        return redirect()->route('admin.kendaraan.vehicles.index')
            ->with('success', 'Kendaraan ditambahkan.');
    }

    public function show(Vehicle $vehicle)
    {
        return redirect()->route('admin.kendaraan.vehicles.index');
    }

    public function requests()
    {
        $requests = VehicleRequest::with(['vehicle', 'requester', 'documents'])
            ->latest()->latest('id')
            ->paginateSimbu();  // ⬅️ GANTI

        $drivers = User::whereHas('roles', fn ($q) => $q->where('code', 'pengemudi'))
            ->orderBy('name')
            ->get();

        return view('admin.kendaraan.requests.index', compact('requests', 'drivers'));
    }

    /** Tetapkan kendaraan dan pengemudi untuk permohonan yang sudah disetujui pejabat. */
    public function approveRequest(Request $request, VehicleRequest $vehicleRequest)
    {
        $data = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'driver_user_id' => 'required|exists:users,id',
        ]);
        if ($vehicleRequest->status !== 'approved') {
            return back()->with('error', 'Permohonan harus disetujui pejabat dulu.');
        }

        $vehicle = Vehicle::findOrFail($data['vehicle_id']);
        if ($vehicle->status !== 'available') {
            return back()->with('error', 'Kendaraan tidak tersedia.');
        }
        if ($vehicle->passenger_capacity && $vehicleRequest->passenger_count > $vehicle->passenger_capacity) {
            return back()->with('error', "Kapasitas {$vehicle->license_plate} hanya {$vehicle->passenger_capacity} orang.");
        }
        if (! User::findOrFail($data['driver_user_id'])->hasRole('pengemudi')) {
            return back()->with('error', 'Pengemudi tidak valid.');
        }
        $conflict = VehicleAssignment::where('vehicle_request_id', '!=', $vehicleRequest->id)
            ->where('status', '!=', 'returned')
            ->whereHas('request', fn ($q) => $q->where('status', 'assigned'))
            ->where(fn ($q) => $q->where('vehicle_id', $vehicle->id)->orWhere('driver_user_id', $data['driver_user_id']))
            ->where('planned_start_at', '<', $vehicleRequest->ends_at)
            ->where('planned_end_at', '>', $vehicleRequest->starts_at)
            ->first();
        if ($conflict) {
            return back()->with('error', ((int) $conflict->vehicle_id === (int) $vehicle->id ? 'Kendaraan' : 'Pengemudi').' sudah punya tugas lain pada jadwal itu.');
        }

        DB::transaction(function () use ($vehicleRequest, $vehicle, $data) {
            $vehicleRequest->update(['vehicle_id' => $vehicle->id, 'status' => 'assigned']);
            VehicleAssignment::updateOrCreate(['vehicle_request_id' => $vehicleRequest->id], [
                'vehicle_id' => $vehicle->id,
                'driver_user_id' => $data['driver_user_id'],
                'assigned_by_user_id' => auth()->id(),
                'planned_start_at' => $vehicleRequest->starts_at,
                'planned_end_at' => $vehicleRequest->ends_at,
                'status' => 'assigned',
            ]);
            ActivityLogger::log('vehicle.assignment.created', $vehicleRequest, 'Kendaraan & driver ditetapkan');
        });

        return back()->with('success', 'Ditugaskan ke pengemudi.');
    }

    public function rejectRequest(Request $request, VehicleRequest $vehicleRequest)
    {
        $data = $request->validate(['rejection_reason' => 'required|string|max:500']);

        return RequestApproval::cancel($vehicleRequest, $request->user(), $data['rejection_reason'])
            ? back()->with('success', 'Permohonan dibatalkan.')
            : back()->with('error', 'Hanya permohonan yang sudah disetujui yang bisa dibatalkan.');
    }
}
