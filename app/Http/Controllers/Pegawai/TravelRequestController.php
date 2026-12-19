<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\OfficialTravelParticipant;
use App\Models\OfficialTravelRequest;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\RequestDocuments;
use App\Support\TravelCost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TravelRequestController extends Controller
{
    public function index(Request $request): View
    {
        $mine = fn () => OfficialTravelRequest::involving($request->user());

        return view('pegawai.travel-requests.index', [
            'requests' => $mine()->with(['participants', 'requester', 'documents'])->withStatus($request->string('status')->toString())
                ->searchSimbu(['request_number', 'destination', 'purpose', 'participants.participant_name'])->latest()->latest('id')->paginateSimbu(),
            'counts' => collect(OfficialTravelRequest::FILTER_LABELS)->map(fn ($label, $status) => $mine()->withStatus($status)->count()),
        ]);
    }

    public function create(): View
    {
        return $this->form(new OfficialTravelRequest);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($request, $data) {
            $number = OfficialTravelRequest::whereYear('created_at', now()->year)->lockForUpdate()->count() + 1;
            $travel = OfficialTravelRequest::create($data + ['request_number' => sprintf('PD-%d-%04d', now()->year, $number), 'requester_user_id' => $request->user()->id, 'status' => 'submitted']);
            $this->saveParticipants($request, $travel);
            RequestDocuments::store($travel, $request);
            ActivityLogger::log('travel.submitted', $travel, $travel->request_number.' diajukan');
        });

        return redirect()->route('pegawai.travel-requests.index')->with('success', 'Pengajuan terkirim ke admin perjalanan dinas.');
    }

    public function show(Request $request, OfficialTravelRequest $travelRequest): View
    {
        abort_unless(RequestDocuments::isVisibleTo($travelRequest, $request->user()), 403);

        return view('pegawai.travel-requests.show', ['travel' => $travelRequest->load(['participants', 'requester', 'verifier', 'approver', 'documents', 'cash.documents'])]);
    }

    public function edit(Request $request, OfficialTravelRequest $travelRequest): View|RedirectResponse
    {
        $this->authorizeOwner($request, $travelRequest);

        return $travelRequest->isEditable() ? $this->form($travelRequest->load('participants')) : redirect()->route('pegawai.travel-requests.show', $travelRequest)->with('error', 'Pengajuan ini sudah diproses.');
    }

    public function update(Request $request, OfficialTravelRequest $travelRequest): RedirectResponse
    {
        $this->authorizeOwner($request, $travelRequest);
        $data = $this->validated($request);
        $saved = DB::transaction(function () use ($request, $travelRequest, $data) {
            $travel = OfficialTravelRequest::lockForUpdate()->findOrFail($travelRequest->id);
            if (! $travel->isEditable()) {
                return false;
            }
            $travel->update($data + ['status' => 'submitted', 'rejection_reason' => null, 'verified_by_user_id' => null, 'verified_at' => null]);
            $this->saveParticipants($request, $travel);
            RequestDocuments::store($travel, $request);
            ActivityLogger::log('travel.updated', $travel, $travel->request_number.' diperbaiki dan diajukan ulang');

            return true;
        });

        return redirect()->route('pegawai.travel-requests.show', $travelRequest)->with($saved ? 'success' : 'error', $saved ? 'Perubahan disimpan dan diajukan ulang.' : 'Pengajuan ini sudah diproses.');
    }

    /** LPJ: uang harian lumpsum dihitung otomatis, transport dan hotel sesuai bukti (Perbup 61/2023 Pasal 11 ayat 8). */
    public function report(Request $request, OfficialTravelRequest $travelRequest): RedirectResponse
    {
        $this->authorizeOwner($request, $travelRequest);
        RequestDocuments::validate($request);
        $data = $request->validate([
            'actual_return_at' => 'required|date|after:'.$travelRequest->departure_at.'|before_or_equal:'.$travelRequest->return_at,
            'report_notes' => 'required|string|max:2000',
            'transport' => 'array', 'transport.*' => 'nullable|numeric|min:0|max:9999999999',
            'lodging' => 'array', 'lodging.*' => 'nullable|numeric|min:0|max:9999999999',
            'documents' => 'required',
        ], ['documents.required' => 'Lampirkan bukti perjalanan, foto kegiatan, dan bukti pengeluaran.', 'actual_return_at.before_or_equal' => 'Waktu kembali tidak boleh melewati surat tugas.']);

        $message = DB::transaction(function () use ($request, $travelRequest, $data) {
            $travel = OfficialTravelRequest::with('participants')->lockForUpdate()->findOrFail($travelRequest->id);
            if (! $travel->needsReport()) {
                return null;
            }
            $returned = Carbon::parse($data['actual_return_at']);
            $trip = $travel->replicate()->forceFill(['return_at' => $returned]);
            foreach ($travel->participants as $person) {
                $lodging = (float) ($data['lodging'][$person->id] ?? 0);
                $limit = $person->tier ? TravelCost::plan($trip, $person->tier, 'hotel', 0)['lodging_amount'] : 0;
                if ($person->lodging_mode === 'hotel' && $lodging > $limit) {
                    throw ValidationException::withMessages(["lodging.{$person->id}" => 'Hotel '.$person->participant_name.' melebihi batas Rp '.number_format($limit, 0, ',', '.').'.']);
                }
                $person->update(TravelCost::actual($travel, $person, $returned, (float) ($data['transport'][$person->id] ?? 0), $lodging));
            }
            $checked = $travel->sendSettlement($travel->total('used'), $data['report_notes']);
            $travel->update(['actual_return_at' => $returned, 'report_notes' => $data['report_notes'], 'reported_at' => now(), 'status' => $checked ? 'reported' : 'completed']);
            RequestDocuments::store($travel->cash()->first() ?? $travel, $request);
            ActivityLogger::log('travel.reported', $travel, 'LPJ '.$travel->request_number);

            return $checked ? 'LPJ terkirim ke bendahara.' : 'Laporan disimpan, perjalanan dinas selesai.';
        });

        return $message ? back()->with('success', $message) : back()->with('error', 'LPJ diisi setelah perjalanan yang disetujui selesai.');
    }

    /** Biaya batal yang bukan kesalahan pelaksana boleh dibebankan ke anggaran (Perbup 61/2023 Pasal 13). */
    public function cancel(Request $request, OfficialTravelRequest $travelRequest): RedirectResponse
    {
        $this->authorizeOwner($request, $travelRequest);
        RequestDocuments::validate($request);
        $data = $request->validate([
            'rejection_reason' => 'required|string|max:300',
            'cancellation_cost' => 'nullable|numeric|min:0|max:9999999999',
            'documents' => [Rule::requiredIf((float) $request->input('cancellation_cost') > 0)],
        ], ['documents.required' => 'Lampirkan bukti biaya pembatalan.']);

        $cancelled = DB::transaction(function () use ($request, $travelRequest, $data) {
            $travel = OfficialTravelRequest::with('cash')->lockForUpdate()->findOrFail($travelRequest->id);
            if (! $travel->isCancellable()) {
                return false;
            }
            if (in_array($travel->status, ['approved', 'cancelled'], true)) {
                $travel->sendSettlement((float) ($data['cancellation_cost'] ?? 0), 'Perjalanan batal: '.$data['rejection_reason']);
            }
            $travel->update(['status' => 'cancelled', 'rejection_reason' => $data['rejection_reason']]);
            RequestDocuments::store($travel->cash()->first() ?? $travel, $request);
            ActivityLogger::log('travel.cancelled', $travel, $data['rejection_reason']);

            return true;
        });

        return $cancelled ? back()->with('success', 'Perjalanan dinas dibatalkan.') : back()->with('error', 'Perjalanan ini tidak bisa dibatalkan lagi.');
    }

    /** Surat tugas, SPD atau form kehadiran, dan kuitansi. */
    public function print(Request $request, OfficialTravelRequest $travelRequest): View
    {
        abort_unless(RequestDocuments::isVisibleTo($travelRequest, $request->user()), 403);
        abort_unless($travelRequest->assignment_number, 404);

        return view('pegawai.travel-requests.print', ['travel' => $travelRequest->load(['participants', 'approver', 'cash'])]);
    }

    private function authorizeOwner(Request $request, OfficialTravelRequest $travel): void
    {
        abort_unless((int) $travel->requester_user_id === (int) $request->user()->id, 403);
    }

    private function form(OfficialTravelRequest $travel): View
    {
        return view('pegawai.travel-requests.form', [
            'provinces' => array_keys(config('travel.provinces')),
            'travel' => $travel,
            'people' => User::whereKeyNot($travel->requester_user_id ?? auth()->id())->whereHas('roles', fn ($q) => $q->whereNotIn('code', ['super_admin', 'auditor']))->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** Pemohon selalu ikut sebagai ketua rombongan. Jabatan dan tingkat biaya diisi admin saat memeriksa. */
    private function saveParticipants(Request $request, OfficialTravelRequest $travel): void
    {
        $travel->participants()->delete();
        $travel->participants()->create(['user_id' => $travel->requester_user_id, 'participant_name' => $travel->requester->name, 'participant_role' => 'leader']);
        foreach (User::whereKey($request->input('participant_ids', []))->whereKeyNot($travel->requester_user_id)->orderBy('name')->get() as $user) {
            $travel->participants()->create(['user_id' => $user->id, 'participant_name' => $user->name, 'participant_role' => 'participant']);
        }
        foreach ($this->guests($request) as $name) {
            $travel->participants()->create(['participant_name' => mb_substr($name, 0, 180), 'participant_role' => 'participant']);
        }
    }

    /** @return list<string> */
    private function guests(Request $request): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", (string) $request->input('guests')))));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        RequestDocuments::validate($request);
        $data = $request->validate([
            'purpose_type' => ['required', Rule::in(array_keys(OfficialTravelRequest::TYPE_LABELS))],
            'purpose' => 'required|string|max:1000',
            'basis' => 'required|string|max:200',
            'scope' => ['required', Rule::in(array_keys(OfficialTravelRequest::SCOPE_LABELS))],
            'province' => ['nullable', 'required_if:scope,outside', Rule::in(array_keys(config('travel.provinces')))],
            'destination' => 'required|string|max:255',
            'departure_at' => 'required|date|after:now',
            'return_at' => 'required|date|after:departure_at',
            'transport_mode' => ['required', Rule::in(array_keys(OfficialTravelRequest::TRANSPORT_LABELS))],
            'participant_ids' => 'array|max:30', 'participant_ids.*' => 'integer|exists:users,id',
            'guests' => 'nullable|string|max:2000',
        ], ['departure_at.after' => 'Waktu berangkat harus setelah sekarang, karena surat tugas terbit sebelum berangkat.', 'province.required_if' => 'Pilih provinsi tujuan.']);
        unset($data['participant_ids'], $data['guests']);
        if ($data['scope'] === 'local') {
            $data['province'] = config('travel.home_province');
        }

        $travelers = array_merge([$request->user()->id], $request->input('participant_ids', []));
        $clash = OfficialTravelParticipant::with('request')->whereIn('user_id', $travelers)
            ->whereHas('request', fn ($q) => $q->whereNotIn('status', ['rejected', 'cancelled'])->when($request->route('travel_request'), fn ($q, $own) => $q->whereKeyNot($own->id))
                ->where('departure_at', '<', $request->date('return_at'))->where('return_at', '>', $request->date('departure_at')))->first();
        if ($clash) {
            throw ValidationException::withMessages(['departure_at' => $clash->participant_name.' sudah punya perjalanan dinas '.$clash->request->request_number.' pada jadwal itu.']);
        }

        return $data;
    }
}
