@extends('layouts.app')
@section('title', 'Tugas Saya')

@section('content')
<x-page-hero title="Tugas Saya" desc="Penugasan perjalanan kendaraan dinas untuk Anda." icons="calendar,car,clock" />
@include('partials.flash')

<x-stat-cards :cards="[
    ['blue', 'Total Tugas', $counts->sum(), 'car'],
    ['amber', 'Tugas Baru', $counts->get('assigned', 0) + $counts->get('confirmed', 0), 'clock'],
    ['red', 'Dalam Perjalanan', $counts->get('departed', 0), 'travel'],
    ['green', 'Selesai', $counts->get('returned', 0), 'check'],
]" />

<div class="table-card">
    <x-table-head title="Daftar Tugas Perjalanan" :labels="collect(\App\Models\VehicleAssignment::STATUS_LABELS)->except('overdue')->map(fn ($label) => $label[0])" :counts="$counts" placeholder="Cari tujuan atau plat..." />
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
    <x-pagination :paginator="$tasks" item-label="tugas" />
</div>
@endsection
