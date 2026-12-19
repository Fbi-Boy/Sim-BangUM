@extends('layouts.app')
@section('title', 'Laporan Persuratan')

@section('content')
<x-page-hero title="Laporan Persuratan" desc="Semua surat masuk dan surat keluar yang tercatat." icons="send,mail,archive">
    <x-button :href="route('auditor.reports.index')" variant="secondary">Kembali</x-button>
</x-page-hero>

<x-stat-cards :cards="[
    ['blue', 'Surat Masuk', $incomingCount, 'mail'],
    ['green', 'Surat Keluar', $outgoingCount, 'send'],
]" />

<x-table-tabs :active="$tab" :tabs="['incoming' => ['Surat Masuk', $incomingCount], 'outgoing' => ['Surat Keluar', $outgoingCount]]" />
@if ($tab === 'incoming')
<div class="table-card">
    <x-table-head :download="false" title="Daftar Surat Masuk" :labels="\App\Models\IncomingLetter::STATUS_LABELS" :counts="$counts" placeholder="Cari perihal, pengirim, tujuan...">
        <x-button :href="route('auditor.export', 'incoming-letters')" variant="success-soft">Unduh CSV</x-button>
    </x-table-head>
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Agenda</th><th>Surat</th><th>Tanggal</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($letters as $r)
            <tr>
                <td>{{ $r->register_year }}/{{ str_pad($r->agenda_sequence, 4, '0', STR_PAD_LEFT) }}</td>
                <td><div class="cell-main"><span class="cell-title">{{ $r->subject }}</span><span class="cell-sub">Dari: {{ $r->sender_name }}</span></div></td>
                <td>{{ $r->letter_date?->format('d-m-Y') ?? '-' }}</td>
                <td>{{ $r->statusLabel() }}</td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="empty-state"><h3>Tidak ada data</h3><p>Ubah pencarian atau filter.</p></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$letters" item-label="surat" />
</div>
@else
<div class="table-card">
    <x-table-head title="Daftar Surat Keluar" :labels="\App\Models\OutgoingLetter::STATUS_LABELS" :counts="$counts" placeholder="Cari perihal, tujuan, nomor..." />
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Agenda</th><th>Surat</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($letters as $r)
            <tr>
                <td>{{ $r->agendaNumber() }}</td>
                <td><div class="cell-main"><span class="cell-title">{{ $r->subject }}</span><span class="cell-sub">Kepada: {{ $r->recipient_name ?? '-' }}</span></div></td>
                <td><span class="badge {{ $r->statusBadge() }}"><span class="dot"></span>{{ $r->statusLabel() }}</span></td>
            </tr>
        @empty
            <tr><td colspan="3"><div class="empty-state"><h3>Tidak ada data</h3><p>Ubah pencarian atau filter.</p></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$letters" item-label="surat" />
</div>
@endif
@endsection
