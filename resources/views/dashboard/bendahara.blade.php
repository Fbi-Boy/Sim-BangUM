@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
@php
    use App\Models\CashRequest; use App\Models\VehicleExpense;
    $cash = fn ($status) => CashRequest::where('status', $status);
    $cards = [
        ['Pengajuan uang perlu dibayar', $cash('approved')->count(), VehicleExpense::rupiah($cash('approved')->sum('amount')), 'amber', route('admin.keuangan.cash-requests.index', ['status' => 'approved'])],
        ['LPJ perlu diperiksa', $cash('reported')->count(), VehicleExpense::rupiah($cash('reported')->sum('used_amount')), 'blue', route('admin.keuangan.cash-requests.index', ['status' => 'reported'])],
        ['Panjar belum ada LPJ', $cash('paid')->count(), VehicleExpense::rupiah($cash('paid')->sum('amount')), 'red', route('admin.keuangan.cash-requests.index', ['status' => 'paid'])],
        ['Biaya kendaraan perlu dibayar', VehicleExpense::where('status', 'approved')->count(), VehicleExpense::rupiah(VehicleExpense::where('status', 'approved')->sum('cost')), 'green', route('admin.keuangan.vehicle-payments.index', ['status' => 'approved'])],
    ];
@endphp
<div class="page-head"><div><h2>Halo, {{ auth()->user()->name }}</h2><p>Ringkasan pembayaran dan pertanggungjawaban yang menunggu Anda.</p></div></div>
@include('partials.flash')
<div class="stat-grid" style="grid-template-columns:repeat(auto-fit, minmax(230px, 1fr));">
    @foreach($cards as [$label, $count, $total, $color, $url])
        <a href="{{ $url }}" class="stat-card" style="text-decoration:none; color:inherit;">
            <div class="stat-ico {{ $color }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="13" rx="2.5"/><circle cx="12" cy="12.5" r="2.6"/><path d="M6 10v.01M18 15v.01"/></svg></div>
            <div><div class="stat-val">{{ $count }}</div><div class="stat-lbl">{{ $label }} <small>{{ $total }}</small></div></div>
        </a>
    @endforeach
</div>
@endsection
