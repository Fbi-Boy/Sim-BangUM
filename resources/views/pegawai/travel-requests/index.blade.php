@extends('layouts.app')
@section('title', 'Perjalanan Dinas Saya')

@section('content')
@php use App\Models\VehicleExpense; $me = auth()->id(); @endphp
<x-page-hero title="Perjalanan Dinas Saya" desc="Ajukan sebelum berangkat. Setelah kembali, kirim LPJ paling lambat 5 hari kerja." icons="calendar,travel,money" />
@include('partials.flash')
<x-stat-cards :cards="[
    ['blue', 'Total Perjalanan', $counts->sum(), 'travel'],
    ['amber', 'Sedang Diproses', $counts['submitted'] + $counts['verified'], 'clock'],
    ['red', 'Perlu LPJ', $counts['report'], 'file'],
    ['green', 'Selesai', $counts['completed'], 'check'],
]" />

<div class="table-card">
    <x-table-head title="Daftar Perjalanan Saya" :labels="['report' => 'Perlu LPJ'] + \App\Models\OfficialTravelRequest::STATUS_LABELS" :counts="$counts" placeholder="Cari tujuan, keperluan, peserta...">
        <x-button :href="route('pegawai.travel-requests.create')">Ajukan Perjalanan</x-button>
    </x-table-head>
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Perjalanan</th><th>Jadwal</th><th>Biaya</th><th>Status</th><th class="col-action">Aksi</th></tr></thead>
        <tbody>
        @forelse($requests as $r)
            @php $mine = (int) $r->requester_user_id === (int) $me; @endphp
            <tr>
                <td><div class="cell-main"><span class="cell-title">{{ $r->place() }}</span><span class="cell-sub">{{ $r->purpose }}</span><span class="cell-sub">{{ $r->request_number }} · {{ max(1, $r->participants->count()) }} orang{{ $mine ? '' : ' · diajukan '.$r->requester->name }}</span>@include('partials.request-documents', ['item' => $r])</div></td>
                <td>{{ $r->schedule() }}</td>
                <td style="white-space:nowrap;">{{ $r->verified_at ? VehicleExpense::rupiah($r->total($r->reported_at ? 'used' : 'amount')) : '-' }}</td>
                <td><span class="badge {{ $r->statusBadge() }}"><span class="dot"></span>{{ $r->statusLabel() }}</span>@if($r->needsReport())<div class="cell-sub" style="margin-top:5px; {{ $r->reportDeadline()->isPast() ? 'color:#dc2626; font-weight:600;' : '' }}">Batas {{ $r->reportDeadline()->format('d-m-Y') }}</div>@endif @include('partials.rejection-reason', ['item' => $r])</td>
                <td class="col-action"><x-button :href="route('pegawai.travel-requests.show', $r)" variant="soft" size="sm">{{ $mine && $r->needsReport() ? 'Kirim LPJ' : ($mine && $r->status === 'rejected' ? 'Perbaiki' : 'Buka') }}</x-button></td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="empty-state"><h3>Belum ada perjalanan dinas</h3><p>Ajukan perjalanan untuk Anda dan rombongan.</p></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$requests" item-label="perjalanan" />
</div>
@endsection
