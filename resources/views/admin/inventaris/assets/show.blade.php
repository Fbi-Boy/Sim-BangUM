@extends('layouts.app')
@section('title', 'Detail Aset')

@section('content')
<x-page-head :title="$asset->name" :desc="$asset->asset_code" :back="route('admin.inventaris.assets.index')" back-label="Kembali ke Daftar Aset" :badge="[$asset->statusBadge(), $asset->statusLabel()]">
    <x-button :href="route('admin.inventaris.assets.edit', $asset)">Ubah Aset</x-button>
</x-page-head>
@include('partials.flash')

<div class="table-card iv-card">
    <h3>Informasi Aset</h3>
    <x-detail-rows :rows="['Kategori' => $asset->category->name ?? '-', 'Merek' => $asset->brand ?? '-', 'Catatan' => $asset->notes]">
        <div class="iv-row"><dt>Kondisi</dt><dd><span class="badge {{ $asset->conditionBadge() }}">{{ $asset->conditionLabel() }}</span></dd></div>
    </x-detail-rows>
</div>

<div class="table-card">
    <h3 class="iv-title">Riwayat Peminjaman ({{ $asset->loans->count() }})</h3>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>No. Pinjaman</th><th>Peminjam</th><th>Mulai</th><th>Batas Kembali</th><th>Status</th><th>Kondisi Kembali</th><th></th></tr></thead>
            <tbody>
            @forelse($asset->loans as $l)
                <tr>
                    <td style="font-weight:700; color:var(--accent);">{{ $l->loan_number }}</td>
                    <td>{{ $l->requester->name ?? '-' }}</td>
                    <td style="white-space:nowrap;">{{ $l->starts_at->format('d-m-Y') }}</td>
                    <td style="white-space:nowrap;">{{ $l->expected_return_at->format('d-m-Y') }}</td>
                    <td><span class="badge {{ $l->statusBadge() }}"><span class="dot"></span>{{ $l->statusLabel() }}</span></td>
                    <td>{{ \App\Models\Asset::CONDITION_LABELS[$l->return_condition] ?? '-' }}</td>
                    <td class="col-action"><a href="{{ route('admin.inventaris.loans.show', $l) }}" class="btn-open">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty-state"><h3>Belum pernah dipinjam</h3></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
