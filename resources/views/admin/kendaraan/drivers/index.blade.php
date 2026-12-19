@extends('layouts.app')
@section('title', 'Pengemudi')

@section('content')
<x-page-hero title="Pengemudi" desc="Masa berlaku SIM dan tugas tiap pengemudi. Akun pengemudi ditambahkan oleh Super Admin." icons="car,users,key" />
@include('partials.flash')
@php $license = $editing?->driverLicense; @endphp
<x-stat-cards :cards="[
    ['blue', 'Total Pengemudi', $counts->sum(), 'users'],
    ['green', 'SIM Berlaku', $counts['valid'], 'check'],
    ['amber', 'Habis dalam 30 Hari', $counts['expiring'], 'clock'],
    ['red', 'Habis / Belum Dicatat', $counts['expired'] + $counts['missing'], 'key'],
]" />

<div class="{{ $editing ? 'iv-grid' : '' }}">
    <div class="table-card">
        <x-table-head title="Daftar Pengemudi" :labels="['valid' => 'SIM berlaku', 'expiring' => 'Habis dalam 30 hari', 'expired' => 'SIM habis', 'missing' => 'SIM belum dicatat']" :counts="$counts" placeholder="Cari nama atau nomor SIM..." />
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Pengemudi</th><th>SIM</th><th>Berlaku Sampai</th><th>Tugas</th><th>Perjalanan {{ now()->year }}</th><th></th></tr></thead>
            <tbody>
            @forelse($drivers as $d)
                @php $sim = $d->driverLicense; $next = $d->drivingAssignments->firstWhere('status', 'departed') ?? $d->drivingAssignments->first(); @endphp
                <tr>
                    <td><strong>{{ $d->name }}</strong></td>
                    <td>@if($sim)<div class="cell-main"><span>{{ $sim->license_type }}</span><span class="cell-sub">{{ $sim->license_number }}</span></div>@else<span class="badge badge-warning">Belum dicatat</span>@endif</td>
                    <td>@if($sim)<span class="badge {{ $sim->expires_on->lt(today()) ? 'badge-danger' : ($sim->expires_on->lte(now()->addDays(30)) ? 'badge-warning' : 'badge-success') }}">{{ $sim->expires_on->format('d/m/Y') }}</span>@else - @endif</td>
                    <td>@if($next)<div class="cell-main"><a href="{{ route('admin.kendaraan.requests.show', $next->vehicle_request_id) }}" style="color:var(--accent); font-weight:600;">{{ $next->request->destination }}</a><span class="cell-sub">{{ $next->statusLabel() }} · {{ $next->planned_start_at->format('d/m/Y') }}</span></div>@else Tidak ada @endif</td>
                    <td>{{ $d->trips_count }}</td>
                    <td class="col-action"><a href="{{ request()->fullUrlWithQuery(['edit' => $d->id]) }}" class="btn-open">{{ $sim ? 'Ubah SIM' : 'Isi SIM' }}</a></td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty-state"><h3>Belum ada akun pengemudi</h3></div></td></tr>
            @endforelse
            </tbody>
        </table></div>
        <x-pagination :paginator="$drivers" item-label="pengemudi" />
    </div>
    @if($editing)
        <div class="table-card iv-card">
            <h3>SIM {{ $editing->name }}</h3>
            <form method="POST" action="{{ route('admin.kendaraan.drivers.update', $editing) }}" class="iv-form">
                @csrf @method('PUT')
                <div><label class="form-label" for="license_type">Golongan *</label><select name="license_type" id="license_type" class="form-control" required>@foreach(\App\Models\DriverLicense::TYPES as $type)<option @selected(old('license_type', $license?->license_type) === $type)>{{ $type }}</option>@endforeach</select></div>
                <div><label class="form-label" for="license_number">Nomor SIM *</label><input name="license_number" id="license_number" class="form-control" required maxlength="50" value="{{ old('license_number', $license?->license_number) }}"></div>
                <div><label class="form-label" for="expires_on">Berlaku sampai *</label><input type="date" name="expires_on" id="expires_on" class="form-control" required value="{{ old('expires_on', $license?->expires_on->format('Y-m-d')) }}"></div>
                <x-button type="submit" block>Simpan</x-button>
                <x-button :href="route('admin.kendaraan.drivers.index')" variant="secondary" block>Batal</x-button>
            </form>
        </div>
    @endif
</div>
@endsection
