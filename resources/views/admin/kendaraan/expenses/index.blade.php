@extends('layouts.app')
@section('title', 'BBM & Biaya Kendaraan')

@section('content')
@php use App\Models\VehicleExpense; @endphp
<x-page-hero title="BBM & Biaya Kendaraan" desc="Cocokkan bukti. Setelah itu Kasubbag atau Kabag menyetujui dan bendahara membayar." icons="car,fuel,money" />
@include('partials.flash')
<x-stat-cards :cards="[
    ['blue', 'Total Catatan', $counts->sum(), 'file'],
    ['amber', 'Menunggu Verifikasi', $counts['submitted'], 'clock'],
    ['red', 'Belum Dibayar', $counts['approved'], 'money'],
    ['green', 'Sudah Dibayar', $counts['paid'], 'check'],
]" />

<div class="table-card">
    <x-table-head title="Daftar BBM dan Biaya" :labels="VehicleExpense::STATUS_LABELS" :counts="$counts" placeholder="Cari plat, pengemudi, nomor struk..." />
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Tanggal</th><th>Kendaraan</th><th>Biaya</th><th>Bukti</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($expenses as $e)
            @php $efficiency = $e->efficiency(); $standard = $e->vehicle->km_per_liter; $quota = $e->type === 'fuel' ? $e->vehicle->monthly_fuel_liters : null; $used = $quota ? $e->vehicle->fuelLitersIn($e->spent_on) : 0; @endphp
            <tr>
                <td style="white-space:nowrap;">{{ $e->spent_on->format('d-m-Y') }}</td>
                <td><div class="cell-main"><a href="{{ route('admin.kendaraan.vehicles.show', $e->vehicle_id) }}" style="color:var(--accent); font-weight:600; white-space:nowrap;">{{ $e->vehicle->license_plate }}</a><span class="cell-sub">{{ $e->recorder->name }}{{ $e->assignment ? ' · '.$e->assignment->request->destination : '' }}</span></div></td>
                <td><div class="cell-main"><span class="cell-title">{{ VehicleExpense::rupiah($e->cost) }}</span><span class="cell-sub">{{ VehicleExpense::TYPE_LABELS[$e->type] }}</span><span class="cell-sub">{{ $e->type === 'fuel' ? $e->fuel_type.' '.$e->liters.' L, km '.number_format($e->odometer, 0, ',', '.') : $e->description }}</span>@if($efficiency !== null)<span class="cell-sub" @if($standard && $efficiency < $standard) style="color:#dc2626; font-weight:600;" @endif>{{ $efficiency }} km per liter{{ $standard ? ' (standar '.$standard.')' : '' }}</span>@endif @if($quota)<span class="cell-sub" @if($used > $quota) style="color:#dc2626; font-weight:600;" @endif>{{ number_format($used, 0, ',', '.') }} dari {{ $quota }} L pada {{ $e->spent_on->format('m/Y') }}</span>@endif</div></td>
                <td><div class="cell-main"><span>{{ $e->vendor ?? '-' }}</span>@if($e->receipt_number)<span class="cell-sub">No. {{ $e->receipt_number }}</span>@endif @foreach($e->documents as $doc)<a class="cell-sub" style="color:var(--accent);" href="{{ route('admin.kendaraan.expenses.documents.download', [$e, $doc]) }}">Unduh struk</a>@endforeach @if($e->no_receipt_reason)<span class="cell-sub" style="color:#b45309;">Tanpa struk: {{ $e->no_receipt_reason }}</span>@endif</div></td>
                <td><span class="badge {{ $e->statusBadge() }}"><span class="dot"></span>{{ $e->statusLabel() }}</span>@if($e->rejection_reason)<div class="cell-sub" style="margin-top:5px;">{{ $e->rejection_reason }}</div>@endif @if($e->approver && $e->status !== 'rejected')<div class="cell-sub" style="margin-top:5px;">Disetujui {{ $e->approver->name }}</div>@endif @if($e->status === 'paid')<div class="cell-sub">{{ $e->paid_on->format('d-m-Y') }}, bukti {{ $e->payment_reference }}</div>@endif
                @if($e->status === 'submitted')
                    <div style="display:flex; gap:6px; margin-top:8px;">
                        <form method="POST" action="{{ route('admin.kendaraan.expenses.decide', $e) }}">@csrf<input type="hidden" name="decision" value="verify"><x-button type="submit" variant="success-soft" size="sm">Verifikasi</x-button></form>
                        <form method="POST" action="{{ route('admin.kendaraan.expenses.decide', $e) }}" onsubmit="var r = prompt('Alasan bukti ditolak?'); if (!r || !r.trim()) return false; this.rejection_reason.value = r;">@csrf<input type="hidden" name="decision" value="reject"><input type="hidden" name="rejection_reason"><x-button type="submit" variant="danger-soft" size="sm">Tolak</x-button></form>
                    </div>
                @endif</td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="empty-state"><h3>Belum ada catatan biaya</h3><p>Bukti dari pengemudi dan catatan admin tampil di sini.</p></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$expenses" item-label="catatan" />
</div>
@endsection
