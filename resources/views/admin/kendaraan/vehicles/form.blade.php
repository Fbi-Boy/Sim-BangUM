@extends('layouts.app')
@php $title = $vehicle->exists ? 'Ubah Kendaraan' : 'Tambah Kendaraan'; @endphp
@section('title', $title)

@section('content')
<x-page-head :title="$title" :desc="$vehicle->exists ? $vehicle->displayName() : 'Isi sesuai STNK agar pengingat pajak dan servis berjalan.'" :back="$vehicle->exists ? route('admin.kendaraan.vehicles.show', $vehicle) : route('admin.kendaraan.vehicles.index')" />
@include('partials.flash')

<form method="POST" class="table-card iv-card form-grid" action="{{ $vehicle->exists ? route('admin.kendaraan.vehicles.update', $vehicle) : route('admin.kendaraan.vehicles.store') }}">
    @csrf
    @if($vehicle->exists) @method('PUT') @endif
    <h3>Identitas</h3>
    <div class="wide"><label class="form-label" for="category">Golongan *</label><select name="category" id="category" class="form-control" required>@foreach(\App\Models\Vehicle::CATEGORY_LABELS as $key => $label)<option value="{{ $key }}" @selected(old('category', $vehicle->category ?? 'operational') === $key)>{{ $label }}</option>@endforeach</select><small class="form-hint">Hanya kendaraan operasional yang bisa ditugaskan untuk permohonan pegawai.</small></div>
    @foreach([
        ['license_plate', 'Nomor polisi *', 'text', 'required maxlength=20'],
        ['manufacture_year', 'Tahun pembuatan', 'number', 'min=1950 max='.(now()->year + 1)],
        ['make', 'Merek *', 'text', 'required maxlength=80'],
        ['model', 'Model *', 'text', 'required maxlength=100'],
        ['passenger_capacity', 'Kapasitas penumpang *', 'number', 'required min=1 max=100'],
        ['item_code', 'Kode barang (BMD)', 'text', 'maxlength=30'],
        ['engine_cc', 'Isi silinder (cc)', 'number', 'min=0 max=20000'],
        ['color', 'Warna', 'text', 'maxlength=40'],
        ['bpkb_number', 'Nomor BPKB', 'text', 'maxlength=50'],
        ['chassis_number', 'Nomor rangka', 'text', 'maxlength=50'],
        ['engine_number', 'Nomor mesin', 'text', 'maxlength=50'],
        ['odometer', 'Km saat ini *', 'number', 'required step=0.1 min='.($vehicle->odometer ?? 0)],
    ] as [$field, $label, $type, $attributes])
        <div><label class="form-label" for="{{ $field }}">{{ $label }}</label><input type="{{ $type }}" name="{{ $field }}" id="{{ $field }}" class="form-control" {{ $attributes }} value="{{ old($field, $vehicle->$field ?? ($field === 'odometer' ? 0 : '')) }}"></div>
    @endforeach
    @if($vehicle->exists)
        <div class="wide"><label class="form-label" for="status">Status *</label>
            <select name="status" id="status" class="form-control" required>
                @foreach(\App\Models\Vehicle::STATUS_LABELS as $key => $label)
                    @if($key !== 'in_use' || $vehicle->status === 'in_use')<option value="{{ $key }}" @selected(old('status', $vehicle->status) === $key)>{{ $label }}</option>@endif
                @endforeach
            </select></div>
    @endif
    <div class="wide"><label class="form-label" for="equipment">Perlengkapan yang melekat</label><input name="equipment" id="equipment" class="form-control" maxlength="500" value="{{ old('equipment', $vehicle->equipment) }}" placeholder="Misalnya ban cadangan, dongkrak, kunci roda, P3K"></div>
    <h3>Anggaran dan BBM</h3>
    <div class="wide"><label class="form-label" for="standard">Isi otomatis dari standar</label><select id="standard" class="form-control">
        <option value="">Pilih kelas kendaraan</option>
        @foreach(config('vehicles.classes') as $class => [$budget, $liters])<option data-budget="{{ $budget }}" data-liters="{{ $liters }}">{{ $class }}: Rp {{ number_format($budget, 0, ',', '.') }}, {{ $liters }} liter</option>@endforeach
    </select><small class="form-hint">Sumber: {{ config('vehicles.standard_source') }}. Angkanya masih bisa diubah.</small></div>
    <div><label class="form-label" for="annual_budget">Pagu pemeliharaan setahun (Rp)</label><input type="number" min="0" step="0.01" name="annual_budget" id="annual_budget" class="form-control" value="{{ old('annual_budget', $vehicle->annual_budget) }}"><small class="form-hint">Servis dan perbaikan. BBM dan STNK dihitung terpisah.</small></div>
    <div><label class="form-label" for="monthly_fuel_liters">Jatah BBM sebulan (liter)</label><input type="number" min="0" max="5000" name="monthly_fuel_liters" id="monthly_fuel_liters" class="form-control" value="{{ old('monthly_fuel_liters', $vehicle->monthly_fuel_liters) }}"></div>
    <div><label class="form-label" for="km_per_liter">Standar km per liter</label><input type="number" min="0.1" step="0.1" name="km_per_liter" id="km_per_liter" class="form-control" value="{{ old('km_per_liter', $vehicle->km_per_liter ?? config('vehicles.km_per_liter')) }}"><small class="form-hint">Bukti yang lebih boros ditandai merah.</small></div>
    <h3>Pengingat</h3>
    @foreach(['tax_due_on' => 'Pajak tahunan jatuh tempo', 'stnk_expires_on' => 'STNK berlaku sampai', 'next_service_on' => 'Servis berikutnya'] as $field => $label)
        <div><label class="form-label" for="{{ $field }}">{{ $label }}</label><input type="date" name="{{ $field }}" id="{{ $field }}" class="form-control" value="{{ old($field, $vehicle->$field?->format('Y-m-d')) }}"></div>
    @endforeach
    <div><label class="form-label" for="next_service_km">Servis pada km</label><input type="number" step="0.1" min="0" name="next_service_km" id="next_service_km" class="form-control" value="{{ old('next_service_km', $vehicle->next_service_km) }}"></div>
    <div class="wide"><label class="form-label" for="notes">Catatan</label><textarea name="notes" id="notes" rows="2" class="form-control">{{ old('notes', $vehicle->notes) }}</textarea></div>
    <div class="form-foot"><x-button type="submit" submit-loading>Simpan</x-button><x-button :href="$vehicle->exists ? route('admin.kendaraan.vehicles.show', $vehicle) : route('admin.kendaraan.vehicles.index')" variant="secondary">Batal</x-button></div>
</form>
<script>
    document.getElementById('standard').addEventListener('change', function () {
        var option = this.selectedOptions[0];
        if (!option.dataset.budget) return;
        document.getElementById('annual_budget').value = option.dataset.budget;
        document.getElementById('monthly_fuel_liters').value = option.dataset.liters;
    });
</script>
@endsection
