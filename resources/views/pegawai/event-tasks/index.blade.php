@extends('layouts.app')
@section('title', 'Tugas Kegiatan')

@section('content')
@php use App\Models\EventTask; @endphp
<x-page-hero title="Tugas Kegiatan" desc="Tugas Anda pada kegiatan protokol. Tandai selesai supaya admin protokol tahu." icons="calendar,check,users" />
@include('partials.flash')
<x-stat-cards :cards="[
    ['blue', 'Total Tugas', $counts['open'] + $counts['completed'], 'file'],
    ['amber', 'Belum Selesai', $counts['open'], 'clock'],
    ['red', 'Terlambat', $counts['late'], 'cross'],
    ['green', 'Selesai', $counts['completed'], 'check'],
]" />

<div class="table-card">
    <x-table-head title="Daftar Tugas" :labels="['open' => 'Belum selesai', 'late' => 'Terlambat', 'completed' => 'Selesai']" :counts="$counts" :total="$counts['open'] + $counts['completed']" placeholder="Cari tugas atau kegiatan..." />
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Tugas</th><th>Kegiatan</th><th>Tenggat</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($tasks as $t)
            <tr>
                <td><div class="cell-main"><span class="cell-title">{{ $t->task_title }}</span>@if(in_array($t->priority, ['high', 'urgent'], true))<span class="cell-sub" style="color:#b45309; font-weight:600;">{{ EventTask::PRIORITY_LABELS[$t->priority] }}</span>@endif</div></td>
                <td><div class="cell-main"><span>{{ $t->event->title }}</span><span class="cell-sub">{{ $t->event->schedule() }} · {{ $t->event->place() }}</span>@if($t->event->dress_code)<span class="cell-sub">Pakaian: {{ $t->event->dress_code }}</span>@endif
                    @if($t->event->agendas->isNotEmpty())<details style="margin-top:4px;"><summary style="cursor:pointer; font-size:12px; font-weight:600; color:var(--accent);">Lihat susunan acara</summary>@foreach($t->event->agendas as $a)<span class="cell-sub" style="display:block; margin-top:4px;">{{ $a->starts_at->format('H.i') }}–{{ $a->ends_at->format('H.i') }} {{ $a->agenda_title }}</span>@endforeach</details>@endif</div></td>
                <td style="white-space:nowrap; @if($t->isLate()) color:#dc2626; font-weight:600; @endif">{{ $t->due_at?->format('d-m-Y H:i') ?? '-' }}</td>
                <td>@if($t->status === 'completed')<span class="badge badge-success"><span class="dot"></span>Selesai</span>@if($t->result_notes)<div class="cell-sub" style="margin-top:5px;">{{ $t->result_notes }}</div>@endif
                    @elseif($t->event->status === 'approved')<form method="POST" action="{{ route('event-tasks.complete', $t) }}" style="display:grid; gap:6px; min-width:180px;">@csrf<input name="result_notes" class="form-control" maxlength="300" aria-label="Catatan" placeholder="Catatan (opsional)"><x-button type="submit" size="sm">Tandai Selesai</x-button></form>
                    @else<span class="badge badge-muted">Belum selesai</span>@endif</td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="empty-state"><h3>Belum ada tugas</h3><p>Tugas dari admin protokol tampil di sini setelah kegiatannya disetujui.</p></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$tasks" item-label="tugas" />
</div>
@endsection
