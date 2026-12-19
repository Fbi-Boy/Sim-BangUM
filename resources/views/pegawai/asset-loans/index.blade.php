@extends('layouts.app')
@section('title', 'Pinjaman Aset Saya')

@section('content')

@php
    $onPage    = $loans->count();

    $labels = [
        'submitted' => 'Diajukan', 'approved' => 'Disetujui', 'issued' => 'Dipinjam',
        'returned'  => 'Dikembalikan', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan',
    ];
    $labelOf = fn($s) => $labels[strtolower((string) $s)] ?? $s;
    $badgeOf = fn($s) => match (strtolower((string) $s)) {
        'submitted'             => 'badge-warning',
        'approved', 'issued'    => 'badge-info',
        'returned'              => 'badge-success',
        'rejected', 'cancelled' => 'badge-danger',
        default                 => 'badge-muted',
    };
@endphp

<x-page-hero title="Pinjaman Aset Saya" desc="Riwayat dan status pengajuan peminjaman aset milik Anda." icons="box,clock,check" />

<x-stat-cards :cards="[
    ['blue', 'Total Pengajuan', $counts->sum(), 'box'],
    ['amber', 'Menunggu Persetujuan', $counts['submitted'], 'clock'],
    ['green', 'Sedang Dipinjam', $counts['issued'], 'send'],
    ['red', 'Terlambat Kembali', $counts['overdue'], 'cross'],
]" />

<div class="table-card">
    <x-table-head title="Daftar Pinjaman Saya" :labels="array_replace(\App\Models\AssetLoan::STATUS_LABELS, $labels)" :counts="$counts" placeholder="Cari nomor atau aset...">
        <x-button :href="route('pegawai.asset-loans.create')">Ajukan Pinjaman</x-button>
    </x-table-head>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th data-translate>No Pinjaman</th>
                    <th data-translate>Aset</th>
                    <th data-translate>Tgl Mulai</th>
                    <th data-translate>Status</th>
                </tr>
            </thead>
            <tbody id="myLoanBody">
                @foreach($loans as $l)
                    @php
                        $asset = $l->asset?->name ?? '-';
                        $date  = $l->starts_at?->format('d-m-Y') ?? '-';
                        $label = $labelOf($l->status);
                    @endphp
                    <tr>
                        <td><span class="code-tag" data-convert="full">{{ $l->loan_number }}</span></td>
                        <td><div class="cell-main" style="min-width:180px"><span class="cell-title">{{ $asset }}</span></div></td>
                        <td style="white-space:nowrap" data-convert="digit">{{ $date }}</td>
                        <td><span class="badge {{ $badgeOf($l->status) }}"><span class="dot"></span><span data-translate>{{ $label }}</span></span>@include('partials.rejection-reason', ['item' => $l])@include('partials.request-documents', ['item' => $l])</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="empty-state" id="emptyServer" @if($onPage > 0) hidden @endif>
        <div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg></div>
        <h3 data-translate>Tidak ada pengajuan</h3>
        <p data-translate>Ubah pencarian dan filter, atau buat yang baru lewat tombol di atas tabel.</p>
    </div>

    <x-pagination :paginator="$loans" item-label="pengajuan" />
</div>
@endsection
