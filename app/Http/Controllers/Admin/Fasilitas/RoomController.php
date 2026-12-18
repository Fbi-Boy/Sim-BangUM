<?php

namespace App\Http\Controllers\Admin\Fasilitas;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Support\RequestApproval;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function index()
    {
        $rooms = Room::latest()->latest('id')->paginate(15);

        return view('admin.fasilitas.rooms.index', compact('rooms'));
    }

    public function create()
    {
        return view('admin.fasilitas.rooms.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'room_code' => 'required|string|max:50|unique:rooms,room_code',
            'name' => 'required|string|max:160',
            'capacity' => 'required|integer|min:1|max:1000',
            'room_type' => 'required|in:meeting,auditorium,reception,other',
            'usage_notes' => 'nullable|string',
        ]);
        $data['status'] = 'active';
        Room::create($data);

        return redirect()->route('admin.fasilitas.rooms.index')->with('success', 'Ruangan ditambahkan.');
    }

    public function show(Room $room)
    {
        return redirect()->route('admin.fasilitas.rooms.index');
    }

    public function bookings()
    {
        $bookings = RoomBooking::with(['room', 'requester', 'documents'])->latest()->latest('id')->paginate(15);

        return view('admin.fasilitas.bookings.index', compact('bookings'));
    }

    public function rejectBooking(Request $request, RoomBooking $booking)
    {
        $data = $request->validate(['rejection_reason' => 'required|string|max:500']);

        return RequestApproval::cancel($booking, $request->user(), $data['rejection_reason'])
            ? back()->with('success', 'Booking dibatalkan.')
            : back()->with('error', 'Hanya booking yang sudah disetujui yang bisa dibatalkan.');
    }
}
