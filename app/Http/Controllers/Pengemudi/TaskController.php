<?php

namespace App\Http\Controllers\Pengemudi;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\VehicleUsageLog;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $mine = fn () => VehicleAssignment::where('driver_user_id', auth()->id())->released();
        $status = $request->query('status');

        return view('pengemudi.tasks.index', [
            'tasks' => $mine()->with(['vehicle', 'request', 'assigner'])
                ->when(is_string($status) && isset(VehicleAssignment::STATUS_LABELS[$status]), fn ($q) => $q->where('status', $status))
                ->searchSimbu(['request.destination', 'request.purpose', 'vehicle.license_plate'])
                ->latest()->latest('id')->paginateSimbu(),
            'counts' => $mine()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(VehicleAssignment $task)
    {
        if ($task->driver_user_id !== auth()->id()) {
            abort(403);
        }
        $task->load(['vehicle', 'request', 'assigner', 'logs.recorder']);

        return view('pengemudi.tasks.show', compact('task'));
    }

    public function letter(Request $r, VehicleAssignment $task): View
    {
        abort_unless($task->driver_user_id === $r->user()->id, 403);
        abort_unless(in_array($task->request?->status, ['assigned', 'completed'], true), 404);

        return view('shared.vehicle-letter', ['task' => $task, 'back' => route('pengemudi.tasks.show', $task)]);
    }

    public function confirm(VehicleAssignment $task)
    {
        if ($task->driver_user_id !== auth()->id()) {
            abort(403);
        }
        if ($task->status !== 'assigned') {
            return back()->with('error', 'Status tidak valid.');
        }
        if ($task->request?->status !== 'assigned') {
            return back()->with('error', 'Permohonan kendaraan ini belum disetujui pejabat dan ditugaskan admin.');
        }
        $task->update(['status' => 'confirmed']);
        ActivityLogger::log('driver.assignment.confirmed', $task, 'Pengemudi konfirmasi');

        return back()->with('success', 'Penugasan dikonfirmasi.');
    }

    /** Pengemudi berhalangan: permohonan kembali ke admin kendaraan untuk ditugaskan ulang. */
    public function decline(Request $r, VehicleAssignment $task): RedirectResponse
    {
        abort_unless($task->driver_user_id === $r->user()->id, 403);
        $data = $r->validate(['decline_reason' => 'required|string|max:300']);
        if (! in_array($task->status, ['assigned', 'confirmed'], true) || $task->request?->status !== 'assigned') {
            return back()->with('error', 'Tugas ini tidak bisa ditolak lagi.');
        }
        DB::transaction(function () use ($task, $data) {
            $task->update(['status' => 'declined', 'decline_reason' => $data['decline_reason']]);
            $task->request->update(['status' => 'approved', 'vehicle_id' => null]);
            ActivityLogger::log('driver.assignment.declined', $task, $data['decline_reason']);
        });

        return redirect()->route('pengemudi.tasks.index')->with('success', 'Tugas dikembalikan ke admin kendaraan.');
    }

    public function depart(Request $r, VehicleAssignment $task): RedirectResponse
    {
        abort_unless($task->driver_user_id === $r->user()->id, 403);
        $data = $r->validate(['odometer_start' => 'required|numeric|max:9999999|min:'.$task->vehicle->odometer], [
            'odometer_start.min' => 'Km awal tidak boleh lebih kecil dari catatan terakhir mobil ('.Vehicle::km($task->vehicle->odometer).').',
        ]);

        $error = DB::transaction(function () use ($r, $task, $data) {
            $vehicle = Vehicle::lockForUpdate()->findOrFail($task->vehicle_id);
            $task = VehicleAssignment::lockForUpdate()->findOrFail($task->id);
            if ($task->status !== 'confirmed' || $task->request?->status !== 'assigned') {
                return 'Konfirmasi dulu.';
            }
            if (now()->lt($task->planned_start_at->copy()->startOfDay())) {
                return 'Belum hari keberangkatan ('.$task->planned_start_at->format('d/m/Y').').';
            }
            if ($task->planned_end_at->isPast()) {
                return 'Jadwal perjalanan sudah lewat. Hubungi admin kendaraan.';
            }
            if ($vehicle->status !== 'available') {
                return "Mobil belum bisa dipakai, statusnya {$vehicle->statusLabel()}. Hubungi admin kendaraan.";
            }
            if (VehicleAssignment::where('driver_user_id', $r->user()->id)->where('status', 'departed')->exists()) {
                return 'Selesaikan dulu perjalanan Anda yang masih berjalan.';
            }
            $task->update(['status' => 'departed', 'actual_start_at' => now(), 'odometer_start' => $data['odometer_start']]);
            VehicleUsageLog::create(['vehicle_assignment_id' => $task->id, 'recorded_by_user_id' => $r->user()->id, 'event_type' => 'departure', 'happened_at' => now(), 'odometer' => $data['odometer_start']]);
            $vehicle->update(['status' => 'in_use', 'odometer' => $data['odometer_start']]);
            ActivityLogger::log('driver.assignment.departed', $task, 'Km awal: '.$data['odometer_start']);

            return null;
        });

        return $error ? back()->with('error', $error) : back()->with('success', 'Perjalanan dimulai.');
    }

    /** Mobil yang kembali dengan masalah masuk perawatan, jadi tidak langsung bisa dipakai lagi. */
    public function returnTrip(Request $r, VehicleAssignment $task): RedirectResponse
    {
        abort_unless($task->driver_user_id === $r->user()->id, 403);
        $data = $r->validate([
            'odometer_end' => 'required|numeric|max:9999999|min:'.($task->odometer_start ?? 0),
            'return_condition' => 'required|in:good,needs_repair',
            'return_notes' => 'nullable|required_if:return_condition,needs_repair|string|max:1000',
        ], ['return_notes.required_if' => 'Jelaskan masalah mobilnya.']);

        $error = DB::transaction(function () use ($r, $task, $data) {
            $vehicle = Vehicle::lockForUpdate()->findOrFail($task->vehicle_id);
            $task = VehicleAssignment::lockForUpdate()->findOrFail($task->id);
            if ($task->status !== 'departed') {
                return 'Belum berangkat.';
            }
            $task->update(['status' => 'returned', 'actual_end_at' => now()] + $data);
            VehicleUsageLog::create(['vehicle_assignment_id' => $task->id, 'recorded_by_user_id' => $r->user()->id, 'event_type' => 'return', 'happened_at' => now(), 'odometer' => $data['odometer_end'], 'note' => $data['return_notes'] ?? null]);
            $vehicle->raiseOdometer($data['odometer_end']);
            $vehicle->update(['status' => $data['return_condition'] === 'good' ? 'available' : 'maintenance']);
            $task->request?->update(['status' => 'completed']);
            ActivityLogger::log('driver.assignment.returned', $task, 'Km akhir: '.$data['odometer_end']);

            return null;
        });

        return $error ? back()->with('error', $error) : back()->with('success', 'Perjalanan selesai.');
    }
}
