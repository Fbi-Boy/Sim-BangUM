@extends('layouts.app')
@section('title', 'Detail Kegiatan')

@section('content')
@php
    use App\Models\Event; use App\Models\EventGuest; use App\Models\EventTask;
    $plan = $event->isPlannable();
    $done = $event->tasks->where('status', 'completed')->count();
    $nextStart = $event->agendas->max('ends_at') ?? $event->starts_at;
    $due = $event->starts_at->isFuture() ? $event->starts_at : $event->ends_at;
    $rows = [
        'Jenis' => Event::TYPE_LABELS[$event->event_type] ?? $event->event_type,
        'Jadwal' => $event->schedule(),
        'Tempat' => $event->place().($event->roomBooking ? ' ('.mb_strtolower($event->roomBooking->statusLabel()).')' : ''),
        'Dipimpin/dihadiri' => $event->leader,
        'Peserta' => $event->attendee_count ? $event->attendee_count.' orang' : null,
        'Pakaian' => $event->dress_code,
        'Kebutuhan' => $event->needs,
        'Dasar' => $event->basis,
        'Keterangan' => $event->description,
        'Dibuat' => $event->coordinator->name,
        'Yang hadir' => $event->actual_attendees !== null ? $event->actual_attendees.' orang' : null,
        'Laporan' => $event->report_notes,
    ];
@endphp
<style>
    .ev-list { list-style:none; margin:0; padding:0; }
    .ev-list li { display:flex; align-items:center; gap:14px; padding:11px 0; border-top:1px solid var(--border-color); font-size:13px; color:var(--text-main); }
    .ev-list li:first-child { border-top:0; } .ev-list .grow { flex:1; min-width:0; } .ev-list b { font-weight:600; }
    .ev-time { width:92px; flex:none; font-weight:600; color:var(--accent); font-variant-numeric:tabular-nums; }
    .ev-add { margin-top:14px; border-top:1px solid var(--border-color); padding-top:14px; }
    .ev-add summary { cursor:pointer; font-size:13px; font-weight:600; color:var(--accent); }
    .ev-fields { display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:12px; margin-top:12px; align-items:end; }
    .ev-title { display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:8px; padding-bottom:12px; border-bottom:1px solid var(--border-color); } .ev-title h3 { margin:0; font-size:16px; font-weight:700; color:var(--text-main); }
</style>
<x-page-head :title="$event->title" :desc="$event->event_number" :back="route('admin.protokol.events.index')" back-label="Kembali ke Daftar Kegiatan" :badge="[$event->statusBadge(), $event->statusLabel()]">
    <x-button :href="route('admin.protokol.events.print', $event)" variant="secondary">Cetak Susunan Acara</x-button>
    @if($event->isEditable())<x-button :href="route('admin.protokol.events.edit', $event)">Ubah Data</x-button>@endif
