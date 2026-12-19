@extends('layouts.app')
@section('title', 'Booking Ruangan')

@section('content')
@php use App\Models\RoomBooking; @endphp
<x-page-hero title="Booking Ruangan" desc="Siapkan ruangan yang sudah disetujui, lalu periksa setelah dipakai." icons="calendar,room,check" />
@include('partials.flash')
<x-stat-cards :cards="[
    ['blue', 'Total Booking', $counts->sum(), 'calendar'],
    ['amber', 'Perlu Disiapkan', $counts['approved'], 'clock'],
    ['green', 'Siap Dipakai', $counts['ready'], 'check'],
    ['red', 'Perlu Diperiksa', $counts['check'], 'room'],
]" />

<div class="table-card">
    <x-table-head title="Daftar Booking Ruangan" :labels="RoomBooking::FILTER_LABELS" :counts="$counts" placeholder="Cari nomor, ruangan, pemohon..." />
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Ruangan</th><th>Keperluan</th><th>Jadwal</th><th>Status</th><th class="col-action">Aksi</th></tr></thead>
        <tbody>
        @forelse($bookings as $b)
            <tr>
                <td><div class="cell-main"><span class="cell-title">{{ $b->room->name }}</span><span class="cell-sub">{{ $b->booking_number }}</span></div></td>
                <td><div class="cell-main"><span>{{ $b->purpose }}</span><span class="cell-sub">{{ $b->requester->name }} · {{ $b->attendee_count }} orang</span>@if($b->needs)<span class="cell-sub">Kebutuhan: {{ $b->needs }}</span>@endif</div></td>
                <td>{{ $b->schedule() }}</td>
                <td><span class="badge {{ $b->statusBadge() }}"><span class="dot"></span>{{ $b->statusLabel() }}</span>@if($b->isHolding() && ! $b->needsCheck() && $b->room->status !== 'active')<div class="cell-sub" style="margin-top:5px; color:#dc2626; font-weight:600;">Ruangan dirawat, pindahkan</div>@endif</td>
                <td class="col-action"><div style="display:inline-flex; gap:6px;">
                    @if($b->status === 'approved' && $b->starts_at->isFuture() && $b->room->status === 'active')<form method="POST" action="{{ route('admin.fasilitas.bookings.prepare', $b) }}">@csrf<x-button type="submit" variant="success-soft" size="sm">Tandai Siap</x-button></form>@endif
                    <x-button :href="route('admin.fasilitas.bookings.show', $b)" variant="soft" size="sm">{{ $b->needsCheck() ? 'Periksa' : 'Buka' }}</x-button>
                </div></td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="empty-state"><h3>Tidak ada booking</h3><p>Booking pegawai tampil di sini.</p></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$bookings" item-label="booking" />
</div>
@endsection
