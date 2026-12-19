@extends('layouts.app')
@section('title', 'Arsip')

@section('content')
<style>
    .btn-ghost {
        display: inline-flex; align-items: center; gap: 7px; padding: 7px 13px; border-radius: 10px; text-decoration: none;
        border: 1px solid var(--border-color); background: transparent; color: var(--text-muted);
        font-size: 12.5px; font-weight: 600; transition: all .2s;
    }
    .btn-ghost svg { width: 14px; height: 14px; }
    .btn-ghost:hover { background: var(--bg-hover); color: var(--text-main); }
    .code-tag {
        display: inline-block; padding: 3px 9px; border-radius: 8px; font-size: 12px; font-weight: 600;
        font-variant-numeric: tabular-nums; letter-spacing: .2px;
        background: var(--bg-soft, #f3f6fd); color: var(--text-main);
    }
</style>

<!-- ===== KEPALA HALAMAN ===== -->
<x-page-hero title="Arsip" desc="Daftar arsip beserta kode, klasifikasi, dan statusnya." icons="file,archive,check">
        <a href="{{ route('admin.arsip.classifications.index') }}" class="btn-ghost">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/></svg>
            <span data-translate>Klasifikasi</span>
        </a>
</x-page-hero>

@include('partials.flash')

<!-- ===== STATISTIK ===== -->
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-ico blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8v13H3V8M1 3h22v5H1zM10 12h4"/></svg></div>
        <div><div class="stat-val" data-convert="digit">{{ $counts->sum() }}</div><div class="stat-lbl" data-translate>Total Arsip</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-ico green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg></div>
        <div><div class="stat-val" data-convert="digit">{{ $counts['active'] }}</div><div class="stat-lbl" data-translate>Aktif</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-ico amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg></div>
        <div><div class="stat-val" data-convert="digit">{{ $counts['due'] }}</div><div class="stat-lbl" data-translate>Habis Masa Aktif</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-ico red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 6-10 7L2 6"/></svg></div>
        <div><div class="stat-val" data-convert="digit">{{ $readyCount }}</div><div class="stat-lbl" data-translate>Surat Belum Diarsipkan</div></div>
    </div>
</div>

<!-- ===== TABEL ===== -->
<div class="table-card">
    <x-table-head title="Daftar Arsip" :labels="\App\Models\ArchiveRecord::STATUS_LABELS" :counts="$counts" placeholder="Cari kode, judul, klasifikasi, lokasi...">
        <x-button :href="route('admin.arsip.records.create')">Daftarkan Arsip</x-button>
    </x-table-head>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th data-translate>Kode</th>
                    <th data-translate>Judul</th>
                    <th data-translate>Klasifikasi</th>
                    <th data-translate>Tanggal</th>
                    <th data-translate>Aktif Sampai</th>
                    <th data-translate>Status</th>
                    <th class="col-action"></th>
                </tr>
            </thead>
            <tbody id="arsipBody">
                @foreach($records as $r)
                    @php
                        $cls   = $r->classification;
                        $date  = $r->record_date?->format('d-m-Y') ?? '-';
                        $href  = route('admin.arsip.records.show', $r);
                    @endphp
                    <tr data-href="{{ $href }}" style="cursor:pointer;">
                        <td><span class="code-tag" data-convert="full">{{ $r->archive_code }}</span></td>
                        <td>
                            <div class="cell-main">
                                <span class="cell-title">{{ $r->title }}</span>
                                <span class="cell-sub">{{ $r->physical_location ?? 'Lokasi belum diisi' }}@if($r->source) · {{ $r->source instanceof \App\Models\IncomingLetter ? 'Surat masuk' : 'Surat keluar' }} {{ $r->source->agendaNumber() }}@endif</span>
                            </div>
                        </td>
                        <td>
                            @if($cls)
                                <div class="cell-main" style="min-width:160px">
                                    <span class="cell-title" data-convert="full">{{ $cls->code }}</span>
                                    <span class="cell-sub">{{ $cls->name }}</span>
                                </div>
                            @else
                                <span class="cell-sub">-</span>
                            @endif
                        </td>
                        <td style="white-space:nowrap" data-convert="digit">{{ $date }}</td>
                        <td style="white-space:nowrap" data-convert="digit">{{ $r->retention_until?->format('d-m-Y') ?? '-' }}</td>
                        <td><span class="badge {{ $r->statusBadge() }}"><span class="dot"></span><span data-translate>{{ $r->statusLabel() }}</span></span></td>
                        <td class="col-action">
                            <a href="{{ $href }}" class="btn-open"><span data-translate>Detail</span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($records->isEmpty())
        <div class="empty-state"><h3 data-translate>Tidak ada arsip</h3><p data-translate>Ubah pencarian, atau klik Daftarkan Arsip.</p></div>
    @endif
    <x-pagination :paginator="$records" item-label="arsip" />
</div>
@endsection
