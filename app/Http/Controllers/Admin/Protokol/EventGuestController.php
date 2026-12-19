<?php

namespace App\Http\Controllers\Admin\Protokol;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventGuest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventGuestController extends Controller
{
    public function store(Request $request, Event $event): RedirectResponse
    {
        abort_unless($event->isPlannable(), 403);
        $event->guests()->create($request->validate([
            'name' => 'required|string|max:150',
            'position' => 'required|string|max:150',
            'seating_rank' => ['required', 'integer', Rule::in(array_keys(EventGuest::SEATING_RANKS))],
        ]));

        return back()->with('success', 'Tamu ditambah. Urutan tempat duduk menyesuaikan otomatis.');
    }

    public function update(Request $request, Event $event, EventGuest $guest): RedirectResponse
    {
        abort_unless($event->isPlannable() && (int) $guest->event_id === (int) $event->id, 403);
        $guest->update($request->validate(['attendance' => ['required', Rule::in(array_keys(EventGuest::ATTENDANCE_LABELS))]]));

        return back()->with('success', 'Kehadiran '.$guest->name.' disimpan.');
    }

    public function destroy(Event $event, EventGuest $guest): RedirectResponse
    {
        abort_unless($event->isPlannable() && (int) $guest->event_id === (int) $event->id, 403);
        $guest->delete();

        return back()->with('success', 'Tamu dihapus.');
    }
}
