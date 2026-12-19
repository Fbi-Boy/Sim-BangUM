@extends('layouts.app')
@section('title', 'Laporan ATK')

@section('content')
<x-page-hero title="Laporan ATK" desc="Semua permintaan alat tulis kantor beserta statusnya." icons="file,box,send">
    <x-button :href="route('auditor.reports.index')" variant="secondary">Kembali</x-button>
</x-page-hero>

<x-stat-cards :cards="[
    ['blue', 'Total Permintaan', $counts->sum(), 'box'],
    ['amber', 'Menunggu Persetujuan', $counts->get('submitted', 0), 'clock'],
    ['red', 'Siap Dikeluarkan', $counts->get('approved', 0), 'file'],
    ['green', 'Dikeluarkan', $counts->get('issued', 0), 'check'],
]" />

<div class="table-card">
    <x-table-head :download="false" title="Daftar Permintaan ATK" :labels="\App\Models\StockRequest::STATUS_LABELS" :counts="$counts" placeholder="Cari nomor, pemohon, item...">
        <x-button :href="route('auditor.export', 'stock-requests')" variant="success-soft">Unduh CSV</x-button>
    </x-table-head>
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Permintaan</th><th>Pemohon</th><th>Item</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($requests as $r)
            <tr>
                <td><div class="cell-main"><span class="cell-title">{{ $r->purpose }}</span><span class="cell-sub">{{ $r->request_number }}</span></div></td>
                <td>{{ $r->requester->name ?? '-' }}</td>
                <td>@foreach($r->items as $it)<div>{{ $it->supplyItem->name ?? '-' }} x{{ (float) $it->requested_quantity }}</div>@endforeach</td>
                <td><span class="badge badge-{{ ['submitted' => 'warning', 'approved' => 'info', 'issued' => 'success'][$r->status] ?? 'danger' }}"><span class="dot"></span>{{ \App\Models\StockRequest::STATUS_LABELS[$r->status] ?? $r->status }}</span></td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="empty-state"><h3>Tidak ada data</h3><p>Ubah pencarian atau filter.</p></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$requests" item-label="permintaan" />
</div>
@endsection
