@extends('layouts.app')
@section('title', 'Kartu Stok')

@section('content')
@php $qty = fn ($value) => \App\Models\SupplyItem::formatQuantity((float) $value); @endphp
<x-page-head :title="$item->name" :desc="$item->sku" :back="route('admin.inventaris.supply-items.index')" back-label="Kembali ke Daftar ATK" :badge="[$item->stockBadge(), \App\Models\SupplyItem::STOCK_LABELS[$item->stockState()]]">
    <x-button :href="route('admin.inventaris.supply-items.edit', $item)">Ubah Item</x-button>
</x-page-head>
@include('partials.flash')

<div class="iv-grid">
    <div>
        <div class="table-card iv-card">
            <h3>Informasi Item</h3>
            <x-detail-rows :rows="['Stok sekarang' => $qty($item->current_stock).' '.$item->unit, 'Stok minimum' => $qty($item->minimum_stock).' '.$item->unit, 'Kategori' => $item->category->name ?? '-']" />
        </div>
        <div class="table-card">
            <h3 class="iv-title">Kartu Stok</h3>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Waktu</th><th>Jenis</th><th>Jumlah</th><th>Sisa</th><th>Keterangan</th></tr></thead>
                    <tbody>
                    @forelse($transactions as $t)
                        <tr>
                            <td style="white-space:nowrap;">{{ $t->created_at->format('d-m-Y H:i') }}</td>
                            <td>{{ \App\Models\StockTransaction::TYPE_LABELS[$t->type] ?? $t->type }}</td>
                            <td style="font-weight:700; color:{{ $t->quantity < 0 ? '#dc2626' : '#059669' }};">{{ $t->quantity > 0 ? '+' : '' }}{{ $qty($t->quantity) }}</td>
                            <td style="font-weight:700;">{{ $qty($t->balance_after) }}</td>
                            <td><div class="cell-main"><span>{{ $t->stockRequest ? 'Permintaan '.$t->stockRequest->request_number : ($t->note ?? '-') }}</span><span class="cell-sub">{{ $t->user->name ?? 'Sistem' }}</span></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty-state"><h3>Belum ada pergerakan stok</h3></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($transactions->total() > 0)<x-pagination :paginator="$transactions" item-label="catatan" />@endif
        </div>
    </div>

    <div class="table-card iv-card">
        <h3>Ubah Stok</h3>
        <form method="POST" action="{{ route('admin.inventaris.supply-items.stock', $item) }}" class="iv-form">
            @csrf
            <div>
                <label class="form-label" for="type">Jenis *</label>
                <select name="type" id="type" class="form-control" required>
                    <option value="in" @selected(old('type') !== 'adjustment')>Barang masuk (menambah stok)</option>
                    <option value="adjustment" @selected(old('type') === 'adjustment')>Penyesuaian hasil hitung fisik</option>
                </select>
            </div>
            <div><label class="form-label" for="quantity">Jumlah ({{ $item->unit }}) *</label><input type="number" step="any" min="0" name="quantity" id="quantity" class="form-control" required value="{{ old('quantity') }}"><small class="form-hint">Untuk penyesuaian, isi jumlah sebenarnya di gudang, bukan selisihnya.</small></div>
            <div><label class="form-label" for="note">Keterangan</label><input name="note" id="note" class="form-control" maxlength="255" value="{{ old('note') }}" placeholder="Nomor faktur atau alasan"></div>
            <x-button type="submit" block submit-loading>Simpan Stok</x-button>
        </form>
    </div>
</div>
@endsection
