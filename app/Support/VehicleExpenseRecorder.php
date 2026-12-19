<?php

namespace App\Support;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\VehicleExpense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Mencatat biaya kendaraan beserta bukti pengeluarannya, baik dari pengemudi maupun admin. */
class VehicleExpenseRecorder
{
    /**
     * @param  list<string>  $types
     * @return array<string, mixed>
     */
    public static function validate(Request $request, array $types): array
    {
        RequestDocuments::validate($request);
        $fuel = $request->input('type') === 'fuel';
        $data = $request->validate([
            'type' => ['required', Rule::in($types)],
            'spent_on' => 'required|date|before_or_equal:today',
            'cost' => 'required|numeric|min:1|max:9999999999',
            'vendor' => 'required|string|max:150',
            'receipt_number' => 'nullable|string|max:100',
            'odometer' => [$fuel ? 'required' : 'nullable', 'numeric', 'min:0', 'max:9999999'],
            'fuel_type' => [$fuel ? 'required' : 'exclude', Rule::in(VehicleExpense::FUEL_TYPES)],
            'liters' => [$fuel ? 'required' : 'exclude', 'numeric', 'min:0.1', 'max:1000'],
            'description' => [$fuel ? 'nullable' : 'required', 'string', 'max:300'],
            'materials' => 'nullable|string|max:300',
            'no_receipt_reason' => [$request->hasFile('documents') ? 'exclude' : 'required', 'string', 'max:300'],
        ], ['no_receipt_reason.required' => 'Unggah struk atau nota. Bila tidak ada, isi pernyataan alasannya.']);
        $data['description'] = ($data['description'] ?? null) ?: $data['fuel_type'] ?? '-';

        return $data;
    }

    /** @param  array<string, mixed>  $data */
    public static function store(Request $request, array $data, Vehicle $vehicle, ?VehicleAssignment $task, bool $verified): VehicleExpense
    {
        return DB::transaction(function () use ($request, $data, $vehicle, $task, $verified) {
            $vehicle = Vehicle::lockForUpdate()->findOrFail($vehicle->id);
            if ($data['type'] === 'fuel' && in_array($vehicle->status, ['maintenance', 'retired'], true)) {
                throw ValidationException::withMessages(['type' => 'BBM hanya untuk kendaraan layak jalan. Status kendaraan ini '.$vehicle->statusLabel().'.']);
            }
            if (! empty($data['receipt_number']) && VehicleExpense::where('receipt_number', $data['receipt_number'])->where('vendor', $data['vendor'])
                ->whereDate('spent_on', $data['spent_on'])->where('status', '!=', 'rejected')->exists()) {
                throw ValidationException::withMessages(['receipt_number' => 'Nomor struk ini sudah pernah dicatat.']);
            }
            $expense = $vehicle->expenses()->create($data + [
                'vehicle_assignment_id' => $task?->id, 'recorded_by_user_id' => $request->user()->id, 'status' => 'submitted',
            ]);
            RequestDocuments::store($expense, $request, 'vehicle-expenses');
            ActivityLogger::log('vehicle.expense.recorded', $expense, VehicleExpense::TYPE_LABELS[$data['type']].' '.$vehicle->license_plate.': '.VehicleExpense::rupiah($data['cost']));
            if ($verified) {
                self::verify($expense, $request->user());
            }

            return $expense;
        });
    }

    public static function verify(VehicleExpense $expense, User $user): void
    {
        $expense->update(['status' => 'verified', 'verified_by_user_id' => $user->id, 'verified_at' => now(), 'rejection_reason' => null]);
        $expense->vehicle->raiseOdometer($expense->odometer);
        ActivityLogger::log('vehicle.expense.verified', $expense, 'Bukti biaya diverifikasi');
    }
}
