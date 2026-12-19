@extends('layouts.app')
@section('title', 'Surat Menunggu Disposisi')

@section('content')
<x-page-hero title="Surat Menunggu Disposisi" desc="Surat masuk yang sudah diteruskan admin persuratan dan perlu Anda disposisikan." icons="mail,send,users" />

@if(session('success'))<div class="alert alert-success" style="margin-bottom:16px;">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-error" style="margin-bottom:16px;">{{ session('error') }}</div>@endif

<x-stat-cards :cards="[
    ['blue', 'Menunggu Disposisi', $counts->sum(), 'mail'],
    ['green', 'Diteruskan Hari Ini', $todayCount, 'calendar'],
    ['amber', 'Segera / Sangat Segera', $counts->get('urgent', 0) + $counts->get('very_urgent', 0), 'clock'],
    ['red', 'Lebih dari 3 Hari', $lateCount, 'cross'],
]" />

<div class="table-card">
    <x-table-head title="Daftar Surat Menunggu" :labels="\App\Models\IncomingLetter::URGENCY_LABELS" :counts="$counts" placeholder="Cari perihal, pengirim, nomor..." />
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No. Agenda</th>
                    <th>Surat</th>
                    <th>Pengirim</th>
                    <th>Diteruskan</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse($letters as $l)
                <tr>
                    <td>{{ $l->register_year }}/{{ str_pad($l->agenda_sequence, 4, '0', STR_PAD_LEFT) }}</td>
                    <td>
                        <div class="cell-main">
                            <span class="cell-title">{{ $l->subject }}</span>
                            <span class="cell-sub">{{ $l->external_letter_number ?? '-' }}</span>
                            @include('admin.persuratan.incoming-letters._flags', ['letter' => $l])
                        </div>
                    </td>
                    <td>{{ $l->sender_name }}</td>
                    <td>
                        <div class="cell-main">
                            <span class="cell-title">{{ $l->forwarded_at?->format('d M Y H:i') ?? '-' }}</span>
                            <span class="cell-sub">dicatat oleh {{ $l->registeredBy->name ?? '-' }}</span>
                        </div>
                    </td>
                    <td class="col-action">
                        <a href="{{ route('pejabat.dispositions.letters.create', $l) }}" class="btn-open">
                            Disposisikan <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">
                        <div class="empty-state">
                            <div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
                            <h3>Tidak ada surat yang menunggu</h3>
                            <p>Surat yang diteruskan admin persuratan akan muncul di sini.</p>
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination :paginator="$letters" item-label="surat" />
</div>
@endsection
