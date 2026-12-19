@extends('layouts.app')
@php $title = $item->exists ? 'Ubah Item ATK' : 'Tambah Item ATK'; @endphp
@section('title', $title)

@section('content')
<x-page-head :title="$title" :desc="$item->exists ? 'Jumlah stok diubah dari halaman detail supaya tercatat di kartu stok.' : 'Stok awal menjadi baris pertama di kartu stok.'" :back="$item->exists ? route('admin.inventaris.supply-items.show', $item) : route('admin.inventaris.supply-items.index')" />
@include('partials.flash')

<form method="POST" class="table-card iv-card form-grid"
      action="{{ $item->exists ? route('admin.inventaris.supply-items.update', $item) : route('admin.inventaris.supply-items.store') }}">
    @csrf
    @if($item->exists) @method('PUT') @endif
    <h3>Data Item</h3>
    <div><label class="form-label" for="sku">SKU *</label><input name="sku" id="sku" class="form-control" maxlength="60" required value="{{ old('sku', $item->sku) }}" placeholder="Contoh: KRT-A4-80"></div>
    <div><label class="form-label" for="name">Nama item *</label><input name="name" id="name" class="form-control" maxlength="180" required value="{{ old('name', $item->name) }}" placeholder="Contoh: Kertas A4 80 gram"></div>
    <div>
        <label class="form-label" for="supply_category_id">Kategori *</label>
        <select name="supply_category_id" id="supply_category_id" class="form-control" required>
            <option value="">Pilih kategori</option>
            @foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('supply_category_id', $item->supply_category_id) == $c->id)>{{ $c->name }}</option>@endforeach
        </select>
    </div>
    <div><label class="form-label" for="unit">Satuan *</label><input name="unit" id="unit" class="form-control" maxlength="30" required value="{{ old('unit', $item->unit) }}" placeholder="Contoh: rim, pcs, box"></div>
    @unless($item->exists)
        <div><label class="form-label" for="current_stock">Stok awal *</label><input type="number" step="any" min="0" name="current_stock" id="current_stock" class="form-control" required value="{{ old('current_stock', 0) }}"></div>
    @endunless
    <div><label class="form-label" for="minimum_stock">Stok minimum *</label><input type="number" step="any" min="0" name="minimum_stock" id="minimum_stock" class="form-control" required value="{{ old('minimum_stock', $item->minimum_stock ?? 0) }}"><small class="form-hint">Item ditandai "Stok Rendah" bila stok sama dengan atau di bawah angka ini.</small></div>
    @if($item->exists)
        <label class="wide" style="display:flex; align-items:center; gap:8px; font-size:13px; color:var(--text-main);"><input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $item->is_active)> Aktif, bisa diminta pegawai</label>
    @endif
    <div class="form-foot"><x-button type="submit" submit-loading>Simpan</x-button><x-button :href="$item->exists ? route('admin.inventaris.supply-items.show', $item) : route('admin.inventaris.supply-items.index')" variant="secondary">Batal</x-button></div>
</form>
@endsection
