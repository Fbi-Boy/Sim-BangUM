@extends('layouts.app')
@section('title', 'Pantau Disposisi')

@section('content')
<div class="page-head">
    <div>
        <h2>Pantau Disposisi</h2>
        <p>Semua disposisi surat masuk beserta pelaksana dan tenggatnya.</p>
    </div>
</div>

@if(session('success'))<div class="alert alert-success" style="margin-bottom:16px;">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-error" style="margin-bottom:16px;">{{ $errors->first() }}</div>@endif

@php
    $tabs = [
        'open' => 'Belum selesai (' . $counts['open'] . ')',
        'overdue' => 'Terlambat (' . $counts['overdue'] . ')',
        'submitted' => 'Menunggu review (' . $counts['submitted'] . ')',
        'all' => 'Semua',
    ];
@endphp

<div style="display:flex; flex-wrap:wrap; gap:8px; align-items:center; margin-bottom:16px;">
    @foreach($tabs as $key => $label)
        <a href="{{ route('disposition-tracking', ['filter' => $key, 'q' => request('q')]) }}"
           class="btn-open" style="{{ $filter === $key ? 'background:var(--accent); color:#fff;' : '' }}">{{ $label }}</a>
    @endforeach
    <form method="GET" style="margin-left:auto; display:flex; gap:8px;">
        <input type="hidden" name="filter" value="{{ $filter }}">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari perihal / pengirim surat" style="min-width:240px;">
    </form>
</div>

<div class="table-card">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Surat</th>
                    <th>Dari &rarr; Kepada</th>
                    <th>Status</th>
                    <th>Tenggat</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse($dispositions as $d)
                <tr>
                    <td>
                        <div class="cell-main">
                            <span class="cell-title">{{ $d->incomingLetter->subject ?? '-' }}</span>
                            <span class="cell-sub">{{ Str::limit($d->instruction, 70) }}</span>
                        </div>
                    </td>
                    <td>
                        <div class="cell-main">
                            <span class="cell-title">{{ $d->fromUser->name ?? '-' }} &rarr; {{ $d->toUser->name ?? '-' }}</span>
                            @if($d->parent)
                                <span class="cell-sub">lanjutan dari disposisi ke {{ $d->parent->toUser->name ?? '-' }}</span>
                            @endif
                        </div>
                    </td>
                    <td>
                        <span class="badge badge-{{ $d->statusTone() }}"><span class="dot"></span>{{ $d->statusLabel() }}</span>
                    </td>
                    <td style="{{ $d->isOverdue() ? 'color:#ef4444; font-weight:600;' : '' }}">
                        {{ $d->due_at?->format('d M Y') ?? '-' }}
                        @if($d->isOverdue())<div style="font-size:11px;">Terlambat {{ (int) $d->due_at->diffInDays(now()->startOfDay()) }} hari</div>@endif
                    </td>
                    <td class="col-action">@include('pejabat.dispositions._cancel', ['disposition' => $d])</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">
                        <div class="empty-state">
                            <h3>Tidak ada disposisi</h3>
                            <p>Coba filter yang lain.</p>
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($dispositions->hasPages())
        <x-pagination :paginator="$dispositions" item-label="disposisi" />
    @endif
</div>
@endsection
