@extends('layouts.app')
@section('title', 'Pembayaran Biaya Kendaraan')

@section('content')
@php use App\Models\VehicleExpense; @endphp
<x-page-hero title="Pembayaran Biaya Kendaraan" desc="BBM, servis, dan biaya lain yang sudah diperiksa admin kendaraan dan disetujui pejabat." icons="car,money,check" />
@include('partials.flash')
<x-stat-cards :cards="[
    ['blue', 'Total Biaya', $counts->sum(), 'car'],
    ['amber', 'Belum Dibayar', $counts->get('approved', 0), 'money'],
    ['green', 'Sudah Dibayar', $counts->get('paid', 0), 'check'],
]" />

<div class="table-card">
    <x-table-head title="Daftar Pembayaran Kendaraan" :labels="$labels" :counts="$counts" placeholder="Cari plat, pencatat, nomor struk..." />
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Tanggal</th><th>Kendaraan</th><th>Biaya</th><th>Bukti</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($expenses as $e)
            <tr>
                <td style="white-space:nowrap;">{{ $e->spent_on->format('d-m-Y') }}</td>
                <td><div class="cell-main"><span class="cell-title">{{ $e->vehicle->license_plate }}</span><span class="cell-sub">{{ $e->recorder->name }}</span></div></td>
                <td><div class="cell-main"><span class="cell-title">{{ VehicleExpense::rupiah($e->cost) }}</span><span class="cell-sub">{{ VehicleExpense::TYPE_LABELS[$e->type] }}</span><span class="cell-sub">{{ $e->type === 'fuel' ? $e->fuel_type.' '.$e->liters.' L' : $e->description }}</span></div></td>
                <td><div class="cell-main"><span>{{ $e->vendor ?? '-' }}</span>@if($e->receipt_number)<span class="cell-sub">No. {{ $e->receipt_number }}</span>@endif @include('partials.request-documents', ['item' => $e]) @if($e->no_receipt_reason)<span class="cell-sub" style="color:#b45309;">Tanpa struk: {{ $e->no_receipt_reason }}</span>@endif</div></td>
                <td>
                    <span class="badge {{ $e->statusBadge() }}"><span class="dot"></span>{{ $e->statusLabel() }}</span>
                    <div class="cell-sub" style="margin-top:5px;">Disetujui {{ $e->approver?->name ?? '-' }}</div>
                    @if($e->status === 'paid')<div class="cell-sub">{{ $e->paid_on->format('d-m-Y') }}, bukti {{ $e->payment_reference }}</div>
                    @else @include('admin.keuangan._pay-form', ['action' => route('admin.keuangan.vehicle-payments.pay', $e), 'min' => $e->spent_on]) @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="empty-state"><h3>Tidak ada biaya</h3><p>Biaya muncul di sini setelah disetujui Kasubbag atau Kabag.</p></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$expenses" item-label="biaya" />
</div>
@endsection