</x-page-head>
@include('partials.flash')
@if($event->roomProblem())<div class="alert alert-error" style="margin-bottom:16px;">{{ $event->roomProblem() }}</div>@endif
<div class="iv-grid">
    <div>
        <div class="table-card iv-card">
            <div class="ev-title"><h3>Susunan Acara</h3><span class="cell-sub">{{ $event->agendas->count() }} mata acara</span></div>
            <ul class="ev-list">
            @forelse($event->agendas as $a)
                <li><span class="ev-time">{{ $a->starts_at->format('H.i') }}–{{ $a->ends_at->format('H.i') }}</span><span class="grow"><b>{{ $a->agenda_title }}</b>@if(! $event->starts_at->isSameDay($event->ends_at))<span class="cell-sub" style="display:block;">{{ $a->starts_at->format('d-m-Y') }}</span>@endif @if($a->person_in_charge)<span class="cell-sub" style="display:block;">{{ $a->person_in_charge }}</span>@endif</span>
                @if($plan)<form method="POST" action="{{ route('admin.protokol.events.agendas.destroy', [$event, $a]) }}">@csrf @method('DELETE')<x-button type="submit" variant="danger-soft" size="sm">Hapus</x-button></form>@endif</li>
            @empty
                <li>@if($plan)<span class="grow">Belum ada. Isi susunan standar sesuai jenis kegiatan, lalu sesuaikan.</span><form method="POST" action="{{ route('admin.protokol.events.agendas.fill', $event) }}">@csrf<x-button type="submit" variant="soft" size="sm">Isi Susunan Standar</x-button></form>@else Tidak ada susunan acara. @endif</li>
            @endforelse
            </ul>
            @if($plan)<details class="ev-add" @if($errors->has('agenda_title') || $errors->has('starts_at') || $errors->has('ends_at')) open @endif><summary>Tambah mata acara</summary>
                <form method="POST" action="{{ route('admin.protokol.events.agendas.store', $event) }}" class="ev-fields">@csrf
                    <div style="grid-column:1/-1;"><label class="form-label" for="agenda_title">Mata acara *</label><input name="agenda_title" id="agenda_title" class="form-control" maxlength="180" required value="{{ old('agenda_title') }}"></div>
                    <div><label class="form-label" for="starts_at">Mulai *</label><input type="datetime-local" name="starts_at" id="starts_at" class="form-control" required min="{{ $event->starts_at->format('Y-m-d\TH:i') }}" max="{{ $event->ends_at->format('Y-m-d\TH:i') }}" value="{{ old('starts_at', $nextStart->format('Y-m-d\TH:i')) }}"></div>
                    <div><label class="form-label" for="ends_at">Selesai *</label><input type="datetime-local" name="ends_at" id="ends_at" class="form-control" required min="{{ $event->starts_at->format('Y-m-d\TH:i') }}" max="{{ $event->ends_at->format('Y-m-d\TH:i') }}" value="{{ old('ends_at') }}"></div>
                    <div><label class="form-label" for="person_in_charge">Pengisi acara</label><input name="person_in_charge" id="person_in_charge" class="form-control" maxlength="180" value="{{ old('person_in_charge') }}"></div>
                    <x-button type="submit">Tambah</x-button>
                </form></details>@endif
        </div>

        <div class="table-card iv-card">
            <div class="ev-title"><h3>Petugas</h3><span class="cell-sub">{{ $done }} dari {{ $event->tasks->count() }} selesai</span></div>
            <ul class="ev-list">
            @forelse($event->tasks as $t)
                <li><span class="grow"><b>{{ $t->task_title }}</b><span class="cell-sub" style="display:block;">{{ $t->assignee?->name ?? 'Belum ditunjuk' }}@if($t->due_at) · <span @if($t->isLate()) style="color:#dc2626; font-weight:600;" @endif>tenggat {{ $t->due_at->format('d-m-Y H:i') }}</span>@endif{{ in_array($t->priority, ['high', 'urgent'], true) ? ' · '.EventTask::PRIORITY_LABELS[$t->priority] : '' }}</span>@if($t->result_notes)<span class="cell-sub" style="display:block;">{{ $t->result_notes }}</span>@endif</span>
                @if($t->status === 'completed')<span class="badge badge-success"><span class="dot"></span>Selesai</span>
                @elseif($plan)
                    @if($event->status === 'approved')<form method="POST" action="{{ route('admin.protokol.events.tasks.complete', [$event, $t]) }}">@csrf<x-button type="submit" variant="success-soft" size="sm">Selesai</x-button></form>@endif
                    <form method="POST" action="{{ route('admin.protokol.events.tasks.destroy', [$event, $t]) }}">@csrf @method('DELETE')<x-button type="submit" variant="danger-soft" size="sm">Hapus</x-button></form>
                @endif</li>
            @empty
                <li>Belum ada petugas.</li>
            @endforelse
            </ul>
            @if($plan && $event->ends_at->isFuture())<details class="ev-add" @if($errors->has('task_title') || $errors->has('due_at')) open @endif><summary>Tambah petugas</summary>
                <form method="POST" action="{{ route('admin.protokol.events.tasks.store', $event) }}" class="ev-fields">@csrf
                    <div style="grid-column:1/-1;"><label class="form-label" for="task_title">Tugas *</label><input name="task_title" id="task_title" class="form-control" maxlength="180" required placeholder="Pembawa acara, penerima tamu, dokumentasi" value="{{ old('task_title') }}"></div>
                    <div><label class="form-label" for="assigned_to_user_id">Petugas *</label><select name="assigned_to_user_id" id="assigned_to_user_id" class="form-control" required><option value="">Pilih petugas</option>@foreach($staff as $s)<option value="{{ $s->id }}" @selected(old('assigned_to_user_id') == $s->id)>{{ $s->name }} ({{ $s->roles->first()?->name }})</option>@endforeach</select></div>
                    <div><label class="form-label" for="due_at">Tenggat *</label><input type="datetime-local" name="due_at" id="due_at" class="form-control" required max="{{ $event->ends_at->format('Y-m-d\TH:i') }}" value="{{ old('due_at', $due->format('Y-m-d\TH:i')) }}"></div>
                    <div><label class="form-label" for="priority">Prioritas</label><select name="priority" id="priority" class="form-control">@foreach(['normal', 'high', 'urgent'] as $key)<option value="{{ $key }}" @selected(old('priority') === $key)>{{ EventTask::PRIORITY_LABELS[$key] }}</option>@endforeach</select></div>
                    <x-button type="submit">Tambah</x-button>
                </form></details>@endif
        </div>

        <div class="table-card iv-card">
            <div class="ev-title"><h3>Tamu dan Tempat Duduk</h3><span class="cell-sub">Urutan menurut UU 9/2010 Pasal 11</span></div>
            <ul class="ev-list">
            @forelse($event->guests as $g)
                <li><span class="ev-time" style="width:26px;">{{ $loop->iteration }}</span><span class="grow"><b>{{ $g->name }}</b><span class="cell-sub" style="display:block;">{{ $g->position }}</span></span>
                @if($plan)
                    <form method="POST" action="{{ route('admin.protokol.events.guests.update', [$event, $g]) }}">@csrf @method('PUT')<select name="attendance" class="form-control" style="width:130px;" aria-label="Kehadiran {{ $g->name }}" onchange="this.form.submit()">@foreach(EventGuest::ATTENDANCE_LABELS as $key => $label)<option value="{{ $key }}" @selected($g->attendance === $key)>{{ $label }}</option>@endforeach</select></form>
                    <form method="POST" action="{{ route('admin.protokol.events.guests.destroy', [$event, $g]) }}">@csrf @method('DELETE')<x-button type="submit" variant="danger-soft" size="sm">Hapus</x-button></form>
                @else<span class="cell-sub">{{ EventGuest::ATTENDANCE_LABELS[$g->attendance] }}</span>@endif</li>
            @empty
                <li>Belum ada tamu.</li>
            @endforelse
            </ul>
            @if($plan)<details class="ev-add" @if($errors->has('name') || $errors->has('position')) open @endif><summary>Tambah tamu</summary>
                <form method="POST" action="{{ route('admin.protokol.events.guests.store', $event) }}" class="ev-fields">@csrf
                    <div><label class="form-label" for="name">Nama *</label><input name="name" id="name" class="form-control" maxlength="150" required value="{{ old('name') }}"></div>
                    <div><label class="form-label" for="position">Jabatan *</label><input name="position" id="position" class="form-control" maxlength="150" required value="{{ old('position') }}"></div>
                    <div style="grid-column:1/-1;"><label class="form-label" for="seating_rank">Kelompok jabatan *</label><select name="seating_rank" id="seating_rank" class="form-control" required><option value="">Menentukan urutan duduk</option>@foreach(EventGuest::SEATING_RANKS as $rank => $label)<option value="{{ $rank }}" @selected(old('seating_rank') === (string) $rank)>{{ $label }}</option>@endforeach</select></div>
                    <x-button type="submit">Tambah</x-button>
                </form></details>@endif
        </div>
    </div>
    <div>
        <div class="table-card iv-card">
            <h3>Langkah Berikutnya</h3>
            @if($event->status === 'submitted')
                <p class="iv-text" style="margin:0;">{{ $event->starts_at->isPast() ? 'Jadwalnya lewat sebelum diputuskan. Ubah jadwalnya atau batalkan.' : 'Menunggu keputusan Kasubbag atau Kabag. Susunan acara, petugas, dan tamu sudah bisa diisi sekarang.' }}</p>
            @elseif($event->needsReport())
                <p class="iv-text">Acara sudah selesai. Isi laporan singkat untuk menutup kegiatan.</p>
                <form method="POST" enctype="multipart/form-data" action="{{ route('admin.protokol.events.complete', $event) }}" class="iv-form">@csrf
                    <div><label class="form-label" for="actual_attendees">Jumlah yang hadir *</label><input type="number" min="0" name="actual_attendees" id="actual_attendees" class="form-control" required value="{{ old('actual_attendees') }}"></div>
                    <div><label class="form-label" for="report_notes">Ringkasan hasil *</label><textarea name="report_notes" id="report_notes" class="form-control" rows="4" maxlength="2000" required>{{ old('report_notes') }}</textarea></div>
                    @include('partials.document-input', ['label' => 'Foto atau daftar hadir', 'hint' => 'Disimpan bersama laporan.'])
                    <x-button type="submit" block>Selesaikan Kegiatan</x-button>
                </form>
            @elseif($event->status === 'approved')
                <p class="iv-text" style="margin:0;">
                    @if($event->agendas->isEmpty()) Isi susunan acara.
                    @elseif($event->tasks->isEmpty()) Tunjuk petugas.
                    @elseif($done < $event->tasks->count()) Pantau {{ $event->tasks->count() - $done }} tugas yang belum selesai.
                    @else Persiapan lengkap. @endif
                    Form laporan muncul di sini setelah acara selesai.
                </p>
            @elseif($event->status === 'rejected')
                <p class="iv-text">Perbaiki sesuai alasan penolakan. Begitu disimpan, kegiatan otomatis diajukan ulang.</p>
                <x-button :href="route('admin.protokol.events.edit', $event)" block>Perbaiki</x-button>
            @else
                <p class="iv-text" style="margin:0;">Tidak ada. Kegiatan ini sudah {{ mb_strtolower($event->statusLabel()) }}.</p>
            @endif
        </div>
        <div class="table-card iv-card">
            <h3>Data Kegiatan</h3>
            <x-detail-rows :rows="$rows" />
            @if($plan && ! $event->needsReport())
                <form method="POST" action="{{ route('admin.protokol.events.cancel', $event) }}" style="margin-top:14px;" onsubmit="var r = prompt('Alasan kegiatan dibatalkan?'); if (!r || !r.trim()) return false; this.rejection_reason.value = r;">@csrf<input type="hidden" name="rejection_reason"><x-button type="submit" variant="danger-soft" size="sm">Batalkan Kegiatan</x-button></form>
            @endif
        </div>
        <x-attachments title="Lampiran" :documents="$event->documents" :url="fn ($doc) => route('requests.documents.download', $doc)" />
        <x-history title="Riwayat Kegiatan" :items="App\Support\RecordHistory::for($event)" />
    </div>
</div>
@endsection
