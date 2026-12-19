<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Support\ActivityLogger;
use App\Support\RequestDocuments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RoomBookingRequestController extends Controller
{
    public function index(Request $request): View
    {
        $mine = fn () => RoomBooking::where('requester_user_id', $request->user()->id);

        return view('pegawai.room-bookings.index', [
            'bookings' => $mine()->with(['room', 'documents'])->withStatus($request->string('status')->toString())
                ->searchSimbu(['booking_number', 'purpose', 'room.name'])->latest()->latest('id')->paginateSimbu(),
            'counts' => collect(RoomBooking::FILTER_LABELS)->map(fn ($label, $status) => $mine()->withStatus($status)->count()),
        ]);
    }

    public function create(): View
    {
        return view('pegawai.room-bookings.create', [
            'rooms' => Room::where('status', 'active')->orderBy('capacity')->orderBy('id')->get(),
            'busy' => RoomBooking::holding()->where('ends_at', '>', now())->orderBy('starts_at')->get()
                ->map(fn (RoomBooking $b) => ['room' => $b->room_id, 'start' => $b->starts_at->format('Y-m-d\TH:i'), 'end' => $b->ends_at->format('Y-m-d\TH:i')]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'purpose' => 'required|string|max:250',
            'needs' => 'nullable|string|max:300',
            'attendee_count' => 'required|integer|min:1|max:1000',
            'starts_at' => 'required|date|after:now',
            'ends_at' => 'required|date|after:starts_at',
        ], ['starts_at.after' => 'Waktu mulai harus setelah sekarang.']);
        RequestDocuments::validate($request);

        $booking = new RoomBooking($data);
        $room = Room::findOrFail($data['room_id']);
        if ($room->status !== 'active') {
            return back()->withErrors(['room_id' => $room->name.' sedang tidak bisa dibooking.'])->withInput();
        }
        if ($data['attendee_count'] > $room->capacity) {
            return back()->withErrors(['attendee_count' => 'Melebihi kapasitas ('.$room->capacity.' orang).'])->withInput();
        }
        if ($conflict = $booking->conflict()) {
            return back()->withErrors(['room_id' => $room->name.' sudah dipakai '.$conflict->schedule().'. Pilih ruangan atau jam lain.'])->withInput();
        }

        DB::transaction(function () use ($request, $booking) {
            $booking->fill(['booking_number' => RoomBooking::nextNumber(), 'requester_user_id' => $request->user()->id, 'status' => 'submitted'])->save();
            RequestDocuments::store($booking, $request);
        });

        return redirect()->route('pegawai.room-bookings.index')->with('success', 'Booking terkirim ke pejabat untuk disetujui.');
    }

    public function show(RoomBooking $roomBooking): RedirectResponse
    {
        return redirect()->route('pegawai.room-bookings.index');
    }

    /** Pemohon membatalkan sendiri agar ruangan bisa dipakai orang lain. */
    public function cancel(Request $request, RoomBooking $roomBooking): RedirectResponse
    {
        abort_unless((int) $roomBooking->requester_user_id === (int) $request->user()->id, 403);

        $cancelled = DB::transaction(function () use ($roomBooking) {
            $booking = RoomBooking::lockForUpdate()->findOrFail($roomBooking->id);
            if (! $booking->canBeCancelledByRequester()) {
                return false;
            }
            $booking->update(['status' => 'cancelled', 'rejection_reason' => 'Dibatalkan pemohon']);
            ActivityLogger::log('room.booking.cancelled', $booking, $booking->booking_number.' dibatalkan pemohon');

            return true;
        });

        return $cancelled ? back()->with('success', 'Booking dibatalkan.') : back()->with('error', 'Booking yang sudah mulai atau selesai tidak bisa dibatalkan.');
    }
}
