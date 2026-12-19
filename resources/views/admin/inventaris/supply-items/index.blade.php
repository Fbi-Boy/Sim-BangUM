@extends('layouts.app')
@section('title', 'Item ATK')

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
        font-variant-numeric: tabular-nums; letter-spacing: .2px; background: var(--bg-soft, #f3f6fd); color: var(--text-main);
    }
    .stock-cell { display: flex; flex-direction: column; gap: 6px; min-width: 120px; }
    .stock-num { font-weight: 700; font-variant-numeric: tabular-nums; color: var(--text-main); }
    .stock-num small { font-weight: 500; color: var(--text-muted); font-size: 11.5px; }
    .stock-num.low { color: #dc2626; }
    body.dark-mode .stock-num.low { color: #f87171; }
    .stock-bar { height: 5px; border-radius: 10px; background: var(--bg-soft, #f3f6fd); overflow: hidden; }
    .stock-bar i { display: block; height: 100%; border-radius: 10px; background: #10b981; width: 0; transition: width .8s cubic-bezier(.2,.8,.2,1); }
    .stock-bar i.low { background: #ef4444; }
    @media (prefers-reduced-motion: reduce) { .stock-bar i { transition: none; } }
</style>

<x-page-hero title="Item ATK" desc="Daftar persediaan alat tulis kantor beserta stok dan batas minimumnya." icons="box,file,chart" />
@include('partials.flash')

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-ico blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg></div>
        <div><div class="stat-val" data-convert="digit">{{ $counts->sum() }}</div><div class="stat-lbl" data-translate>Total Item</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-ico green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10"/></svg></div>
        <div><div class="stat-val" data-convert="digit">{{ $counts['safe'] }}</div><div class="stat-lbl" data-translate>Stok Aman</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-ico amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/></svg></div>
        <div><div class="stat-val" data-convert="digit">{{ $counts['low'] }}</div><div class="stat-lbl" data-translate>Stok Rendah</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-ico red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/></svg></div>
        <div><div class="stat-val" data-convert="digit">{{ $counts['empty'] }}</div><div class="stat-lbl" data-translate>Stok Habis</div></div>
    </div>
</div>

<div class="table-card">
    <x-table-head title="Daftar Item ATK" :labels="\App\Models\SupplyItem::STOCK_LABELS" :counts="$counts" placeholder="Cari SKU, nama, kategori...">
        <x-button :href="route('admin.inventaris.supply-items.create')">Tambah Item</x-button>
    </x-table-head>

    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th data-translate>SKU</th><th data-translate>Nama</th><th data-translate>Kategori</th><th data-translate>Stok</th><th data-translate>Minimum</th><th data-translate>Status</th><th class="col-action"></th></tr></thead>
            <tbody>
                @foreach($items as $i)
                    @php
                        $isLow = in_array($i->stockState(), ['low', 'empty'], true);
                        $percent = $i->minimum_stock > 0 ? min(100, (int) round($i->current_stock / ($i->minimum_stock * 2) * 100)) : ($i->current_stock > 0 ? 100 : 0);
                    @endphp
                    <tr data-href="{{ route('admin.inventaris.supply-items.show', $i) }}" style="cursor:pointer;">
                        <td><span class="code-tag">{{ $i->sku }}</span></td>
                        <td><div class="cell-main" style="min-width:160px"><span class="cell-title">{{ $i->name }}</span></div></td>
                        <td>{{ $i->category->name ?? '-' }}</td>
                        <td>
                            <div class="stock-cell">
                                <span class="stock-num {{ $isLow ? 'low' : '' }}">{{ $i->formatQuantity($i->current_stock) }} <small>{{ $i->unit }}</small></span>
                                <div class="stock-bar"><i class="{{ $isLow ? 'low' : '' }}" style="width:{{ $percent }}%"></i></div>
                            </div>
                        </td>
                        <td>{{ $i->formatQuantity($i->minimum_stock) }}</td>
                        <td><span class="badge {{ $i->stockBadge() }}"><span class="dot"></span>{{ \App\Models\SupplyItem::STOCK_LABELS[$i->stockState()] }}</span></td>
                        <td class="col-action"><a href="{{ route('admin.inventaris.supply-items.show', $i) }}" class="btn-open">Kartu Stok</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if($items->isEmpty())
        <div class="empty-state"><h3 data-translate>Data tidak ditemukan</h3><p data-translate>Ubah pencarian, atau klik Tambah Item.</p></div>
    @endif
    <x-pagination :paginator="$items" item-label="item" />
</div>
@endsection
