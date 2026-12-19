@extends('layouts.app')
@section('title', 'BBM & Biaya Perjalanan')

@section('content')
@php use App\Models\VehicleExpense; @endphp
<x-page-hero title="BBM & Biaya Perjalanan" desc="Kirim struk BBM dan biaya lain selama bertugas. Admin kendaraan memeriksanya, lalu Kasubbag atau Kabag menyetujui pembayarannya." icons="fuel,file,money" />
@include('partials.flash')
<x-stat-cards :cards="[
    ['blue', 'Total Bukti', $counts->sum(), 'file'],
    ['amber', 'Menunggu Verifikasi', $counts->get('submitted', 0), 'clock'],
    ['red', 'Belum Dibayar', $counts->get('approved', 0), 'money'],
    ['green', 'Sudah Dibayar', $counts->get('paid', 0), 'check'],
]" />

<div class="iv-grid">
    <div class="table-card">
        <x-table-head title="Daftar Bukti Biaya" :labels="VehicleExpense::STATUS_LABELS" :counts="$counts" placeholder="Cari tujuan, plat, nomor struk...">
            <x-button href="#form-bukti">Kirim Bukti</x-button>
        </x-table-head>
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Tanggal</th><th>Biaya</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($expenses as $e)
                <tr>
                    <td><div class="cell-main"><span>{{ $e->spent_on->format('d-m-Y') }}</span><span class="cell-sub">{{ $e->assignment->request->destination }} · {{ $e->vehicle->license_plate }}</span></div></td>
                    <td><div class="cell-main"><span class="cell-title">{{ VehicleExpense::rupiah($e->cost) }}</span><span class="cell-sub">{{ VehicleExpense::TYPE_LABELS[$e->type] }}</span><span class="cell-sub">{{ $e->type === 'fuel' ? $e->fuel_type.' '.$e->liters.' L' : $e->description }} · {{ $e->vendor }}</span>@foreach($e->documents as $doc)<a class="cell-sub" style="color:var(--accent);" href="{{ route('pengemudi.expenses.documents.download', [$e, $doc]) }}">Lihat struk</a>@endforeach</div></td>
                    <td><span class="badge {{ $e->statusBadge() }}"><span class="dot"></span>{{ $e->statusLabel() }}</span>@if($e->rejection_reason)<div class="cell-sub" style="margin-top:5px;">{{ $e->rejection_reason }}. Kirim ulang dengan bukti yang benar.</div>@endif @if($e->approver && $e->status !== 'rejected')<div class="cell-sub" style="margin-top:5px;">Disetujui {{ $e->approver->name }}</div>@endif @if($e->status === 'paid')<div class="cell-sub">{{ $e->paid_on->format('d-m-Y') }}, bukti {{ $e->payment_reference }}</div>@endif</td>
                </tr>
            @empty
                <tr><td colspan="3"><div class="empty-state"><h3>Belum ada bukti biaya</h3><p>Bukti yang Anda kirim tampil di sini.</p></div></td></tr>
            @endforelse
            </tbody>
        </table></div>
        <x-pagination :paginator="$expenses" item-label="bukti" />
    </div>
    <div class="table-card iv-card" id="form-bukti">
        <h3>Kirim Bukti</h3>
        @if($trips->isEmpty())
            <p class="iv-text">Bukti bisa dikirim setelah Anda menekan Mulai Berangkat di Tugas Saya, sampai 30 hari setelah kembali.</p>
        @else
            <form method="POST" enctype="multipart/form-data" action="{{ route('pengemudi.expenses.store') }}" class="iv-form">
                @csrf
                <div><label class="form-label" for="vehicle_assignment_id">Perjalanan *</label><select name="vehicle_assignment_id" id="vehicle_assignment_id" class="form-control" required>@foreach($trips as $t)<option value="{{ $t->id }}" @selected(old('vehicle_assignment_id', request('trip')) == $t->id)>{{ $t->request->destination }} · {{ $t->vehicle->license_plate }} · {{ $t->actual_start_at->format('d/m/Y') }}</option>@endforeach</select></div>
                @include('partials.vehicle-expense-fields', ['types' => VehicleExpense::DRIVER_TYPES])
                <x-button type="submit" block>Kirim Bukti</x-button>
            </form>
        @endif
    </div>
</div>
@endsection
