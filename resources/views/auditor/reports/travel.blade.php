@extends('layouts.app')
@section('title', 'Laporan Perjalanan Dinas')

@section('content')
@php use App\Models\VehicleExpense; @endphp
<x-page-hero title="Laporan Perjalanan Dinas" desc="Rencana biaya dibandingkan dengan biaya yang dipertanggungjawabkan." icons="file,travel,money">
    <x-button :href="route('auditor.reports.index')" variant="secondary">Kembali</x-button>
</x-page-hero>

<x-stat-cards :cards="[
    ['blue', 'Total Perjalanan', $counts->sum(), 'travel'],
    ['amber', 'Sedang Diproses', $counts->get('submitted', 0) + $counts->get('verified', 0), 'clock'],
    ['red', 'Disetujui', $counts->get('approved', 0), 'file'],
    ['green', 'Selesai', $counts->get('completed', 0), 'check'],
]" />

<div class="table-card">
    <x-table-head :download="false" title="Daftar Perjalanan" :labels="\App\Models\OfficialTravelRequest::STATUS_LABELS" :counts="$counts" placeholder="Cari nomor, tujuan, pemohon...">
        <x-button :href="route('auditor.export', 'travel-requests')" variant="success-soft">Unduh CSV</x-button>
    </x-table-head>
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Perjalanan</th><th>Pemohon</th><th>Jadwal</th><th>Rencana</th><th>Terpakai</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($requests as $r)
            <tr>
                <td><div class="cell-main"><span class="cell-title">{{ $r->place() }}</span><span class="cell-sub">{{ $r->assignment_number ?? $r->request_number }}</span>@if($r->assignment_number)<a href="{{ route('travel-requests.print', $r) }}" style="font-size:12px; font-weight:600; color:var(--accent);">Surat tugas</a>@endif</div></td>
                <td>{{ $r->requester->name ?? '-' }}</td>
                <td>{{ $r->schedule() }}</td>
                <td style="white-space:nowrap;">{{ $r->verified_at ? VehicleExpense::rupiah($r->total()) : '-' }}</td>
                <td style="white-space:nowrap;">{{ $r->reported_at ? VehicleExpense::rupiah($r->total('used')) : '-' }}</td>
                <td><span class="badge {{ $r->statusBadge() }}"><span class="dot"></span>{{ $r->statusLabel() }}</span></td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="empty-state"><h3>Tidak ada data</h3><p>Belum ada perjalanan dinas.</p></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$requests" item-label="perjalanan" />
</div>
@endsection
