<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\VehicleRequest;
use App\Support\RequestDocuments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VehicleRequestController extends Controller
{
    public function index(Request $request)
    {
        $mine = fn () => VehicleRequest::where('requester_user_id', auth()->id());
        $status = $request->query('status');

        return view('pegawai.vehicle-requests.index', [
            'requests' => $mine()->with(['vehicle', 'documents', 'assignment.driver'])
                ->when(is_string($status) && isset(VehicleRequest::STATUS_LABELS[$status]), fn ($q) => $q->where('status', $status))
                ->searchSimbu(['request_number', 'destination', 'purpose', 'vehicle.license_plate'])->latest()->latest('id')->paginateSimbu(),
            'counts' => $mine()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function create()
    {
        return view('pegawai.vehicle-requests.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'purpose' => 'required|string',
            'destination' => 'required|string|max:255',
            'starts_at' => 'required|date|after_or_equal:today',
            'ends_at' => 'required|date|after:starts_at',
            'passenger_count' => 'required|integer|min:1|max:50',
        ]);
        RequestDocuments::validate($request);
        $year = now()->year;
        $seq = (VehicleRequest::whereYear('created_at', $year)->count() ?? 0) + 1;
        $data['request_number'] = "VR-{$year}-".str_pad($seq, 4, '0', STR_PAD_LEFT);
        $data['requester_user_id'] = auth()->id();
        $data['status'] = 'submitted';
        DB::transaction(fn () => RequestDocuments::store(VehicleRequest::create($data), $request));

        return redirect()->route('pegawai.vehicle-requests.index')->with('success', 'Permohonan terkirim.');
    }

    public function show(VehicleRequest $vehicleRequest)
    {
        return redirect()->route('pegawai.vehicle-requests.index');
    }
}
