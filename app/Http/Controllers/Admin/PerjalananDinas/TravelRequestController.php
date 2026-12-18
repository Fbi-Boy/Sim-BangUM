<?php

namespace App\Http\Controllers\Admin\PerjalananDinas;

use App\Http\Controllers\Controller;
use App\Models\OfficialTravelRequest;

class TravelRequestController extends Controller
{
    public function index()
    {
        $requests = OfficialTravelRequest::with('requester')->latest()->latest('id')->paginate(15);

        return view('admin.perjalanan-dinas.requests.index', compact('requests'));
    }

    public function show(OfficialTravelRequest $travelRequest)
    {
        $travelRequest->load(['requester', 'approver', 'participants']);

        return view('admin.perjalanan-dinas.requests.show', compact('travelRequest'));
    }
}
