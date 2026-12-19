@extends('layouts.app')
@section('title', 'Persetujuan Surat Keluar')

@section('content')
<x-page-hero title="Persetujuan Surat Keluar" desc="Periksa surat keluar dari admin persuratan sebelum diberi nomor dan dikirim." icons="send,file,check" />
@include('partials.flash')
<x-stat-cards :cards="[
    ['blue', 'Total Diajukan', $counts->sum(), 'send'],
    ['amber', 'Menunggu Persetujuan', $counts->get('submitted', 0), 'clock'],
    ['red', 'Dikembalikan', $counts->get('returned', 0), 'cross'],
    ['green', 'Disetujui / Terkirim', $counts->get('approved', 0) + $counts->get('sent', 0), 'check'],
]" />

<div class="table-card">
    <x-table-head title="Daftar Surat Keluar" :labels="['submitted' => 'Menunggu persetujuan', 'all' => 'Semua']" :counts="['submitted' => $counts->get('submitted', 0), 'all' => $counts->sum()]" param="filter" default="submitted" placeholder="Cari perihal, tujuan, nomor..." />
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Agenda</th><th>Perihal &amp; Tujuan</th><th>Diajukan</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($letters as $l)
                <tr>
                    <td style="font-weight:700; color:var(--accent);">{{ $l->agendaNumber() }}</td>
                    <td><div class="cell-main"><span class="cell-title">{{ $l->subject }}</span><span class="cell-sub">Kepada: {{ $l->recipient_name ?? '-' }}</span></div></td>
                    <td><div class="cell-main"><span class="cell-title">{{ $l->submitted_at?->format('d/m/Y H:i') ?? '-' }}</span><span class="cell-sub">oleh {{ $l->createdBy->name ?? '-' }}</span></div></td>
                    <td><span class="badge {{ $l->statusBadge() }}"><span class="dot"></span>{{ $l->statusLabel() }}</span></td>
                    <td class="col-action"><a href="{{ route('pejabat.outgoing-letters.show', $l) }}" class="btn-open">{{ $l->status === 'submitted' ? 'Periksa' : 'Detail' }}</a></td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty-state"><h3>Tidak ada surat keluar</h3><p>Surat yang diajukan admin persuratan akan muncul di sini.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination :paginator="$letters" item-label="surat" />
</div>
@endsection
