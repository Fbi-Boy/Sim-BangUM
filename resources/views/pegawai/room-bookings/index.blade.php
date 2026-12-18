@extends('layouts.app')
@section('title', 'Booking Ruangan Saya')

@section('content')
@php
    $labels = ['submitted' => ['Diajukan', 'warning'], 'approved' => ['Disetujui', 'info'], 'in_use' => ['Dipakai', 'info'], 'completed' => ['Selesai', 'success'], 'rejected' => ['Ditolak', 'danger'], 'cancelled' => ['Dibatalkan', 'danger']];
@endphp
<div class="page-head">
    <div>
        <h2>Booking Ruangan Saya</h2>
        <p>Pengajuan pemakaian ruangan dan status persetujuannya.</p>
    </div>
    <x-button :href="route('pegawai.room-bookings.create')">Ajukan Booking</x-button>
</div>
@include('partials.flash')

<div class="table-card">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Nomor</th><th>Ruangan</th><th>Jadwal</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($bookings as $b)
                @php [$label, $tone] = $labels[$b->status] ?? [Str::headline($b->status), 'muted']; @endphp
                <tr>
                    <td>{{ $b->booking_number }}</td>
                    <td><div class="cell-main"><span class="cell-title">{{ $b->room->name ?? '-' }}</span><span class="cell-sub">{{ $b->purpose }}</span></div></td>
                    <td>{{ $b->starts_at->format('d/m/Y H:i') }}<div class="cell-sub">s/d {{ $b->ends_at->format('d/m/Y H:i') }}</div></td>
                    <td><span class="badge badge-{{ $tone }}"><span class="dot"></span>{{ $label }}</span>@include('partials.rejection-reason', ['item' => $b])@include('partials.request-documents', ['item' => $b])</td>
                </tr>
            @empty
                <tr><td colspan="4"><div class="empty-state"><h3>Belum ada booking</h3><p>Ajukan booking ruangan untuk rapat atau kegiatan Anda.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($bookings->total() > 0)<x-pagination :paginator="$bookings" item-label="booking" />@endif
</div>
@endsection
