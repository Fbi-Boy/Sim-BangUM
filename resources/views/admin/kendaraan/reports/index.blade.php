@extends('layouts.app')
@section('title', 'Laporan Kendaraan')

@section('content')
@php use App\Models\VehicleExpense; $rupiah = fn ($value) => VehicleExpense::rupiah($value); @endphp
@include('admin.barang-daerah._print-style')
<x-page-hero title="Laporan Kendaraan" desc="Daftar hasil pemeliharaan per semester dan realisasi pagu setahun, dari bukti yang sudah diverifikasi." icons="car,chart,money" />
<div class="bm-no-print"><x-stat-cards :cards="[
    ['blue', 'Jumlah Kendaraan', $vehicles->count(), 'car'],
    ['amber', 'Servis dan Perbaikan', $rupiah($vehicles->sum('maintenance_cost')), 'clock'],
    ['red', 'BBM', $rupiah($vehicles->sum('fuel_cost')), 'fuel'],
    ['green', 'Pajak, Tol, Lainnya', $rupiah($vehicles->sum('other_cost')), 'money'],
]" /></div>
<div class="bm-print-only bm-heading"><strong>DAFTAR HASIL PEMELIHARAAN KENDARAAN DINAS</strong><br>{{ config('bmd.unit_name') }}<br>Semester {{ $semester === 1 ? 'I' : 'II' }} Tahun {{ $year }}</div>
<div class="table-card">
    <x-table-head :print="false" filter-label="Semester {{ $semester === 1 ? 'I' : 'II' }} {{ $year }}" title="Biaya Semester {{ $semester === 1 ? 'I' : 'II' }} {{ $year }}" :search="false" :fields="['semester', 'year']">
        <x-slot:filter>
            <div><label class="form-label" for="semester">Semester</label><select name="semester" id="semester" class="form-control"><option value="1" @selected($semester === 1)>Semester I</option><option value="2" @selected($semester === 2)>Semester II</option></select></div>
            <div><label class="form-label" for="year">Tahun</label><input type="number" name="year" id="year" class="form-control" min="2000" max="{{ now()->year }}" value="{{ $year }}"></div>
        </x-slot:filter>
        <x-button onclick="window.print()">Cetak</x-button>
    </x-table-head>
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Kendaraan</th><th class="bm-num">Servis & Perbaikan</th><th class="bm-num">BBM</th><th class="bm-num">Pajak, Tol, Lainnya</th><th class="bm-num">Pemeliharaan {{ $year }}</th><th class="bm-num">Pagu Setahun</th></tr></thead>
        <tbody>
        @foreach($vehicles as $v)
            @php $over = $v->annual_budget !== null && $v->budget_used > $v->annual_budget; @endphp
            <tr>
                <td><div class="cell-main"><a href="{{ route('admin.kendaraan.vehicles.card', [$v, 'year' => $year]) }}" style="color:var(--accent); font-weight:600;">{{ $v->license_plate }}</a><span class="cell-sub">{{ $v->make }} {{ $v->model }}</span></div></td>
                <td class="bm-num">{{ $rupiah($v->maintenance_cost) }}</td>
                <td class="bm-num">{{ $rupiah($v->fuel_cost) }}<br><small>{{ number_format((float) $v->fuel_liters, 1, ',', '.') }}{{ $v->monthly_fuel_liters ? ' dari '.number_format($v->monthly_fuel_liters * 6, 0, ',', '.') : '' }} L</small></td>
                <td class="bm-num">{{ $rupiah($v->other_cost) }}</td>
                <td class="bm-num" @if($over) style="color:#dc2626; font-weight:700;" @endif>{{ $rupiah($v->budget_used) }}@if($v->annual_budget)<br><small>{{ round($v->budget_used / $v->annual_budget * 100) }}%</small>@endif</td>
                <td class="bm-num">{{ $v->annual_budget === null ? 'Belum diisi' : $rupiah($v->annual_budget) }}</td>
            </tr>
        @endforeach
        <tr style="font-weight:700;"><td>Jumlah</td><td class="bm-num">{{ $rupiah($vehicles->sum('maintenance_cost')) }}</td><td class="bm-num">{{ $rupiah($vehicles->sum('fuel_cost')) }}</td><td class="bm-num">{{ $rupiah($vehicles->sum('other_cost')) }}</td><td class="bm-num">{{ $rupiah($vehicles->sum('budget_used')) }}</td><td class="bm-num">{{ $rupiah($vehicles->sum('annual_budget')) }}</td></tr>
        </tbody>
    </table></div>
    <div class="table-foot"><span class="foot-info">Semua {{ $vehicles->count() }} kendaraan ditampilkan supaya bisa dicetak utuh</span></div>
</div>
<p style="margin-top:12px; font-size:12px; color:var(--text-muted);">Pagu menghitung servis dan perbaikan. BBM memakai jatah liter per bulan, dan STNK dicatat terpisah. Standar: {{ config('vehicles.standard_source') }}.</p>
@include('admin.barang-daerah._signature')
@endsection
