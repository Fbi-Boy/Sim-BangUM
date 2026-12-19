@extends('layouts.app')
@section('title', 'Inventaris Aset')

@section('content')
<style>
    .btn-primary-sm { display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; border-radius: 12px; background: #2563eb; color: #fff; font-size: 13px; font-weight: 600; text-decoration: none; box-shadow: 0 8px 18px rgba(37,99,235,.25); transition: transform .2s, background .2s; }
    .btn-primary-sm svg { width: 15px; height: 15px; }
    .btn-primary-sm:hover { background: #1d4ed8; transform: translateY(-2px); }
    .asset-ico { width: 38px; height: 38px; border-radius: 12px; display: grid; place-items: center; flex-shrink: 0; background: var(--accent-soft, #eef3ff); color: var(--accent, #2563eb); }
    .asset-ico svg { width: 18px; height: 18px; }
    .cell-asset { display: flex; align-items: center; gap: 12px; min-width: 240px; }
    .code { font-size: 12px; color: var(--text-muted); letter-spacing: .3px; }
    button:focus-visible, a:focus-visible { outline: 2px solid #3b82f6; outline-offset: 2px; }
    @media (max-width: 720px) { .btn-primary-sm { width: 100%; justify-content: center; } }
</style>

<x-page-hero title="Inventaris Aset" desc="Kelola data aset kantor, kondisi, dan ketersediaannya." icons="file,box,check" />
@include('partials.flash')

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-ico blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg></div>
        <div><div class="stat-val" data-convert="digit">{{ $counts->sum() }}</div><div class="stat-lbl" data-translate>Total Aset</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-ico green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10"/></svg></div>
        <div><div class="stat-val" data-convert="digit">{{ $counts->get('available', 0) }}</div><div class="stat-lbl" data-translate>Tersedia</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-ico blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h12M12 6l6 6-6 6"/></svg></div>
        <div><div class="stat-val" data-convert="digit">{{ $counts->get('loaned', 0) }}</div><div class="stat-lbl" data-translate>Dipinjam</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-ico amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/></svg></div>
        <div><div class="stat-val" data-convert="digit">{{ $damagedCount }}</div><div class="stat-lbl" data-translate>Rusak</div></div>
    </div>
</div>

<div class="table-card">
    <x-table-head title="Daftar Aset" :labels="\App\Models\Asset::STATUS_LABELS" :counts="$counts" placeholder="Cari kode, nama, merek...">
        <x-button :href="route('admin.inventaris.assets.create')">Tambah Aset</x-button>
    </x-table-head>

    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th data-translate>Aset</th><th data-translate>Kategori</th><th data-translate>Kondisi</th><th data-translate>Status</th><th class="col-action"></th></tr></thead>
            <tbody>
                @foreach($assets as $a)
                    <tr data-href="{{ route('admin.inventaris.assets.show', $a) }}" style="cursor:pointer;">
                        <td>
                            <div class="cell-asset">
                                <span class="asset-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg></span>
                                <div class="cell-main" style="min-width:0"><span class="cell-title">{{ $a->name }}</span><span class="code">{{ $a->asset_code }}</span></div>
                            </div>
                        </td>
                        <td>{{ $a->category->name ?? '-' }}</td>
                        <td><span class="badge {{ $a->conditionBadge() }}"><span class="dot"></span>{{ $a->conditionLabel() }}</span></td>
                        <td><span class="badge {{ $a->statusBadge() }}">{{ $a->statusLabel() }}</span></td>
                        <td class="col-action"><a href="{{ route('admin.inventaris.assets.show', $a) }}" class="btn-open">Detail</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if($assets->isEmpty())
        <div class="empty-state"><h3 data-translate>Data tidak ditemukan</h3><p data-translate>Ubah pencarian, atau klik Tambah Aset.</p></div>
    @endif
    <x-pagination :paginator="$assets" item-label="aset" />
</div>
@endsection
