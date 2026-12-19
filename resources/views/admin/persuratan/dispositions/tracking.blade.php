@extends('layouts.app')
@section('title', 'Pantau Disposisi')

@section('content')
<x-page-hero title="Pantau Disposisi" desc="Semua disposisi surat masuk beserta pelaksana dan tenggatnya." icons="mail,pulse,users" />

@if(session('success'))<div class="alert alert-success" style="margin-bottom:16px;">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-error" style="margin-bottom:16px;">{{ $errors->first() }}</div>@endif

@php
    $isAdmin = auth()->user()->hasAnyRole(['super_admin', 'admin_persuratan']);
@endphp

<x-stat-cards :cards="[
    ['blue', 'Total Disposisi', $counts['all'], 'mail'],
    ['amber', 'Belum Selesai', $counts['open'], 'clock'],
    ['red', 'Terlambat', $counts['overdue'], 'cross'],
    ['green', 'Menunggu Review', $counts['submitted'], 'file'],
]" />

<div class="table-card">
    <x-table-head title="Daftar Disposisi" :labels="['open' => 'Belum selesai', 'overdue' => 'Terlambat', 'submitted' => 'Menunggu review', 'all' => 'Semua']" :counts="$counts" param="filter" default="open" placeholder="Cari perihal atau pengirim surat..." />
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
                    <td class="col-action"><div style="display:flex; gap:6px; justify-content:flex-end;">
                        @if($isAdmin)
                            <x-button :href="route('admin.persuratan.incoming-letters.show', $d->incoming_letter_id)" variant="secondary" size="xs">Detail</x-button>
                        @elseif($d->isVisibleTo(auth()->user()))
                            <x-button :href="route('dispositions.show', $d)" variant="secondary" size="xs">Detail</x-button>
                        @endif
                        @include('pejabat.dispositions._cancel', ['disposition' => $d])
                    </div></td>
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
    <x-pagination :paginator="$dispositions" item-label="disposisi" />
</div>
@endsection
