<?php

namespace App\Http\Controllers\Admin\Protokol;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventAgenda;
use App\Support\EventRundown;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EventAgendaController extends Controller
{
    public function store(Request $request, Event $event): RedirectResponse
    {
        abort_unless($event->isPlannable(), 403);
        $data = $request->validate([
            'agenda_title' => 'required|string|max:180',
            'starts_at' => 'required|date|after_or_equal:'.$event->starts_at,
            'ends_at' => 'required|date|after:starts_at|before_or_equal:'.$event->ends_at,
            'person_in_charge' => 'nullable|string|max:180',
        ], ['starts_at.after_or_equal' => 'Waktu mulai harus di dalam jadwal kegiatan.', 'ends_at.before_or_equal' => 'Waktu selesai harus di dalam jadwal kegiatan.']);

        $clash = $event->agendas()->where('starts_at', '<', $request->date('ends_at'))->where('ends_at', '>', $request->date('starts_at'))->first();
        if ($clash) {
            return back()->withInput()->withErrors(['starts_at' => 'Waktunya bertumpuk dengan "'.$clash->agenda_title.'".']);
        }
        $event->agendas()->create($data + ['sequence_number' => ((int) $event->agendas()->max('sequence_number')) + 1]);

        return back()->with('success', 'Susunan acara ditambah.');
    }

    /** Mengisi susunan acara minimal sesuai aturan keprotokolan. */
    public function fill(Event $event): RedirectResponse
    {
        abort_unless($event->isPlannable(), 403);
        if ($event->agendas()->exists()) {
            return back()->with('error', 'Susunan acara sudah terisi.');
        }
        EventRundown::fill($event);

        return back()->with('success', 'Susunan acara standar diisi. Sesuaikan bila perlu.');
    }

    public function destroy(Event $event, EventAgenda $agenda): RedirectResponse
    {
        abort_unless($event->isPlannable() && (int) $agenda->event_id === (int) $event->id, 403);
        $agenda->delete();

        return back()->with('success', 'Mata acara dihapus.');
    }
}
