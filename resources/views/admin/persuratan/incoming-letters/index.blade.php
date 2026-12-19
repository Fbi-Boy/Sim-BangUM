@extends('layouts.app')
@section('title','Surat Masuk')

@section('content')
@php
    $totalLetters = $counts->sum();
    $registeredCount = $counts->get('registered', 0);
    $awaitingCount = $counts->get('awaiting_direction', 0);
    $doneCount = $counts->get('completed', 0) + $counts->get('archived', 0);
@endphp

<x-page-hero title="Surat Masuk" desc="Kelola dan pantau seluruh surat yang masuk ke instansi." icons="send,mail,archive" />

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-ico blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div>
        <div><div class="stat-val">{{ $totalLetters }}</div><div class="stat-lbl">Total Surat</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-ico amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg></div>
        <div><div class="stat-val">{{ $registeredCount }}</div><div class="stat-lbl">Baru Dicatat</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-ico red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div>
        <div><div class="stat-val">{{ $awaitingCount }}</div><div class="stat-lbl">Menunggu Disposisi</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-ico green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg></div>
        <div><div class="stat-val">{{ $doneCount }}</div><div class="stat-lbl">Selesai</div></div>
    </div>
</div>

<div class="table-card">
    <x-table-head title="Daftar Surat Masuk" :labels="\App\Models\IncomingLetter::STATUS_LABELS" :counts="$counts" placeholder="Cari perihal, pengirim, nomor...">
        <x-button :href="route('admin.persuratan.incoming-letters.create')">Tambah Surat</x-button>
    </x-table-head>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Agenda</th><th>Surat &amp; Pengirim</th><th>Tanggal Diterima</th><th>Status</th><th></th>
                </tr>
            </thead>
            <tbody>
            @forelse($letters as $l)
                @php $sLabel = $l->statusLabel(); @endphp
                <tr data-row data-href="{{ route('admin.persuratan.incoming-letters.show', $l) }}">
                    <td style="font-weight:700; color:var(--accent);">{{ $l->register_year }}/{{ str_pad($l->agenda_sequence,4,'0',STR_PAD_LEFT) }}</td>
                    <td>
                        <div class="cell-main">
                            <span class="cell-title">{{ $l->subject }}</span>
                            <span class="cell-sub">Dari: {{ $l->sender_name }}</span>
                            @include('admin.persuratan.incoming-letters._flags', ['letter' => $l])
                        </div>
                    </td>
                    <td>
                        <div class="due"><span class="due-date"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg> {{ $l->received_at->format('d-m-Y') }}</span></div>
                    </td>
                    <td>
                        <span class="badge {{ $l->statusBadge() }}"><span class="dot"></span>{{ $sLabel }}</span>
                    </td>
                    <td class="col-action">
                        <a href="{{ route('admin.persuratan.incoming-letters.show', $l) }}" class="btn-open">
                            Detail <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty-state"><h3>Tidak ada surat masuk</h3><p>Ubah pencarian, atau klik Tambah Surat untuk mencatat yang baru.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <x-pagination :paginator="$letters" item-label="surat" />
</div>
@endsection
