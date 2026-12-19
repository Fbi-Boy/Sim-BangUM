<?php

namespace App\Http\Controllers\Admin\Protokol;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\DispositionHierarchy;
use App\Support\RequestDocuments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q'));

        return view('admin.protokol.events.index', [
            'events' => Event::with(['room', 'roomBooking.room'])->withCount(['tasks', 'tasks as done_tasks_count' => fn ($q) => $q->where('status', 'completed')])
                ->withStatus($request->query('status'))
                ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('event_number', 'like', "%{$term}%")->orWhere('title', 'like', "%{$term}%")->orWhere('location', 'like', "%{$term}%")->orWhere('leader', 'like', "%{$term}%")))
                ->latest()->latest('id')->paginateSimbu(),
            'counts' => collect(Event::FILTER_LABELS)->map(fn ($label, $key) => Event::withStatus($key)->count()),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Event);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $event = DB::transaction(function () use ($request, $data) {
            $number = Event::whereYear('created_at', now()->year)->lockForUpdate()->count() + 1;
            $event = Event::create($data + ['event_number' => sprintf('EVT-%d-%04d', now()->year, $number), 'coordinator_user_id' => $request->user()->id, 'status' => 'submitted']);
            RequestDocuments::store($event, $request);
            ActivityLogger::log('event.submitted', $event, $event->title.' diajukan');

            return $event;
        });

        return redirect()->route('admin.protokol.events.show', $event)->with('success', 'Kegiatan diajukan ke pejabat. Sambil menunggu, susunan acara dan petugas sudah bisa disiapkan.');
    }

    public function show(Event $event): View
    {
        $event->load(['agendas', 'guests', 'tasks.assignee', 'coordinator', 'approver', 'room', 'roomBooking.room', 'documents']);

        return view('admin.protokol.events.show', [
            'event' => $event,
            'staff' => $event->isPlannable() ? $this->staff() : collect(),
        ]);
    }

    public function edit(Event $event): View|RedirectResponse
    {
        return $event->isEditable() ? $this->form($event) : redirect()->route('admin.protokol.events.show', $event)->with('error', 'Kegiatan ini tidak bisa diubah lagi.');
    }

    /** Perubahan jadwal atau tempat harus disetujui ulang karena ruangan dan kehadiran pejabat ikut berubah. */
    public function update(Request $request, Event $event): RedirectResponse
    {
        $data = $this->validated($request);

        return DB::transaction(function () use ($request, $event, $data) {
            $event = Event::with('roomBooking')->lockForUpdate()->findOrFail($event->id);
            if (! $event->isEditable()) {
                return redirect()->route('admin.protokol.events.show', $event)->with('error', 'Kegiatan ini tidak bisa diubah lagi.');
            }
            $oldStart = $event->starts_at->copy();
            $lostRoom = $event->roomProblem() !== null;
            $event->fill($data);
            $moved = $lostRoom || $event->isDirty(['starts_at', 'ends_at', 'room_id', 'location', 'attendee_count']);
            $reapprove = $event->status === 'rejected' || ($event->status === 'approved' && $moved);
            $event->save();
            $this->shiftPlan($event, (int) $oldStart->diffInMinutes($event->starts_at));
            if ($reapprove) {
                $event->releaseRoom('Jadwal atau tempat kegiatan diubah');
                $event->update(['status' => 'submitted', 'approved_by' => null, 'approved_at' => null, 'rejection_reason' => null]);
            }
            RequestDocuments::store($event, $request);
            ActivityLogger::log('event.updated', $event, $event->title.($reapprove ? ' diajukan ulang' : ' diperbarui'));

            return redirect()->route('admin.protokol.events.show', $event)
                ->with('success', $reapprove ? 'Perubahan disimpan dan diajukan ulang ke pejabat.' : 'Perubahan disimpan.');
        });
    }

    public function cancel(Request $request, Event $event): RedirectResponse
    {
        $data = $request->validate(['rejection_reason' => 'required|string|max:300']);
        $cancelled = DB::transaction(function () use ($event, $data) {
            $event = Event::with('roomBooking')->lockForUpdate()->findOrFail($event->id);
            if (! $event->isPlannable() || $event->needsReport()) {
                return false;
            }
            $event->releaseRoom('Kegiatan dibatalkan: '.$data['rejection_reason']);
            $event->update(['status' => 'cancelled', 'rejection_reason' => $data['rejection_reason']]);
            ActivityLogger::log('event.cancelled', $event, $data['rejection_reason']);

            return true;
        });

        return $cancelled ? back()->with('success', 'Kegiatan dibatalkan dan ruangannya dilepas.') : back()->with('error', 'Kegiatan yang sudah lewat atau selesai tidak bisa dibatalkan.');
    }

    /** Laporan singkat setelah acara, sekaligus menutup kegiatan. */
    public function complete(Request $request, Event $event): RedirectResponse
    {
        RequestDocuments::validate($request);
        $data = $request->validate(['actual_attendees' => 'required|integer|min:0|max:60000', 'report_notes' => 'required|string|max:2000']);

        $error = DB::transaction(function () use ($request, $event, $data) {
            $event = Event::lockForUpdate()->findOrFail($event->id);
            if (! $event->needsReport()) {
                return 'Laporan diisi setelah acara yang disetujui selesai.';
            }
            if ($open = $event->tasks()->where('status', '!=', 'completed')->count()) {
                return "Masih ada {$open} tugas yang belum selesai. Selesaikan atau hapus dulu.";
            }
            $event->update($data + ['status' => 'completed', 'completed_at' => now()]);
            RequestDocuments::store($event, $request);
            ActivityLogger::log('event.completed', $event, $event->title.' selesai');

            return null;
        });

        return $error ? back()->withInput()->with('error', $error) : back()->with('success', 'Laporan disimpan, kegiatan selesai.');
    }

    public function print(Event $event): View
    {
        return view('admin.protokol.events.print', ['event' => $event->load(['agendas', 'guests', 'tasks.assignee', 'room', 'roomBooking.room'])]);
    }

    private function form(Event $event): View
    {
        return view('admin.protokol.events.form', ['event' => $event, 'rooms' => Room::where('status', 'active')->orderBy('capacity')->orderBy('id')->get()]);
    }

    /** Petugas yang bisa diberi tugas kegiatan. */
    private function staff()
    {
        return User::with('roles')->whereHas('roles', fn ($q) => $q->where('is_active', true)->whereIn('code', ['pegawai', 'admin_persuratan', ...DispositionHierarchy::OPERATOR_ROLES]))->orderBy('name')->get();
    }

    /** Susunan acara dan tenggat tugas ikut bergeser bila jam mulai berubah. */
    private function shiftPlan(Event $event, int $minutes): void
    {
        if ($minutes === 0) {
            return;
        }
        foreach ($event->agendas()->get() as $agenda) {
            $agenda->update(['starts_at' => $agenda->starts_at->addMinutes($minutes), 'ends_at' => $agenda->ends_at->addMinutes($minutes)]);
        }
        foreach ($event->tasks()->whereNotNull('due_at')->where('status', '!=', 'completed')->get() as $task) {
            $task->update(['due_at' => $task->due_at->addMinutes($minutes)]);
        }
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        RequestDocuments::validate($request);
        $data = $request->validate([
            'title' => 'required|string|max:220',
            'event_type' => ['required', Rule::in(array_keys(Event::TYPE_LABELS))],
            'basis' => 'nullable|string|max:200',
            'leader' => 'nullable|string|max:150',
            'starts_at' => 'required|date|after:now',
            'ends_at' => 'required|date|after:starts_at',
            'room_id' => 'nullable|exists:rooms,id',
            'location' => 'nullable|required_without:room_id|string|max:255',
            'attendee_count' => 'required|integer|min:1|max:60000',
            'dress_code' => 'nullable|string|max:150',
            'needs' => 'nullable|string|max:300',
            'description' => 'nullable|string|max:2000',
        ], ['starts_at.after' => 'Waktu mulai harus setelah sekarang.', 'location.required_without' => 'Pilih ruangan atau isi tempat lain.']);

        $data['room_id'] ??= null;
        if ($data['room_id']) {
            $data['location'] = null;
            $room = Room::findOrFail($data['room_id']);
            if ($data['attendee_count'] > $room->capacity) {
                throw ValidationException::withMessages(['room_id' => $room->name.' hanya muat '.$room->capacity.' orang.']);
            }
            $own = $request->route('event')?->room_booking_id;
            $conflict = RoomBooking::where('room_id', $room->id)->when($own, fn ($q) => $q->whereKeyNot($own))->holding()
                ->overlapping($request->date('starts_at'), $request->date('ends_at'))->first();
            if ($conflict) {
                throw ValidationException::withMessages(['room_id' => $room->name.' sudah dipakai '.$conflict->schedule().'.']);
            }
        }

        return $data;
    }
}
