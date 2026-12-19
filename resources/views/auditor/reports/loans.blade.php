@extends('layouts.app')
@section('title', 'Laporan Peminjaman Aset')

@section('content')
<x-page-hero title="Laporan Peminjaman Aset" desc="Semua peminjaman aset beserta tanggal dan statusnya." icons="users,box,calendar">
    <x-button :href="route('auditor.reports.index')" variant="secondary">Kembali</x-button>
</x-page-hero>

<x-stat-cards :cards="[
    ['blue', 'Total Peminjaman', $counts->sum(), 'box'],
    ['amber', 'Menunggu Persetujuan', $counts->get('submitted', 0), 'clock'],
    ['red', 'Sedang Dipinjam', $counts->get('issued', 0), 'send'],
    ['green', 'Dikembalikan', $counts->get('returned', 0), 'check'],
]" />

<div class="table-card">
    <x-table-head :download="false" title="Daftar Peminjaman" :labels="\App\Models\AssetLoan::STATUS_LABELS" :counts="$counts" placeholder="Cari nomor, aset, pemohon...">
        <x-button :href="route('auditor.export', 'asset-loans')" variant="success-soft">Unduh CSV</x-button>
    </x-table-head>
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Aset</th><th>Pemohon</th><th>Mulai</th><th>Kembali</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($loans as $r)
            <tr>
                <td><div class="cell-main"><span class="cell-title">{{ $r->asset->name ?? '-' }}</span><span class="cell-sub">{{ $r->loan_number }}</span></div></td>
                <td>{{ $r->requester->name ?? '-' }}</td>
                <td>{{ $r->starts_at?->format('d-m-Y') ?? '-' }}</td>
                <td>{{ $r->expected_return_at?->format('d-m-Y') ?? '-' }}</td>
                <td><span class="badge {{ $r->statusBadge() }}"><span class="dot"></span>{{ $r->statusLabel() }}</span></td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="empty-state"><h3>Tidak ada data</h3><p>Ubah pencarian atau filter.</p></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$loans" item-label="peminjaman" />
</div>
@endsection
