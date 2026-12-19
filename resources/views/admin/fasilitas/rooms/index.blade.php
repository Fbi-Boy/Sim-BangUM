@extends('layouts.app')
@section('title', 'Ruangan')

@section('content')
@php use App\Models\Room; @endphp
<x-page-hero title="Ruangan" desc="Data ruangan yang bisa dibooking pegawai beserta jadwal terdekatnya." icons="key,room,users" />
@include('partials.flash')
@php $topStatuses = $counts->take(3)->keys(); @endphp
<x-stat-cards :cards="collect([['blue', 'Total Ruangan', $counts->sum(), 'room']])
    ->concat($topStatuses->map(fn ($key, $i) => [['amber', 'green', 'red'][$i], Room::STATUS_LABELS[$key], $counts[$key], ['check', 'clock', 'cross'][$i]]))" />

<div class="table-card">
    <x-table-head title="Daftar Ruangan" :labels="Room::STATUS_LABELS" :counts="$counts" placeholder="Cari kode, nama, lokasi...">
        <x-button :href="route('admin.fasilitas.rooms.create')">Tambah Ruangan</x-button>
    </x-table-head>
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Ruangan</th><th>Kapasitas</th><th>Booking Terdekat</th><th>Status</th><th class="col-action">Aksi</th></tr></thead>
        <tbody>
        @forelse($rooms as $r)
            @php $next = $r->bookings->first(); @endphp
            <tr>
                <td><div class="cell-main"><span class="cell-title">{{ $r->name }}</span><span class="cell-sub">{{ $r->room_code }} · {{ Room::TYPE_LABELS[$r->room_type] ?? $r->room_type }}{{ $r->location ? ' · '.$r->location : '' }}</span>@if($r->facilities)<span class="cell-sub">{{ $r->facilities }}</span>@endif</div></td>
                <td style="white-space:nowrap;">{{ $r->capacity }} orang</td>
                <td>@if($next)<div class="cell-main"><a href="{{ route('admin.fasilitas.bookings.show', $next) }}" style="color:var(--accent); font-weight:600;">{{ $next->schedule() }}</a><span class="cell-sub">{{ $next->purpose }}{{ $r->bookings->count() > 1 ? ' · +'.($r->bookings->count() - 1).' lagi' : '' }}</span></div>@else<span class="cell-sub">Kosong</span>@endif</td>
                <td><span class="badge {{ $r->statusBadge() }}"><span class="dot"></span>{{ $r->statusLabel() }}</span>@if($r->status === 'maintenance' && $next)<div class="cell-sub" style="margin-top:5px; color:#dc2626; font-weight:600;">{{ $r->bookings->count() }} booking perlu dipindah</div>@endif</td>
                <td class="col-action"><div style="display:inline-flex; gap:6px;">
                    @if($r->status === 'maintenance')<form method="POST" action="{{ route('admin.fasilitas.rooms.reopen', $r) }}">@csrf<x-button type="submit" variant="success-soft" size="sm">Buka Kembali</x-button></form>@endif
                    <x-button :href="route('admin.fasilitas.rooms.edit', $r)" variant="soft" size="sm">Ubah</x-button>
                </div></td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="empty-state"><h3>Tidak ada ruangan</h3><p>Tambahkan ruangan atau ubah pencarian.</p></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$rooms" item-label="ruangan" />
</div>
@endsection
