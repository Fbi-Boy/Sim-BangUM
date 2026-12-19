<?php

namespace App\Http\Controllers\Admin\Fasilitas;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Support\ActivityLogger;
use App\Support\RequestApproval;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RoomBookingController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q'));

        return view('admin.fasilitas.bookings.index', [
            'bookings' => RoomBooking::with(['room', 'requester'])->withStatus($request->query('status'))
                ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('booking_number', 'like', "%{$term}%")->orWhere('purpose', 'like', "%{$term}%")
                    ->orWhereHas('room', fn ($q) => $q->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('requester', fn ($q) => $q->where('name', 'like', "%{$term}%"))))
                ->latest()->latest('id')->paginateSimbu(),
            'counts' => collect(RoomBooking::FILTER_LABELS)->map(fn ($label, $key) => RoomBooking::withStatus($key)->count()),
        ]);
    }

    public function show(RoomBooking $booking): View
    {
        $booking->load(['room', 'requester', 'approver', 'documents']);

        return view('admin.fasilitas.bookings.show', [
            'booking' => $booking,
            'otherRooms' => $booking->isHolding() && ! $booking->needsCheck() ? $this->freeRooms($booking) : collect(),
        ]);
    }

    /** Ruangan sudah ditata, pemohon melihat statusnya menjadi Siap Dipakai. */
    public function prepare(Request $request, RoomBooking $booking): RedirectResponse
    {
        return $this->process($booking, function (RoomBooking $booking) use ($request) {
            if ($booking->status !== 'approved' || $booking->ends_at->isPast()) {
                return 'Hanya booking yang disetujui dan belum lewat yang bisa disiapkan.';
            }
            if ($booking->room->status !== 'active') {
                return $booking->room->name.' sedang tidak bisa dipakai. Pindahkan booking ke ruangan lain.';
            }
            $booking->update(['status' => 'ready', 'prepared_by_user_id' => $request->user()->id, 'prepared_at' => now()]);
            ActivityLogger::log('room.booking.prepared', $booking, $booking->booking_number.' siap dipakai');

            return null;
        }, 'Ruangan ditandai siap dipakai.');
    }

    /** Memindahkan ke ruangan lain tanpa mengulang persetujuan, karena jadwal dan keperluannya tetap. */
    public function move(Request $request, RoomBooking $booking): RedirectResponse
    {
        $data = $request->validate(['room_id' => 'required|exists:rooms,id', 'move_note' => 'required|string|max:200']);

        return $this->process($booking, function (RoomBooking $booking) use ($data) {
            $room = Room::lockForUpdate()->findOrFail($data['room_id']);
            if (! $booking->isHolding() || $booking->starts_at->isPast()) {
                return 'Hanya booking yang disetujui dan belum mulai yang bisa dipindah.';
            }
            if (! $this->freeRooms($booking)->contains('id', $room->id)) {
                return $room->name.' tidak bisa dipakai pada jadwal itu atau kapasitasnya kurang.';
            }
            $note = 'Dipindah dari '.$booking->room->name.': '.$data['move_note'];
            $booking->update(['room_id' => $room->id, 'move_note' => $note, 'status' => 'approved', 'prepared_by_user_id' => null, 'prepared_at' => null]);
            ActivityLogger::log('room.booking.moved', $booking, $note);

            return null;
        }, 'Booking dipindah. Siapkan ruangan yang baru.');
    }

    /** Pemeriksaan setelah dipakai. Ruangan yang perlu perbaikan langsung ditutup dari booking baru. */
    public function complete(Request $request, RoomBooking $booking): RedirectResponse
    {
        $data = $request->validate([
            'return_condition' => 'required|in:good,needs_repair',
            'completion_notes' => 'nullable|required_if:return_condition,needs_repair|string|max:300',
        ], ['completion_notes.required_if' => 'Jelaskan apa yang perlu diperbaiki.']);

        return $this->process($booking, function (RoomBooking $booking) use ($request, $data) {
            if (! $booking->isHolding() || $booking->starts_at->isFuture()) {
                return 'Booking ini belum dipakai atau sudah selesai.';
            }
            $booking->update($data + ['status' => 'completed', 'completed_by_user_id' => $request->user()->id, 'completed_at' => now()]);
            if ($data['return_condition'] === 'needs_repair') {
                $booking->room->update(['status' => 'maintenance']);
            }
            ActivityLogger::log('room.booking.completed', $booking, $booking->booking_number.' selesai. '.($data['completion_notes'] ?? 'Kondisi baik'));

            return null;
        }, $data['return_condition'] === 'good' ? 'Booking selesai.' : 'Booking selesai dan ruangan ditutup untuk perawatan.');
    }

    public function reject(Request $request, RoomBooking $booking): RedirectResponse
    {
        $data = $request->validate(['rejection_reason' => 'required|string|max:500']);

        return RequestApproval::cancel($booking, $request->user(), $data['rejection_reason'])
            ? back()->with('success', 'Booking dibatalkan.')
            : back()->with('error', 'Hanya booking yang sudah disetujui yang bisa dibatalkan.');
    }

    /** @param  callable(RoomBooking): ?string  $action  mengembalikan pesan kesalahan atau null */
    private function process(RoomBooking $booking, callable $action, string $success): RedirectResponse
    {
        $error = DB::transaction(fn () => $action(RoomBooking::with('room')->lockForUpdate()->findOrFail($booking->id)));

        return $error ? back()->with('error', $error) : back()->with('success', $success);
    }

    private function freeRooms(RoomBooking $booking)
    {
        return Room::where('status', 'active')->whereKeyNot($booking->room_id)->where('capacity', '>=', $booking->attendee_count)
            ->whereDoesntHave('bookings', fn ($q) => $q->holding()->overlapping($booking->starts_at, $booking->ends_at))
            ->orderBy('capacity')->get();
    }
}
