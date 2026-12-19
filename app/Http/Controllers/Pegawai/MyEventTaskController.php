<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\EventTask;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Tugas kegiatan protokol untuk petugas yang ditunjuk. */
class MyEventTaskController extends Controller
{
    public function index(Request $request): View
    {
        $mine = fn (?string $status = null) => EventTask::releasedTo($request->user())
            ->when($status === 'completed', fn ($q) => $q->where('status', 'completed'))
            ->when(in_array($status, ['open', 'late'], true), fn ($q) => $q->where('status', '!=', 'completed'))
            ->when($status === 'late', fn ($q) => $q->where('due_at', '<', now()));

        return view('pegawai.event-tasks.index', [
            'tasks' => $mine($request->string('status')->toString())->with(['event.agendas', 'event.room', 'event.roomBooking.room', 'event.coordinator'])
                ->searchSimbu(['task_title', 'event.title'])->latest()->latest('id')->paginateSimbu(),
            'counts' => collect(['open', 'late', 'completed'])->mapWithKeys(fn ($status) => [$status => $mine($status)->count()]),
        ]);
    }

    public function complete(Request $request, EventTask $task): RedirectResponse
    {
        abort_unless((int) $task->assigned_to_user_id === (int) $request->user()->id, 403);
        $data = $request->validate(['result_notes' => 'nullable|string|max:300']);
        if ($task->status === 'completed' || $task->event->status !== 'approved') {
            return back()->with('error', 'Tugas ini sudah selesai atau kegiatannya tidak berjalan.');
        }
        $task->complete($request->user(), $data['result_notes'] ?? null);
        ActivityLogger::log('event.task.completed', $task->event, $task->task_title.' selesai');

        return back()->with('success', 'Tugas ditandai selesai.');
    }
}
