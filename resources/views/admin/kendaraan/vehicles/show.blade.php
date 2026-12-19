@extends('layouts.app')
@section('title', 'Detail Kendaraan')

@section('content')
@php
    use App\Models\Vehicle;
    use App\Models\VehicleExpense;
    $rupiah = fn ($value) => 'Rp '.number_format($value, 0, ',', '.');
@endphp
<x-page-head :title="$vehicle->license_plate" :desc="$vehicle->make.' '.$vehicle->model" :back="route('admin.kendaraan.vehicles.index')" back-label="Kembali ke Daftar Kendaraan" :badge="[$vehicle->statusBadge(), $vehicle->statusLabel()]">
    <x-button :href="route('admin.kendaraan.vehicles.card', $vehicle)" variant="secondary">Kartu Pemeliharaan</x-button><x-button :href="route('admin.kendaraan.vehicles.edit', $vehicle)">Ubah Data</x-button>
</x-page-head>
@include('partials.flash')
@if($vehicle->reminders())<div class="alert alert-error" style="margin-bottom:16px;">{{ implode('. ', $vehicle->reminders()) }}.</div>@endif

<div class="iv-grid">
    <div>
        <div class="table-card iv-card">
            <h3>Data Kendaraan</h3>
            <x-detail-rows :rows="[
                'Golongan' => Vehicle::CATEGORY_LABELS[$vehicle->category] ?? null, 'Kode barang' => $vehicle->item_code, 'Tahun' => $vehicle->manufacture_year, 'Isi silinder' => $vehicle->engine_cc ? $vehicle->engine_cc.' cc' : null, 'Warna' => $vehicle->color, 'Nomor BPKB' => $vehicle->bpkb_number, 'Nomor rangka' => $vehicle->chassis_number, 'Nomor mesin' => $vehicle->engine_number, 'Perlengkapan' => $vehicle->equipment, 'Kapasitas' => $vehicle->passenger_capacity ? $vehicle->passenger_capacity.' orang' : null,
                'Km saat ini' => Vehicle::km($vehicle->odometer), 'Pajak tahunan' => $vehicle->tax_due_on?->format('d/m/Y'), 'STNK berlaku sampai' => $vehicle->stnk_expires_on?->format('d/m/Y'),
                'Servis berikutnya' => collect([$vehicle->next_service_on?->format('d/m/Y'), $vehicle->next_service_km !== null ? Vehicle::km($vehicle->next_service_km) : null])->filter()->join(' atau ') ?: null,
                'BBM bulan ini' => number_format($fuelLiters, 1, ',', '.').' liter'.($vehicle->monthly_fuel_liters ? ' dari jatah '.$vehicle->monthly_fuel_liters.' liter' : ''),
                'Pemeliharaan tahun ini' => $rupiah($budgetUsed).($vehicle->annual_budget ? ' dari '.$rupiah($vehicle->annual_budget).' ('.round($budgetUsed / $vehicle->annual_budget * 100).'%)' : ''), 'Catatan' => $vehicle->notes,
            ]" />
        </div>
        @php $tab = request('tab') === 'biaya' ? 'biaya' : 'perjalanan'; @endphp
        <x-table-tabs :active="$tab" :tabs="['perjalanan' => ['Riwayat Perjalanan', $trips->count()], 'biaya' => ['BBM, Servis, dan Pajak', $expenses->count()]]" />
        @if ($tab === 'perjalanan')
        <div class="table-card">
            <div class="table-wrap"><table class="data-table">
                <thead><tr><th>Jadwal</th><th>Tujuan</th><th>Pengemudi</th><th>Jarak</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($trips as $t)
                    <tr><td style="white-space:nowrap;">{{ $t->planned_start_at->format('d-m-Y') }}</td><td><a href="{{ route('admin.kendaraan.requests.show', $t->vehicle_request_id) }}" style="color:var(--accent); font-weight:600;">{{ $t->request->destination }}</a></td><td>{{ $t->driver->name }}</td><td style="white-space:nowrap;">{{ Vehicle::km($t->distance()) }}</td><td><span class="badge badge-{{ $t->statusTone() }}">{{ $t->statusLabel() }}</span></td></tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><h3>Belum ada perjalanan</h3></div></td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
        @else
        <div class="table-card">
            <div class="table-wrap"><table class="data-table">
                <thead><tr><th>Tanggal</th><th>Jenis</th><th>Keterangan</th><th>Km</th><th>Biaya</th></tr></thead>
                <tbody>
                @forelse($expenses as $e)
                    <tr><td style="white-space:nowrap;">{{ $e->spent_on->format('d-m-Y') }}</td><td><strong>{{ VehicleExpense::TYPE_LABELS[$e->type] ?? $e->type }}</strong></td><td><div class="cell-main"><span>{{ $e->description }}{{ $e->liters ? ', '.$e->liters.' L' : '' }}</span><span class="cell-sub">{{ $e->vendor ? $e->vendor.' · ' : '' }}{{ $e->receipt_number ? 'Nota '.$e->receipt_number.' · ' : '' }}{{ $e->recorder->name }}</span>@foreach($e->documents as $doc)<a class="cell-sub" style="color:var(--accent);" href="{{ route('admin.kendaraan.expenses.documents.download', [$e, $doc]) }}">Unduh struk</a>@endforeach</div></td><td style="white-space:nowrap;">{{ Vehicle::km($e->odometer) }}</td><td style="white-space:nowrap;">{{ $rupiah($e->cost) }}</td></tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><h3>Belum ada catatan biaya</h3></div></td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
        @endif
    </div>

    <div>
    <div class="table-card iv-card">
        <h3>Catat Biaya</h3>
        <form method="POST" action="{{ route('admin.kendaraan.vehicles.expenses.store', $vehicle) }}" enctype="multipart/form-data" class="iv-form">
            @csrf
            @include('partials.vehicle-expense-fields', ['types' => array_keys(VehicleExpense::TYPE_LABELS)])
            @foreach(['next_service_on' => ['service', 'Servis berikutnya', 'date'], 'next_service_km' => ['service', 'Servis pada km', 'number'], 'tax_due_on' => ['tax', 'Pajak berikutnya jatuh tempo', 'date'], 'stnk_expires_on' => ['tax', 'STNK baru berlaku sampai', 'date']] as $field => [$for, $label, $type])
                <div data-for="{{ $for }}"><label class="form-label" for="{{ $field }}">{{ $label }}</label><input type="{{ $type }}" @if($type === 'number') step="0.1" min="0" @endif name="{{ $field }}" id="{{ $field }}" class="form-control" value="{{ old($field) }}"></div>
            @endforeach
            @if($vehicle->status === 'maintenance')
                <label style="display:flex; gap:8px; align-items:center; font-size:13px;"><input type="checkbox" name="make_available" value="1" @checked(old('make_available'))> Perawatan selesai, mobil siap dipakai</label>
            @endif
            <x-button type="submit" block>Simpan Catatan</x-button>
        </form>
    </div>
    <div class="table-card iv-card">
        <h3>Dokumen Kendaraan</h3>
        @foreach(Vehicle::DOCUMENT_KINDS as $kind)
            <div style="margin-bottom:14px;"><div class="cell-sub" style="margin-bottom:6px;">{{ $kind }}</div><x-attachments :documents="$documents->get($kind, collect())" :url="fn ($doc) => route('admin.kendaraan.vehicles.documents.download', [$vehicle, $doc])" empty="Belum ada." /></div>
        @endforeach
        <form method="POST" enctype="multipart/form-data" action="{{ route('admin.kendaraan.vehicles.documents.store', $vehicle) }}" class="iv-form">
            @csrf
            <div><label class="form-label" for="kind">Jenis dokumen *</label><select name="kind" id="kind" class="form-control">@foreach(Vehicle::DOCUMENT_KINDS as $kind)<option>{{ $kind }}</option>@endforeach</select></div>
            <input type="file" name="documents[]" class="form-control" required multiple aria-label="File dokumen" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
            <x-button type="submit" variant="soft" block>Unggah</x-button>
        </form>
    </div>
    </div>
</div>
@endsection
