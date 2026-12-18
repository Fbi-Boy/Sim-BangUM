@extends('layouts.app')
@section('title','Detail Tugas')
@section('content')
<div class="page-head">
    <div>
        <a href="{{ route('pengemudi.tasks.index') }}" style="color:var(--text-muted); text-decoration:none; font-size:13px;">← Kembali</a>
        <h2 style="margin-top:8px;">Detail Tugas</h2>
    </div>
</div>
@include('partials.flash')

<div class="card">
<h2>{{ $task->vehicle->license_plate }} — {{ $task->vehicle->make }} {{ $task->vehicle->model }}</h2>
<p style="margin-top:8px"><strong>Tujuan:</strong> {{ $task->request->destination }}</p>
<p><strong>Keperluan:</strong> {{ $task->request->purpose }}</p>
<p><strong>Penumpang:</strong> {{ $task->request->passenger_count }} orang</p>
<p><strong>Jadwal:</strong> {{ $task->planned_start_at->format('d-m-Y H:i') }} s/d {{ $task->planned_end_at->format('d-m-Y H:i') }}</p>
<p><strong>Ditugaskan oleh:</strong> {{ $task->assigner->name }}</p>
<p><strong>Status:</strong> <span class="badge badge-{{ $task->statusTone() }}"><span class="dot"></span>{{ $task->statusLabel() }}</span></p>
@if($task->odometer_start)<p><strong>Km Awal:</strong> {{ $task->odometer_start }}</p>@endif
@if($task->odometer_end)<p><strong>Km Akhir:</strong> {{ $task->odometer_end }}</p>@endif
</div>

@if($task->status === 'assigned')
<div class="card">
<h3 style="font-size:16px;">Konfirmasi Penugasan</h3>
<form method="POST" action="{{ route('pengemudi.tasks.confirm',$task) }}" style="margin-top:8px">@csrf
<x-button type="submit" submit-loading>Saya Terima Tugas Ini</x-button>
</form>
</div>
@elseif($task->status === 'confirmed')
<div class="card">
<h3 style="font-size:16px;">Mulai Perjalanan</h3>
<form method="POST" action="{{ route('pengemudi.tasks.depart',$task) }}" style="margin-top:8px">@csrf
<p style="margin-bottom:12px"><label class="form-label">Km Awal *</label>
<input type="number" step="0.1" name="odometer_start" required class="form-control" style="max-width:200px"></p>
<x-button type="submit" submit-loading>Mulai Berangkat</x-button>
</form>
</div>
@elseif($task->status === 'departed')
<div class="card">
<h3 style="font-size:16px;">Selesai Perjalanan</h3>
<form method="POST" action="{{ route('pengemudi.tasks.return',$task) }}" style="margin-top:8px">@csrf
<p style="margin-bottom:12px"><label class="form-label">Km Akhir *</label>
<input type="number" step="0.1" name="odometer_end" required min="{{ $task->odometer_start }}" class="form-control" style="max-width:200px"></p>
<p style="margin-bottom:12px"><label class="form-label">Catatan Kondisi</label>
<textarea name="return_notes" rows="2" class="form-control" style="max-width:500px"></textarea></p>
<x-button type="submit" submit-loading>Selesai</x-button>
</form>
</div>
@endif

@if($task->logs->count() > 0)
<div class="card">
<h3 style="margin-bottom:12px">Riwayat Log</h3>
<table>
<tr><th>Waktu</th><th>Event</th><th>Odometer</th><th>Catatan</th></tr>
@foreach($task->logs as $l)
<tr><td>{{ $l->happened_at->format('d-m-Y H:i') }}</td><td>{{ ['departure' => 'Berangkat', 'return' => 'Kembali', 'note' => 'Catatan'][$l->event_type] ?? $l->event_type }}</td>
<td>{{ $l->odometer ?? '-' }}</td><td>{{ $l->note ?? '-' }}</td></tr>
@endforeach
</table>
</div>
@endif

@endsection
