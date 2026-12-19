<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\CashRequest;
use App\Support\ActivityLogger;
use App\Support\RequestDocuments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CashRequestController extends Controller
{
    public function index(Request $request): View
    {
        $mine = fn () => CashRequest::where('requester_user_id', $request->user()->id);
        $status = $request->query('status');

        return view('pegawai.cash-requests.index', [
            'requests' => $mine()->with(['documents', 'approver', 'travel'])
                ->when(is_string($status) && isset(CashRequest::STATUS_LABELS[$status]), fn ($q) => $q->where('status', $status))
                ->searchSimbu(['request_number', 'purpose', 'basis'])->latest()->latest('id')->paginateSimbu(),
            'counts' => $mine()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        RequestDocuments::validate($request);
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(CashRequest::KIND_LABELS))],
            'purpose' => 'required|string|max:300',
            'basis' => 'required|string|max:200',
            'amount' => 'required|numeric|min:1|max:9999999999',
            'needed_on' => 'nullable|exclude_if:kind,reimburse|required_if:kind,advance|date|after_or_equal:today',
            'documents' => 'required',
        ], [
            'documents.required' => 'Lampirkan surat tugas, undangan, atau nota sebagai dasar pengajuan.',
            'needed_on.required_if' => 'Isi tanggal uang dibutuhkan.',
        ]);
        unset($data['documents']);

        DB::transaction(function () use ($request, $data) {
            $cash = CashRequest::create($data + [
                'request_number' => CashRequest::nextNumber(), 'requester_user_id' => $request->user()->id, 'status' => 'submitted',
            ]);
            RequestDocuments::store($cash, $request);
            ActivityLogger::log('cash.request.submitted', $cash, $cash->request_number.' diajukan');
        });

        return redirect()->route('pegawai.cash-requests.index')->with('success', 'Pengajuan uang terkirim ke Kepala Bagian.');
    }

    /** Pertanggungjawaban panjar: jumlah terpakai beserta bukti pengeluarannya. */
    public function report(Request $request, CashRequest $cashRequest): RedirectResponse
    {
        abort_unless((int) $cashRequest->requester_user_id === (int) $request->user()->id && ! $cashRequest->official_travel_request_id, 403);
        RequestDocuments::validate($request);
        $data = $request->validate([
            'used_amount' => 'required|numeric|min:0|max:9999999999',
            'report_notes' => 'nullable|string|max:300',
            'documents' => [Rule::requiredIf((float) $request->input('used_amount') > 0)],
        ], ['documents.required' => 'Lampirkan nota atau kuitansi pengeluaran.']);
        unset($data['documents']);

        $saved = DB::transaction(function () use ($request, $cashRequest, $data) {
            $cash = CashRequest::lockForUpdate()->findOrFail($cashRequest->id);
            if ($cash->status !== 'paid') {
                return false;
            }
            $cash->update($data + ['status' => 'reported', 'reported_at' => now(), 'rejection_reason' => null]);
            RequestDocuments::store($cash, $request);
            ActivityLogger::log('cash.request.reported', $cash, 'LPJ '.$cash->request_number.'. '.$cash->differenceLabel());

            return true;
        });

        return $saved ? back()->with('success', 'LPJ terkirim ke bendahara.') : back()->with('error', 'LPJ hanya untuk uang panjar yang sudah dibayar.');
    }
}
