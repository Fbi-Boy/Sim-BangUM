@extends('layouts.app')
@section('title', 'Laporan Booking Ruangan')

@section('content')
<x-page-hero title="Laporan Booking Ruangan" desc="Semua booking ruangan beserta jadwal dan statusnya." icons="users,room,calendar">
    <x-button :href="route('auditor.reports.index')" variant="secondary">Kembali</x-button>
</x-page-hero>

<x-stat-cards :cards="[
    ['blue', 'Total Booking', $counts->sum(), 'calendar'],
    ['amber', 'Menunggu Persetujuan', $counts->get('submitted', 0), 'clock'],
    ['red', 'Disetujui', $counts->get('approved', 0) + $counts->get('ready', 0), 'room'],
    ['green', 'Selesai', $counts->get('completed', 0), 'check'],
]" />

<div class="table-card">
    <x-table-head title="Daftar Booking" :labels="\App\Models\RoomBooking::STATUS_LABELS" :counts="$counts" placeholder="Cari nomor, ruangan, pemohon..." />
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Ruangan</th><th>Pemohon</th><th>Keperluan</th><th>Jadwal</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($bookings as $r)
            <tr>
                <td><div class="cell-main"><span class="cell-title">{{ $r->room->name ?? '-' }}</span><span class="cell-sub">{{ $r->booking_number }}</span></div></td>
                <td>{{ $r->requester->name ?? '-' }}</td>
                <td>{{ $r->purpose }}</td>
                <td>{{ $r->starts_at?->format('d-m-Y H:i') ?? '-' }}</td>
                <td><span class="badge {{ $r->statusBadge() }}"><span class="dot"></span>{{ $r->statusLabel() }}</span></td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="empty-state"><h3>Tidak ada data</h3><p>Ubah pencarian atau filter.</p></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$bookings" item-label="booking" />
</div>
@endsection
