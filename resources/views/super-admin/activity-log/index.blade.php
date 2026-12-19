@extends('layouts.app')
@section('title', 'Audit Log')

@section('content')
@php use App\Models\ActivityLog; $filters = request()->only(['q', 'module', 'from', 'to']); @endphp
<x-page-hero title="Audit Log" desc="Siapa melakukan apa dan kapan. Catatan ini tidak bisa diubah atau dihapus." icons="users,pulse,clock" />
@include('partials.flash')
@if($failedToday)<div class="alert alert-error" style="margin-bottom:16px;">Hari ini ada {{ $failedToday }} login gagal atau terkunci. <a href="{{ route('super-admin.activity-log.index', ['module' => 'Login dan password', 'from' => today()->toDateString()]) }}" style="font-weight:700; color:inherit;">Periksa</a></div>@endif
<x-stat-cards :cards="[
    ['blue', 'Total Aktivitas', $totalCount, 'pulse'],
    ['green', 'Aktivitas Hari Ini', $todayCount, 'calendar'],
    ['amber', 'Pengguna Aktif Hari Ini', $activeUsersToday, 'users'],
    ['red', 'Login Gagal Hari Ini', $failedToday, 'shield'],
]" />

<div class="table-card">
    <x-table-head :download="false" title="Daftar Aktivitas" :fields="['module', 'from', 'to']" placeholder="Cari nama, keterangan, alamat IP...">
        <x-slot:filter>
            <div><label class="form-label" for="module">Bagian</label><select name="module" id="module" class="form-control"><option value="">Semua</option>@foreach(array_keys(ActivityLog::MODULES) as $module)<option value="{{ $module }}" @selected(request('module') === $module)>{{ $module }}</option>@endforeach</select></div>
            <div><label class="form-label" for="from">Dari</label><input type="date" name="from" id="from" class="form-control" value="{{ request('from') }}"></div>
            <div><label class="form-label" for="to">Sampai</label><input type="date" name="to" id="to" class="form-control" value="{{ request('to') }}"></div>
        </x-slot:filter>
        <x-button :href="route('super-admin.activity-log.export', $filters)" variant="success-soft">Unduh CSV</x-button>
    </x-table-head>
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Bagian</th><th>Alamat IP</th></tr></thead>
        <tbody>
        @forelse($logs as $log)
            @php $changes = $log->changes(); @endphp
            <tr>
                <td style="white-space:nowrap;">{{ $log->created_at->format('d-m-Y') }}<div class="cell-sub">{{ $log->created_at->format('H:i:s') }}</div></td>
                <td><div class="cell-main"><span class="cell-title">{{ $log->actorName() }}</span>@if($log->actor)<span class="cell-sub">{{ $log->actor->email }}</span>@endif</div></td>
                <td style="max-width:440px; white-space:normal;"><div style="font-weight:600; {{ $log->isWarning() ? 'color:#dc2626;' : 'color:var(--text-main);' }}">{{ $log->verb() }}</div>@if($log->description)<div class="cell-sub" style="overflow-wrap:anywhere;">{{ $log->description }}</div>@endif
                    <details style="margin-top:4px;"><summary style="cursor:pointer; font-size:12px; font-weight:600; color:var(--accent);">Rincian</summary>
                        @foreach($changes as $key => [$old, $new])<div class="cell-sub" style="margin-top:4px; overflow-wrap:anywhere;">{{ $key }}: {{ $old }} &rarr; {{ $new }}</div>@endforeach
                        <div class="cell-sub" style="margin-top:4px;">Kode: {{ $log->action }}{{ $log->subject_type ? ' · '.class_basename($log->subject_type).' #'.$log->subject_id : '' }}</div>
                        <div class="cell-sub" style="margin-top:4px; overflow-wrap:anywhere;">Perangkat: {{ $log->user_agent ?: '-' }}</div>
                    </details></td>
                <td style="white-space:nowrap;">{{ $log->moduleLabel() }}</td>
                <td style="white-space:nowrap;">{{ $log->ip_address ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="empty-state"><h3>Tidak ada aktivitas</h3><p>Ubah pencarian atau rentang tanggal.</p></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$logs" item-label="aktivitas" />
</div>
@endsection
