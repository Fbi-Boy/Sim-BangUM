<?php

namespace App\Http\Controllers\Pengemudi;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\VehicleAssignment;
use App\Models\VehicleExpense;
use App\Support\VehicleExpenseRecorder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $mine = fn () => VehicleExpense::where('recorded_by_user_id', $request->user()->id)->whereNotNull('vehicle_assignment_id');
        $status = $request->query('status');

        return view('pengemudi.expenses.index', [
            'expenses' => $mine()->with(['vehicle', 'assignment.request', 'approver', 'documents'])
                ->when(is_string($status) && isset(VehicleExpense::STATUS_LABELS[$status]), fn ($q) => $q->where('status', $status))
                ->searchSimbu(['vendor', 'receipt_number', 'vehicle.license_plate', 'assignment.request.destination'])
                ->latest()->latest('id')->paginateSimbu(),
            'counts' => $mine()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'trips' => $this->trips($request),
        ]);
    }

    /** Bukti dikirim untuk diverifikasi admin kendaraan. Hanya untuk perjalanan yang dijalani pengemudi ini. */
    public function store(Request $request): RedirectResponse
    {
        $request->validate(['vehicle_assignment_id' => 'required|integer']);
        $task = $this->trips($request)->find($request->integer('vehicle_assignment_id'));
        if (! $task) {
            throw ValidationException::withMessages(['vehicle_assignment_id' => 'Pilih perjalanan Anda yang sedang atau baru selesai berjalan.']);
        }
        $data = VehicleExpenseRecorder::validate($request, VehicleExpense::DRIVER_TYPES);
        if ($data['spent_on'] < $task->actual_start_at->toDateString() || ($task->actual_end_at && $data['spent_on'] > $task->actual_end_at->toDateString())) {
            throw ValidationException::withMessages(['spent_on' => 'Tanggal bukti harus dalam masa perjalanan.']);
        }
        if (isset($data['odometer']) && ($data['odometer'] < $task->odometer_start || ($task->odometer_end !== null && $data['odometer'] > $task->odometer_end))) {
            throw ValidationException::withMessages(['odometer' => 'Km harus di antara km awal dan km akhir perjalanan.']);
        }
        VehicleExpenseRecorder::store($request, $data, $task->vehicle, $task, false);

        return redirect()->route('pengemudi.expenses.index')->with('success', 'Bukti terkirim ke admin kendaraan.');
    }

    public function download(Request $request, VehicleExpense $expense, Document $document): StreamedResponse
    {
        abort_unless((int) $expense->recorded_by_user_id === (int) $request->user()->id, 403);
        abort_unless($expense->documents()->whereKey($document->id)->exists(), 404);

        return Storage::disk($document->disk)->download($document->path, $document->original_filename);
    }

    /** @return Collection<int, VehicleAssignment> */
    private function trips(Request $request): Collection
    {
        return VehicleAssignment::with(['vehicle', 'request'])->where('driver_user_id', $request->user()->id)
            ->where(fn ($q) => $q->where('status', 'departed')->orWhere(fn ($q) => $q->where('status', 'returned')->where('actual_end_at', '>=', now()->subDays(30))))
            ->latest('actual_start_at')->get();
    }
}
