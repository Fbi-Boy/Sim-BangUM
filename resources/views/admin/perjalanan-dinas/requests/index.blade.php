@extends('layouts.app')
@section('title', 'Permohonan Perjalanan Dinas')

@section('content')
@php use App\Models\OfficialTravelRequest; use App\Models\VehicleExpense; @endphp
<x-page-hero title="Permohonan Perjalanan Dinas" desc="Periksa permohonan, hitung biayanya, lalu teruskan ke Kepala Bagian." icons="file,travel,send" />
@include('partials.flash')
<x-stat-cards :cards="[
    ['blue', 'Total Permohonan', $counts->sum(), 'travel'],
    ['amber', 'Perlu Diperiksa', $counts['submitted'], 'clock'],
    ['red', 'Perlu LPJ', $counts['report'], 'file'],
    ['green', 'Selesai', $counts['completed'], 'check'],
]" />

<div class="table-card">
    <x-table-head title="Daftar Perjalanan Dinas" :labels="OfficialTravelRequest::FILTER_LABELS" :counts="$counts" placeholder="Cari nomor, tujuan, peserta..." />
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Perjalanan</th><th>Peserta</th><th>Jadwal</th><th>Biaya</th><th>Status</th><th class="col-action">Aksi</th></tr></thead>
        <tbody>
        @forelse($requests as $r)
            <tr>
                <td><div class="cell-main"><span class="cell-title">{{ $r->place() }}</span><span class="cell-sub">{{ $r->purpose }}</span><span class="cell-sub">{{ $r->assignment_number ?? $r->request_number }}</span></div></td>
                <td><div class="cell-main"><span>{{ $r->requester->name }}</span>@if($r->participants->count() > 1)<span class="cell-sub">dan {{ $r->participants->count() - 1 }} orang lain</span>@endif</div></td>
                <td>{{ $r->schedule() }}</td>
                <td style="white-space:nowrap;">{{ $r->verified_at ? VehicleExpense::rupiah($r->total($r->reported_at ? 'used' : 'amount')) : '-' }}</td>
                <td><span class="badge {{ $r->statusBadge() }}"><span class="dot"></span>{{ $r->statusLabel() }}</span>@if(in_array($r->status, ['submitted', 'verified'], true) && $r->isTooLate())<div class="cell-sub" style="margin-top:5px; color:#dc2626; font-weight:600;">Jadwal sudah lewat</div>@elseif($r->needsReport() && $r->reportDeadline()->isPast())<div class="cell-sub" style="margin-top:5px; color:#dc2626; font-weight:600;">Terlambat</div>@endif</td>
                <td class="col-action"><x-button :href="route('admin.perjalanan-dinas.requests.show', $r)" variant="soft" size="sm">{{ $r->status === 'submitted' ? 'Periksa' : 'Buka' }}</x-button></td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="empty-state"><h3>Tidak ada permohonan</h3><p>Pengajuan pegawai tampil di sini.</p></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$requests" item-label="permohonan" />
</div>
@endsection
