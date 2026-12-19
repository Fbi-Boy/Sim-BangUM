@extends('layouts.app')
@section('title', 'Laporan Kendaraan')

@section('content')
<x-page-hero title="Laporan Kendaraan" desc="Semua permohonan kendaraan dinas beserta statusnya." icons="calendar,car,check">
    <x-button :href="route('auditor.reports.index')" variant="secondary">Kembali</x-button>
</x-page-hero>

<x-stat-cards :cards="[
    ['blue', 'Total Permohonan', $counts->sum(), 'car'],
    ['amber', 'Menunggu Persetujuan', $counts->get('submitted', 0), 'clock'],
    ['red', 'Ditugaskan', $counts->get('assigned', 0), 'key'],
    ['green', 'Selesai', $counts->get('completed', 0), 'check'],
]" />

<div class="table-card">
    <x-table-head :download="false" title="Daftar Permohonan" :labels="\App\Models\VehicleRequest::STATUS_LABELS" :counts="$counts" placeholder="Cari nomor, tujuan, pemohon, plat...">
        <x-button :href="route('auditor.export', 'vehicle-requests')" variant="success-soft">Unduh CSV</x-button>
    </x-table-head>
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Tujuan</th><th>Pemohon</th><th>Berangkat</th><th>Kendaraan</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($requests as $r)
            <tr>
                <td><div class="cell-main"><span class="cell-title">{{ $r->destination }}</span><span class="cell-sub">{{ $r->request_number }}</span></div></td>
                <td>{{ $r->requester->name ?? '-' }}</td>
                <td>{{ $r->starts_at?->format('d-m-Y H:i') ?? '-' }}</td>
                <td>{{ $r->vehicle->license_plate ?? '-' }}</td>
                <td><span class="badge {{ $r->statusBadge() }}"><span class="dot"></span>{{ $r->statusLabel() }}</span></td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="empty-state"><h3>Tidak ada data</h3><p>Ubah pencarian atau filter.</p></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$requests" item-label="permohonan" />
</div>
@endsection
