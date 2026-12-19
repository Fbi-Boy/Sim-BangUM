@extends('layouts.app')
@section('title', 'Booking Ruangan Saya')

@section('content')
@php
    $hints = ['submitted' => 'Menunggu keputusan Kasubbag atau Kabag', 'approved' => 'Disetujui, ruangan sedang disiapkan', 'ready' => 'Ruangan sudah ditata'];
    $labels = ['approved' => 'Disetujui'];
@endphp
<x-page-hero title="Booking Ruangan Saya" desc="Batalkan booking yang tidak jadi dipakai supaya ruangannya bisa dipakai orang lain." icons="users,room,calendar" />
@include('partials.flash')
<x-stat-cards :cards="[
    ['blue', 'Total Booking', $counts->sum(), 'calendar'],
    ['amber', 'Menunggu Persetujuan', $counts['submitted'], 'clock'],
    ['green', 'Disetujui', $counts['approved'] + $counts['ready'], 'check'],
]" />

<div class="table-card">
    <x-table-head title="Daftar Booking Saya" :labels="['check' => 'Sudah Dipakai', 'approved' => 'Disetujui'] + \App\Models\RoomBooking::STATUS_LABELS" :counts="$counts" placeholder="Cari ruangan atau keperluan...">
        <x-button :href="route('pegawai.room-bookings.create')">Ajukan Booking</x-button>
    </x-table-head>
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Ruangan</th><th>Jadwal</th><th>Status</th><th class="col-action">Aksi</th></tr></thead>
        <tbody>
        @forelse($bookings as $b)
            <tr>
                <td><div class="cell-main"><span class="cell-title">{{ $b->room->name ?? '-' }}</span><span class="cell-sub">{{ $b->purpose }}</span><span class="cell-sub">{{ $b->booking_number }}{{ $b->room?->location ? ' · '.$b->room->location : '' }}</span>@include('partials.request-documents', ['item' => $b])</div></td>
                <td>{{ $b->schedule() }}</td>
                <td><span class="badge {{ $b->needsCheck() ? 'badge-muted' : $b->statusBadge() }}"><span class="dot"></span>{{ $b->needsCheck() ? 'Sudah Dipakai' : ($labels[$b->status] ?? $b->statusLabel()) }}</span>@if($b->ends_at->isFuture() && isset($hints[$b->status]))<div class="cell-sub" style="margin-top:5px;">{{ $hints[$b->status] }}</div>@endif @if($b->move_note)<div class="cell-sub" style="margin-top:5px; color:#b45309;">{{ $b->move_note }}</div>@endif @include('partials.rejection-reason', ['item' => $b])</td>
                <td class="col-action">@if($b->canBeCancelledByRequester())<form method="POST" action="{{ route('pegawai.room-bookings.cancel', $b) }}" onsubmit="return confirm('Batalkan booking ini?');">@csrf<x-button type="submit" variant="danger-soft" size="sm">Batalkan</x-button></form>@else<span class="cell-sub">-</span>@endif</td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="empty-state"><h3>Belum ada booking</h3><p>Ajukan booking ruangan untuk rapat atau kegiatan Anda.</p></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$bookings" item-label="booking" />
</div>
@endsection
