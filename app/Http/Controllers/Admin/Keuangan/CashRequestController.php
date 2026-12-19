<?php

namespace App\Http\Controllers\Admin\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\CashRequest;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CashRequestController extends Controller
{
    /** Bendahara hanya melihat pengajuan yang sudah disetujui Kepala Bagian. */
    private const LABELS = ['approved' => 'Perlu Dibayar', 'reported' => 'LPJ Perlu Diperiksa', 'paid' => 'Belum Ada LPJ', 'settled' => 'Selesai'];

    public function index(Request $request): View
    {
        $status = $request->query('status');
        $term = trim((string) $request->query('q'));
        $totals = CashRequest::whereIn('status', array_keys(self::LABELS))->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.keuangan.cash-requests.index', [
            'labels' => self::LABELS,
            'counts' => collect(self::LABELS)->map(fn ($label, $key) => (int) ($totals[$key] ?? 0)),
            'requests' => CashRequest::with(['requester', 'approver', 'documents', 'travel.documents'])
                ->whereIn('status', isset(self::LABELS[$status]) ? [$status] : array_keys(self::LABELS))
                ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('request_number', 'like', "%{$term}%")->orWhere('purpose', 'like', "%{$term}%")
                    ->orWhereHas('requester', fn ($q) => $q->where('name', 'like', "%{$term}%"))))
                ->latest()->latest('id')->paginateSimbu(),
        ]);
    }

    public function pay(Request $request, CashRequest $cashRequest): RedirectResponse
    {
        $data = $request->validate(['paid_on' => 'required|date|before_or_equal:today|after_or_equal:'.($cashRequest->approved_at ?? today())->toDateString(), 'payment_reference' => 'required|string|max:100']);

        return $this->process($request, $cashRequest, 'approved', function (CashRequest $cash) use ($request, $data) {
            $done = $cash->kind === 'reimburse';
            $cash->update($data + ['paid_by_user_id' => $request->user()->id] + ($done
                ? ['status' => 'settled', 'used_amount' => $cash->amount, 'settled_on' => $data['paid_on'], 'settled_by_user_id' => $request->user()->id]
                : ['status' => 'paid']));
            ActivityLogger::log('cash.request.paid', $cash, $cash->request_number.' dibayar dengan bukti '.$data['payment_reference']);

            return 'Pembayaran dicatat.';
        });
    }

    /** Bendahara menerima LPJ, atau mengembalikannya untuk diperbaiki. */
    public function settle(Request $request, CashRequest $cashRequest): RedirectResponse
    {
        $data = $request->validate([
            'decision' => 'required|in:accept,return',
            'settlement_reference' => ['nullable', 'string', 'max:100', $request->input('decision') === 'accept' && $cashRequest->difference() != 0 ? 'required' : 'nullable'],
            'rejection_reason' => 'nullable|required_if:decision,return|string|max:300',
        ], ['settlement_reference.required' => 'Isi nomor bukti setor sisa atau bukti kurang bayar.']);

        return $this->process($request, $cashRequest, 'reported', function (CashRequest $cash) use ($request, $data) {
            if ($data['decision'] === 'return') {
                $cash->update(['status' => 'paid', 'rejection_reason' => $data['rejection_reason']]);
                $this->syncTravel($cash, 'approved');
                ActivityLogger::log('cash.request.report_returned', $cash, $data['rejection_reason']);

                return 'LPJ dikembalikan ke pengaju.';
            }
            $cash->update(['status' => 'settled', 'settled_on' => today(), 'settled_by_user_id' => $request->user()->id, 'settlement_reference' => $data['settlement_reference'] ?? null]);
            $this->syncTravel($cash, 'completed');
            ActivityLogger::log('cash.request.settled', $cash, $cash->differenceLabel());

            return 'LPJ diterima, pengajuan selesai.';
        });
    }

    /** Perjalanan dinas ikut selesai, atau kembali menunggu LPJ, sesuai hasil pemeriksaan. */
    private function syncTravel(CashRequest $cash, string $status): void
    {
        if ($cash->travel?->status === 'reported') {
            $cash->travel->update(['status' => $status]);
        }
    }

    /** @param  callable(CashRequest): string  $action */
    private function process(Request $request, CashRequest $cashRequest, string $status, callable $action): RedirectResponse
    {
        return DB::transaction(function () use ($request, $cashRequest, $status, $action) {
            $cash = CashRequest::lockForUpdate()->findOrFail($cashRequest->id);
            if ($cash->status !== $status) {
                return back()->with('error', 'Pengajuan ini sudah diproses atau belum sampai tahap ini.');
            }
            if (in_array((int) $request->user()->id, [(int) $cash->requester_user_id, (int) $cash->approved_by], true)) {
                return back()->with('error', 'Pengaju dan penyetuju tidak boleh memproses pembayarannya sendiri.');
            }

            return back()->with('success', $action($cash));
        });
    }
}
