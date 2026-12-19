@extends('layouts.app')
@section('title', 'Surat Keluar')

@section('content')
<x-page-hero title="Surat Keluar" desc="Buat draft, ajukan ke Kepala Bagian, lalu beri nomor dan kirim setelah disetujui." icons="file,send,mail" />
@include('partials.flash')

@php
    $cards = [
        ['blue', 'Total Surat', $counts->sum(), 'M4 6h16v12H4zM4 7l8 6 8-6'],
        ['amber', 'Draft / Perlu Diperbaiki', $counts->get('draft', 0) + $counts->get('returned', 0), 'M12 20h9M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z'],
        ['red', 'Menunggu Persetujuan', $counts->get('submitted', 0), 'M12 7v5l3 2M12 3a9 9 0 100 18 9 9 0 000-18z'],
        ['green', 'Terkirim', $counts->get('sent', 0), 'M5 12l5 5 9-10'],
    ];
@endphp
<div class="stat-grid">
    @foreach($cards as [$tone, $label, $value, $path])
        <div class="stat-card">
            <div class="stat-ico {{ $tone }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $path }}"/></svg></div>
            <div><div class="stat-val">{{ $value }}</div><div class="stat-lbl">{{ $label }}</div></div>
        </div>
    @endforeach
</div>

<div class="table-card">
    <x-table-head title="Daftar Surat Keluar" :labels="\App\Models\OutgoingLetter::STATUS_LABELS" :counts="$counts" placeholder="Cari perihal, tujuan, nomor...">
        <x-button :href="route('admin.persuratan.outgoing-letters.create')">Tambah Surat</x-button>
        <x-report-toolbar />
    </x-table-head>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Agenda</th><th>Perihal &amp; Tujuan</th><th>Nomor Surat</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($letters as $l)
                <tr>
                    <td style="font-weight:700; color:var(--accent);">{{ $l->agendaNumber() }}</td>
                    <td><div class="cell-main"><span class="cell-title">{{ $l->subject }}</span><span class="cell-sub">Kepada: {{ $l->recipient_name ?? 'belum diisi' }}</span></div></td>
                    <td>{{ $l->official_letter_number ?? '-' }}</td>
                    <td><span class="badge {{ $l->statusBadge() }}"><span class="dot"></span>{{ $l->statusLabel() }}</span></td>
                    <td class="col-action"><a href="{{ route('admin.persuratan.outgoing-letters.show', $l) }}" class="btn-open">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty-state"><h3>Tidak ada surat keluar</h3><p>Ubah pencarian, atau klik Tambah Surat untuk membuat yang baru.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination :paginator="$letters" item-label="surat" />
</div>
@endsection
