@extends('layouts.app')
@section('title', 'Pembayaran Uang')

@section('content')
@php use App\Models\CashRequest; use App\Models\VehicleExpense; @endphp
<x-page-hero title="Pembayaran Uang" desc="Bayar pengajuan yang sudah disetujui Kepala Bagian, lalu periksa LPJ uang panjar." icons="file,money,check" />
@include('partials.flash')
<x-stat-cards :cards="[
    ['blue', 'Total Pengajuan', $counts->sum(), 'file'],
    ['amber', 'Menunggu Pembayaran', $counts->get('approved', 0), 'money'],
    ['red', 'LPJ Perlu Diperiksa', $counts->get('reported', 0), 'clock'],
    ['green', 'Selesai', $counts->get('settled', 0), 'check'],
]" />

<div class="table-card">
    <x-table-head title="Daftar Pembayaran Uang" :labels="$labels" :counts="$counts" placeholder="Cari nomor, keperluan, pengaju..." />
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Pengaju</th><th>Keperluan</th><th>Jumlah</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($requests as $r)
            <tr>
                <td><div class="cell-main"><span class="cell-title">{{ $r->requester->name }}</span><span class="cell-sub">{{ $r->request_number }}</span><span class="cell-sub">Disetujui {{ $r->approver?->name ?? '-' }}</span></div></td>
                <td><div class="cell-main"><span>{{ $r->purpose }}</span><span class="cell-sub">Dasar: {{ $r->basis }}</span>@if($r->needed_on)<span class="cell-sub">Dibutuhkan {{ $r->needed_on->format('d-m-Y') }}</span>@endif @include('partials.request-documents', ['item' => $r]) @if($r->travel)@include('partials.request-documents', ['item' => $r->travel])@if($r->travel->assignment_number)<a href="{{ route('travel-requests.print', $r->travel) }}" style="font-size:12px; font-weight:600; color:var(--accent);">Surat tugas dan rincian biaya</a>@endif @if($r->status !== 'settled' && $r->travel->claimDeadline()->isPast())<span class="cell-sub" style="color:#dc2626; font-weight:600;">Lewat batas pencairan {{ $r->travel->claimDeadline()->format('d-m-Y') }}</span>@endif @endif</div></td>
                <td><div class="cell-main"><span class="cell-title" style="white-space:nowrap;">{{ VehicleExpense::rupiah($r->amount) }}</span><span class="cell-sub">{{ $r->amount == 0 ? 'Tanpa uang muka' : CashRequest::KIND_LABELS[$r->kind] }}</span>@if($r->kind === 'advance' && $r->used_amount !== null)<span class="cell-sub">Terpakai {{ VehicleExpense::rupiah($r->used_amount) }}</span><span class="cell-sub" style="font-weight:600;">{{ $r->differenceLabel() }}</span>@endif @if($r->report_notes)<span class="cell-sub">{{ $r->report_notes }}</span>@endif</div></td>
                <td>
                    <span class="badge {{ $r->statusBadge() }}"><span class="dot"></span>{{ $labels[$r->status] }}</span>
                    @if($r->paid_on)<div class="cell-sub" style="margin-top:5px;">Dibayar {{ $r->paid_on->format('d-m-Y') }}, bukti {{ $r->payment_reference }}</div>@endif
                    @if($r->settlement_reference)<div class="cell-sub">Selisih, bukti {{ $r->settlement_reference }}</div>@endif
                    @if($r->status === 'approved')
                        @include('admin.keuangan._pay-form', ['action' => route('admin.keuangan.cash-requests.pay', $r), 'min' => $r->approved_at])
                    @elseif($r->status === 'reported')
                        <form method="POST" action="{{ route('admin.keuangan.cash-requests.settle', $r) }}" style="display:grid; gap:6px; margin-top:8px;">@csrf<input type="hidden" name="decision" value="accept">
                            @if($r->difference() != 0)<input name="settlement_reference" class="form-control" maxlength="100" required aria-label="Nomor bukti selisih" placeholder="{{ $r->difference() > 0 ? 'Nomor bukti setor sisa' : 'Nomor bukti kurang bayar' }}">@endif
                            <x-button type="submit" variant="success-soft" size="sm">Terima LPJ</x-button>
                        </form>
                        <form method="POST" action="{{ route('admin.keuangan.cash-requests.settle', $r) }}" style="margin-top:6px;" onsubmit="var r = prompt('Apa yang perlu diperbaiki?'); if (!r || !r.trim()) return false; this.rejection_reason.value = r;">@csrf<input type="hidden" name="decision" value="return"><input type="hidden" name="rejection_reason"><x-button type="submit" variant="danger-soft" size="sm" block>Kembalikan</x-button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="empty-state"><h3>Tidak ada pengajuan</h3><p>Pengajuan muncul di sini setelah disetujui Kepala Bagian.</p></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$requests" item-label="pengajuan" />
</div>
@endsection
