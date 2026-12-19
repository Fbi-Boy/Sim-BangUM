<?php

namespace App\Http\Controllers\Admin\Fasilitas;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Support\ActivityLogger;
use App\Support\RoomTimeline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $term = trim((string) $request->query('q'));
        $totals = Room::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.fasilitas.rooms.index', [
            'rooms' => Room::with(['bookings' => fn ($q) => $q->holding()->where('ends_at', '>', now())->orderBy('starts_at')])
                ->when(isset(Room::STATUS_LABELS[$status]), fn ($q) => $q->where('status', $status))
                ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('room_code', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%")->orWhere('location', 'like', "%{$term}%")->orWhere('facilities', 'like', "%{$term}%")))
                ->latest()->latest('id')->paginateSimbu(),
            'counts' => collect(Room::STATUS_LABELS)->map(fn ($label, $key) => (int) ($totals[$key] ?? 0)),
        ]);
    }

    public function create(): View
    {
        return view('admin.fasilitas.rooms.form', ['room' => new Room(['status' => 'active', 'room_type' => 'meeting'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = Room::create($this->validated($request) + ['status' => 'active']);
        ActivityLogger::log('room.created', $room, $room->name.' ditambahkan');

        return redirect()->route('admin.fasilitas.rooms.index')->with('success', 'Ruangan ditambahkan.');
    }

    public function edit(Room $room): View
    {
        return view('admin.fasilitas.rooms.form', compact('room'));
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $data = $this->validated($request, $room) + $request->validate(['status' => ['required', Rule::in(array_keys(Room::STATUS_LABELS))]]);
        $upcoming = $room->bookings()->holding()->where('ends_at', '>', now());
        if ($data['status'] === 'retired' && $upcoming->exists()) {
            return back()->withInput()->withErrors(['status' => 'Masih ada booking yang akan berjalan. Pindahkan atau batalkan dulu.']);
        }
        if ($data['capacity'] < (int) $upcoming->max('attendee_count')) {
            return back()->withInput()->withErrors(['capacity' => 'Ada booking mendatang dengan '.$upcoming->max('attendee_count').' peserta. Pindahkan dulu booking itu.']);
        }
        $room->update($data);
        ActivityLogger::log('room.updated', $room, $room->name.': '.$room->statusLabel());

        return redirect()->route('admin.fasilitas.rooms.index')->with('success', 'Data ruangan disimpan.');
    }

    /** Membuka kembali ruangan yang selesai dirawat. */
    public function reopen(Room $room): RedirectResponse
    {
        if ($room->status !== 'maintenance') {
            return back()->with('error', 'Ruangan ini tidak sedang dalam perawatan.');
        }
        $room->update(['status' => 'active']);
        ActivityLogger::log('room.reopened', $room, $room->name.' selesai dirawat');

        return back()->with('success', $room->name.' bisa dibooking lagi.');
    }

    /** Jadwal semua ruangan dalam satu hari, per kategori. */
    public function schedule(Request $request): View
    {
        $request->validate(['date' => 'nullable|date']);
        $day = $request->date('date')?->startOfDay() ?? today();

        $tab = in_array($request->query('tab'), ['terpakai', 'kosong'], true) ? $request->query('tab') : 'semua';
        $timeline = new RoomTimeline($day);
        $bookings = $timeline->bookings();

        return view('admin.fasilitas.schedule', [
            'day' => $day,
            'tab' => $tab,
            'timeline' => $timeline,
            'groups' => $timeline->groups($tab),
            'bookings' => $bookings,
            'usedCount' => $timeline->rows->filter(fn (array $row) => $row['bars'] !== [])->count(),
            'inUse' => $bookings->filter(fn (RoomBooking $booking) => $booking->isHolding() && now()->between($booking->starts_at, $booking->ends_at))->count(),
        ]);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Room $room = null): array
    {
        return $request->validate([
            'room_code' => ['required', 'string', 'max:50', Rule::unique('rooms', 'room_code')->ignore($room)],
            'name' => 'required|string|max:160',
            'capacity' => 'required|integer|min:1|max:1000',
            'room_type' => ['required', Rule::in(array_keys(Room::TYPE_LABELS))],
            'location' => 'nullable|string|max:150',
            'facilities' => 'nullable|string|max:300',
            'usage_notes' => 'nullable|string|max:1000',
        ]);
    }
}
