@extends('layouts.app')
@section('title', 'Kegiatan')

@section('content')
@php use App\Models\Event; @endphp
<x-page-hero title="Kegiatan Protokol" desc="Ajukan kegiatan, siapkan acara dan petugas, lalu isi laporan setelah selesai." icons="users,calendar,file" />
@include('partials.flash')
@php $topStatuses = $counts->take(3)->keys(); @endphp
<x-stat-cards :cards="collect([['blue', 'Total Kegiatan', $counts->sum(), 'calendar']])
    ->concat($topStatuses->map(fn ($key, $i) => [['amber', 'green', 'red'][$i], Event::FILTER_LABELS[$key], $counts[$key], ['clock', 'check', 'file'][$i]]))" />

<div class="table-card">
    <x-table-head title="Daftar Kegiatan" :labels="Event::FILTER_LABELS" :counts="$counts" placeholder="Cari kegiatan, tempat, pejabat...">
        <x-button :href="route('admin.protokol.events.create')">Kegiatan Baru</x-button>
    </x-table-head>
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Kegiatan</th><th>Jadwal</th><th>Tempat</th><th>Petugas</th><th>Status</th><th class="col-action">Aksi</th></tr></thead>
        <tbody>
        @forelse($events as $e)
            <tr>
                <td><div class="cell-main"><span class="cell-title">{{ $e->title }}</span><span class="cell-sub">{{ $e->event_number }} · {{ Event::TYPE_LABELS[$e->event_type] ?? $e->event_type }}</span>@if($e->leader)<span class="cell-sub">{{ $e->leader }}</span>@endif</div></td>
                <td>{{ $e->schedule() }}</td>
                <td>{{ $e->place() }}@if($e->roomProblem())<div class="cell-sub" style="color:#dc2626; font-weight:600;">Ruangan dibatalkan</div>@endif</td>
                <td style="white-space:nowrap;">{{ $e->tasks_count ? $e->done_tasks_count.' dari '.$e->tasks_count.' selesai' : '-' }}</td>
                <td><span class="badge {{ $e->statusBadge() }}"><span class="dot"></span>{{ $e->statusLabel() }}</span></td>
                <td class="col-action"><x-button :href="route('admin.protokol.events.show', $e)" variant="soft" size="sm">{{ $e->needsReport() ? 'Isi Laporan' : 'Buka' }}</x-button></td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="empty-state"><h3>Tidak ada kegiatan</h3><p>Buat kegiatan baru atau ubah pencarian.</p></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$events" item-label="kegiatan" />
</div>
@endsection
