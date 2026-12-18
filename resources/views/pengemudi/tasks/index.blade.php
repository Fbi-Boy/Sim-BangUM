@extends('layouts.app')
@section('title', 'Tugas Saya')

@section('content')
<div class="page-head">
    <div>
        <h2>Tugas Saya</h2>
        <p>Penugasan perjalanan kendaraan dinas untuk Anda.</p>
    </div>
</div>
@include('partials.flash')

<div class="table-card">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Tujuan</th><th>Kendaraan</th><th>Jadwal</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($tasks as $t)
                <tr>
                    <td><div class="cell-main"><span class="cell-title">{{ $t->request->destination ?? '-' }}</span><span class="cell-sub">{{ Str::limit($t->request->purpose ?? '-', 70) }}</span></div></td>
                    <td>{{ $t->vehicle->license_plate ?? '-' }}</td>
                    <td>{{ $t->planned_start_at->format('d/m/Y H:i') }}<div class="cell-sub">s/d {{ $t->planned_end_at->format('d/m/Y H:i') }}</div></td>
                    <td><span class="badge badge-{{ $t->statusTone() }}"><span class="dot"></span>{{ $t->statusLabel() }}</span></td>
                    <td class="col-action"><a href="{{ route('pengemudi.tasks.show', $t) }}" class="btn-open">Buka</a></td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty-state"><h3>Belum ada penugasan</h3><p>Tugas dari admin kendaraan akan muncul di sini.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($tasks->total() > 0)<x-pagination :paginator="$tasks" item-label="tugas" />@endif
</div>
@endsection
