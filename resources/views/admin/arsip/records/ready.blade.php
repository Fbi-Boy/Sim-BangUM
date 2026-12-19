@extends('layouts.app')
@section('title', 'Surat Siap Diarsipkan')

@section('content')
<x-page-hero title="Surat Siap Diarsipkan" desc="Surat masuk yang diserahkan admin persuratan dan surat keluar yang sudah terkirim, tetapi belum punya kode arsip." icons="mail,archive,clock" />
@include('partials.flash')

<x-stat-cards :cards="[
    ['blue', 'Total Surat', $counts->sum(), 'archive'],
    ['amber', 'Surat Masuk', $counts['incoming'], 'mail'],
    ['green', 'Surat Keluar', $counts['outgoing'], 'send'],
]" />

<div class="table-card">
    <x-table-head title="Daftar Surat Siap Diarsipkan" :labels="['incoming' => 'Surat Masuk', 'outgoing' => 'Surat Keluar']" :counts="$counts" placeholder="Cari perihal, pihak, nomor..." />
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Agenda</th><th>Surat</th><th>Jenis</th><th>Sejak</th><th></th></tr></thead>
            <tbody>
            @forelse($letters as $l)
                <tr>
                    <td style="font-weight:700; color:var(--accent);">{{ $l->agendaNumber() }}</td>
                    <td><div class="cell-main"><span class="cell-title">{{ $l->subject }}</span><span class="cell-sub">{{ $l->kind === 'incoming' ? 'Dari' : 'Kepada' }}: {{ $l->party ?? '-' }}</span></div></td>
                    <td>
                        <span class="badge {{ $l->kind === 'incoming' ? 'badge-info' : 'badge-success' }}">{{ $l->kind === 'incoming' ? 'Surat Masuk' : 'Surat Keluar' }}</span>
                        @if($l->confidentiality === 'confidential')<span class="badge badge-danger">Rahasia</span>@endif
                    </td>
                    <td style="white-space:nowrap;">{{ $l->ready_at?->format('d-m-Y') ?? '-' }}</td>
                    <td class="col-action"><a href="{{ route('admin.arsip.records.create', ['source' => $l->kind.'-'.$l->id]) }}" class="btn-open">Daftarkan</a></td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty-state"><h3>Tidak ada surat yang menunggu</h3><p>Surat muncul di sini setelah diserahkan atau dikirim oleh admin persuratan.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination :paginator="$letters" item-label="surat" />
</div>
@endsection
