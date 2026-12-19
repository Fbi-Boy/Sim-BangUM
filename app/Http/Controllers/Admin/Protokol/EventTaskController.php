<?php

namespace App\Http\Controllers\Admin\Protokol;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventTaskController extends Controller
{
    public function store(Request $request, Event $event): RedirectResponse
    {
        abort_unless($event->isPlannable(), 403);
        $data = $request->validate([
            'task_title' => 'required|string|max:180',
            'assigned_to_user_id' => 'required|exists:users,id',
            'due_at' => 'required|date|after:now|before_or_equal:'.$event->ends_at,
            'priority' => ['required', Rule::in(array_keys(EventTask::PRIORITY_LABELS))],
        ], ['due_at.before_or_equal' => 'Tenggat tidak boleh melewati jadwal selesai kegiatan.']);
        $event->tasks()->create($data + ['status' => 'open']);

        return back()->with('success', $event->status === 'approved' ? 'Tugas dikirim ke petugas.' : 'Tugas disimpan. Petugas melihatnya setelah kegiatan disetujui.');
    }

    /** Dipakai bila petugas berhalangan menandai sendiri. */
    public function complete(Request $request, Event $event, EventTask $task): RedirectResponse
    {
        abort_unless($event->status === 'approved' && (int) $task->event_id === (int) $event->id, 403);
        if ($task->status === 'completed') {
            return back()->with('error', 'Tugas ini sudah selesai.');
        }
        $task->complete($request->user(), 'Ditandai oleh admin protokol');

        return back()->with('success', 'Tugas selesai.');
    }

    public function destroy(Event $event, EventTask $task): RedirectResponse
    {
        abort_unless($event->isPlannable() && (int) $task->event_id === (int) $event->id && $task->status !== 'completed', 403);
        $task->delete();

        return back()->with('success', 'Tugas dihapus.');
    }
}
