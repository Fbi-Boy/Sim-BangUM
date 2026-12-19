@extends('layouts.app')
@section('title', 'Kartu Pemeliharaan')

@section('content')
@php use App\Models\Vehicle; use App\Models\VehicleExpense; $rupiah = fn ($value) => VehicleExpense::rupiah($value); @endphp
@include('admin.barang-daerah._print-style')
<x-page-head :title="'Kartu Pemeliharaan '.$vehicle->license_plate" :desc="'Tahun '.$year.', dari bukti yang sudah diverifikasi.'" :back="route('admin.kendaraan.vehicles.show', $vehicle)" back-label="Kembali ke Detail Kendaraan">
    <x-button onclick="window.print()">Cetak</x-button>
</x-page-head>
<div class="bm-print-only bm-heading"><strong>KARTU PEMELIHARAAN KENDARAAN DINAS</strong><br>{{ config('bmd.unit_name') }}<br>Tahun {{ $year }}</div>
<div class="table-card bm-card"><dl class="bm-rows">
    @foreach(['Nama barang' => $vehicle->make.' '.$vehicle->model, 'Nomor polisi' => $vehicle->license_plate, 'Kode barang' => $vehicle->item_code, 'Tahun' => $vehicle->manufacture_year, 'Isi silinder' => $vehicle->engine_cc ? $vehicle->engine_cc.' cc' : null, 'Nomor rangka' => $vehicle->chassis_number, 'Nomor mesin' => $vehicle->engine_number, 'Km terakhir' => Vehicle::km($vehicle->odometer)] as $label => $value)
        <div class="bm-row"><dt>{{ $label }}</dt><dd>{{ $value ?? '-' }}</dd></div>
    @endforeach
</dl></div>
<div class="table-card" style="margin-bottom:20px;">
    <h3 class="bm-title">Pemeliharaan</h3>
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Tanggal</th><th>Pekerjaan</th><th>Barang / Bahan</th><th>Pelaksana</th><th>Nomor Nota</th><th class="bm-num">Km</th><th class="bm-num">Biaya</th></tr></thead>
        <tbody>
        @forelse($maintenance as $e)
            <tr><td>{{ $e->spent_on->format('d-m-Y') }}</td><td>{{ $e->description }}</td><td>{{ $e->materials ?? '-' }}</td><td>{{ $e->vendor ?? '-' }}</td><td>{{ $e->receipt_number ?? '-' }}</td><td class="bm-num">{{ Vehicle::km($e->odometer) }}</td><td class="bm-num">{{ $rupiah($e->cost) }}</td></tr>
        @empty
            <tr><td colspan="7">Belum ada pemeliharaan pada tahun ini.</td></tr>
        @endforelse
        <tr style="font-weight:700;"><td colspan="6">Jumlah</td><td class="bm-num">{{ $rupiah($maintenance->sum('cost')) }}</td></tr>
        </tbody>
    </table></div>
</div>
<div class="table-card">
    <h3 class="bm-title">Pengisian BBM</h3>
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Tanggal</th><th>Jenis</th><th>SPBU</th><th>Nomor Struk</th><th class="bm-num">Km</th><th class="bm-num">Liter</th><th class="bm-num">Biaya</th></tr></thead>
        <tbody>
        @forelse($fuel as $e)
            <tr><td>{{ $e->spent_on->format('d-m-Y') }}</td><td>{{ $e->fuel_type }}</td><td>{{ $e->vendor }}</td><td>{{ $e->receipt_number ?? ($e->no_receipt_reason ? 'Surat pernyataan' : '-') }}</td><td class="bm-num">{{ Vehicle::km($e->odometer) }}</td><td class="bm-num">{{ $e->liters }}</td><td class="bm-num">{{ $rupiah($e->cost) }}</td></tr>
        @empty
            <tr><td colspan="7">Belum ada pengisian BBM pada tahun ini.</td></tr>
        @endforelse
        <tr style="font-weight:700;"><td colspan="5">Jumlah</td><td class="bm-num">{{ $fuel->sum('liters') }}</td><td class="bm-num">{{ $rupiah($fuel->sum('cost')) }}</td></tr>
        </tbody>
    </table></div>
</div>
@include('admin.barang-daerah._signature')
@endsection
