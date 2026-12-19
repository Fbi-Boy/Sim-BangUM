<?php

namespace App\Http\Controllers\Admin\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\VehicleExpense;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Pembayaran biaya kendaraan yang sudah disetujui pejabat. */
class VehiclePaymentController extends Controller
{
    public function index(Request $request): View
    {
        $labels = Arr::only(VehicleExpense::STATUS_LABELS, ['approved', 'paid']);
        $status = $request->query('status');
        $term = trim((string) $request->query('q'));
        $totals = VehicleExpense::whereIn('status', array_keys($labels))->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.keuangan.vehicle-payments.index', [
            'labels' => $labels,
            'counts' => collect($labels)->map(fn ($label, $key) => (int) ($totals[$key] ?? 0)),
            'expenses' => VehicleExpense::with(['vehicle', 'recorder', 'approver', 'documents'])
                ->whereIn('status', isset($labels[$status]) ? [$status] : array_keys($labels))
                ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('receipt_number', 'like', "%{$term}%")->orWhere('vendor', 'like', "%{$term}%")
                    ->orWhereHas('vehicle', fn ($q) => $q->where('license_plate', 'like', "%{$term}%"))
                    ->orWhereHas('recorder', fn ($q) => $q->where('name', 'like', "%{$term}%"))))
                ->latest()->latest('id')->paginateSimbu(),
        ]);
    }

    public function pay(Request $request, VehicleExpense $expense): RedirectResponse
    {
        $data = $request->validate([
            'paid_on' => 'required|date|before_or_equal:today|after_or_equal:'.$expense->spent_on->toDateString(),
            'payment_reference' => 'required|string|max:100',
        ]);

        $error = DB::transaction(function () use ($request, $expense, $data) {
            $expense = VehicleExpense::lockForUpdate()->findOrFail($expense->id);
            if ($expense->status !== 'approved') {
                return 'Pembayaran hanya untuk biaya yang sudah disetujui dan belum dibayar.';
            }
            if (in_array((int) $request->user()->id, [(int) $expense->recorded_by_user_id, (int) $expense->verified_by_user_id, (int) $expense->approved_by], true)) {
                return 'Pencatat, pemeriksa, dan penyetuju tidak boleh memproses pembayarannya sendiri.';
            }
            $expense->update($data + ['status' => 'paid', 'paid_by_user_id' => $request->user()->id]);
            ActivityLogger::log('vehicle.expense.paid', $expense, 'Dibayar dengan bukti '.$data['payment_reference']);

            return null;
        });

        return $error ? back()->with('error', $error) : back()->with('success', 'Pembayaran dicatat.');
    }
}
