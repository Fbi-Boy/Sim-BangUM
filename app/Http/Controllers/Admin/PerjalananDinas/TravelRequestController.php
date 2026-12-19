<?php

namespace App\Http\Controllers\Admin\PerjalananDinas;

use App\Http\Controllers\Controller;
use App\Models\OfficialTravelParticipant;
use App\Models\OfficialTravelRequest;
use App\Support\ActivityLogger;
use App\Support\TravelCost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TravelRequestController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q'));

        return view('admin.perjalanan-dinas.requests.index', [
            'requests' => OfficialTravelRequest::with(['requester', 'participants'])->withStatus($request->query('status'))
                ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('request_number', 'like', "%{$term}%")->orWhere('destination', 'like', "%{$term}%")->orWhere('assignment_number', 'like', "%{$term}%")
                    ->orWhereHas('participants', fn ($q) => $q->where('participant_name', 'like', "%{$term}%"))))
                ->latest()->latest('id')->paginateSimbu(),
            'counts' => collect(OfficialTravelRequest::FILTER_LABELS)->map(fn ($label, $key) => OfficialTravelRequest::withStatus($key)->count()),
        ]);
    }

    public function show(OfficialTravelRequest $travelRequest): View
    {
        $travelRequest->load(['requester', 'approver', 'verifier', 'participants.user', 'documents', 'cash.documents']);
        $canVerify = $this->canVerify($travelRequest);

        return view('admin.perjalanan-dinas.requests.show', [
            'travel' => $travelRequest,
            'canVerify' => $canVerify,
            'rates' => $canVerify ? collect(config('travel.tiers'))->map(fn ($tier, $key) => TravelCost::rates($travelRequest, $key)) : collect(),
            'known' => $canVerify ? $this->knownData($travelRequest) : collect(),
        ]);
    }

    /** Admin melengkapi data peserta dan rincian biaya, lalu meneruskannya ke Kepala Bagian. */
    public function verify(Request $request, OfficialTravelRequest $travelRequest): RedirectResponse
    {
        $request->validate([
            'people' => 'required|array',
            'people.*.position' => 'required|string|max:150',
            'people.*.employee_number' => 'nullable|string|max:30',
            'people.*.tier' => ['required', Rule::in(array_keys(config('travel.tiers')))],
            'people.*.lodging_mode' => ['required', Rule::in(array_keys(TravelCost::LODGING_LABELS))],
            'people.*.transport' => 'nullable|numeric|min:0|max:9999999999',
        ], ['people.*.position.required' => 'Isi jabatan semua peserta.', 'people.*.tier.required' => 'Pilih tingkat biaya semua peserta.']);

        $saved = DB::transaction(function () use ($request, $travelRequest) {
            $travel = OfficialTravelRequest::with('participants')->lockForUpdate()->findOrFail($travelRequest->id);
            if (! $this->canVerify($travel)) {
                return false;
            }
            foreach ($travel->participants as $person) {
                $input = $request->input("people.{$person->id}");
                abort_unless($input, 422);
                $mode = $travel->nights() && $travel->scope !== 'local' ? $input['lodging_mode'] : 'none';
                $person->update(['position' => $input['position'], 'employee_number' => $input['employee_number'] ?? null, 'tier' => $input['tier'], 'lodging_mode' => $mode]
                    + TravelCost::plan($travel, $input['tier'], $mode, (float) ($input['transport'] ?? 0)));
            }
            $travel->update(['status' => 'verified', 'verified_by_user_id' => $request->user()->id, 'verified_at' => now()]);
            ActivityLogger::log('travel.verified', $travel, $travel->request_number.' diteruskan ke Kepala Bagian');

            return true;
        });

        return $saved ? back()->with('success', 'Rincian biaya disimpan dan diteruskan ke Kepala Bagian.') : back()->with('error', 'Pengajuan ini tidak bisa diperiksa. Muat ulang halaman.');
    }

    /** Kembalikan ke pemohon untuk diperbaiki. */
    public function return(Request $request, OfficialTravelRequest $travelRequest): RedirectResponse
    {
        $data = $request->validate(['rejection_reason' => 'required|string|max:300']);
        $returned = DB::transaction(function () use ($travelRequest, $data) {
            $travel = OfficialTravelRequest::lockForUpdate()->findOrFail($travelRequest->id);
            if (! in_array($travel->status, ['submitted', 'verified'], true)) {
                return false;
            }
            $travel->update(['status' => 'rejected', 'rejection_reason' => $data['rejection_reason']]);
            ActivityLogger::log('travel.returned', $travel, $data['rejection_reason']);

            return true;
        });

        return $returned ? back()->with('success', 'Pengajuan dikembalikan ke pemohon.') : back()->with('error', 'Pengajuan ini sudah diputuskan.');
    }

    private function canVerify(OfficialTravelRequest $travel): bool
    {
        return in_array($travel->status, ['submitted', 'verified'], true) && $travel->province && ! $travel->isTooLate();
    }

    /** Jabatan, NIP, dan tingkat biaya dari perjalanan terakhir tiap pegawai, supaya tidak diketik ulang. */
    private function knownData(OfficialTravelRequest $travel)
    {
        return OfficialTravelParticipant::whereIn('user_id', $travel->participants->pluck('user_id')->filter())->whereNotNull('tier')->orderBy('id')->get()->keyBy('user_id');
    }
}
