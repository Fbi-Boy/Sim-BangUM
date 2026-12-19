@extends('layouts.app')
@php $title = $asset->exists ? 'Ubah Aset' : 'Tambah Aset'; @endphp
@section('title', $title)

@section('content')
<x-page-head :title="$title" :desc="$asset->exists ? $asset->asset_code.' · '.$asset->name : 'Aset baru langsung berstatus tersedia.'" :back="$asset->exists ? route('admin.inventaris.assets.show', $asset) : route('admin.inventaris.assets.index')" />
@include('partials.flash')

<form method="POST" class="table-card iv-card form-grid"
      action="{{ $asset->exists ? route('admin.inventaris.assets.update', $asset) : route('admin.inventaris.assets.store') }}">
    @csrf
    @if($asset->exists) @method('PUT') @endif
    <h3>Data Aset</h3>
    <div><label class="form-label" for="asset_code">Kode aset *</label><input name="asset_code" id="asset_code" class="form-control" maxlength="60" required value="{{ old('asset_code', $asset->asset_code) }}" placeholder="Contoh: LPT-2026-001"></div>
    <div><label class="form-label" for="name">Nama aset *</label><input name="name" id="name" class="form-control" maxlength="180" required value="{{ old('name', $asset->name) }}" placeholder="Contoh: Laptop rapat"></div>
    <div>
        <label class="form-label" for="asset_category_id">Kategori *</label>
        <select name="asset_category_id" id="asset_category_id" class="form-control" required>
            <option value="">Pilih kategori</option>
            @foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('asset_category_id', $asset->asset_category_id) == $c->id)>{{ $c->name }}</option>@endforeach
        </select>
    </div>
    <div><label class="form-label" for="brand">Merek</label><input name="brand" id="brand" class="form-control" maxlength="100" value="{{ old('brand', $asset->brand) }}"></div>
    <div>
        <label class="form-label" for="condition">Kondisi *</label>
        <select name="condition" id="condition" class="form-control" required>
            @foreach(\App\Models\Asset::CONDITION_LABELS as $key => $label)<option value="{{ $key }}" @selected(old('condition', $asset->condition) === $key)>{{ $label }}</option>@endforeach
        </select>
    </div>
    @if($asset->exists)
        <div>
            <label class="form-label" for="status">Status *</label>
            @if($asset->status === 'loaned')
                <p class="iv-text">Sedang dipinjam. Status berubah setelah pengembalian dicatat.</p>
            @else
                <select name="status" id="status" class="form-control" required>
                    @foreach(['available', 'maintenance', 'retired'] as $key)<option value="{{ $key }}" @selected(old('status', $asset->status) === $key)>{{ \App\Models\Asset::STATUS_LABELS[$key] }}</option>@endforeach
                </select>
                <small class="form-hint">Hanya aset yang tersedia yang bisa dipinjam pegawai.</small>
            @endif
        </div>
    @endif
    <div><label class="form-label" for="notes">Catatan</label><textarea name="notes" id="notes" rows="3" class="form-control" placeholder="Spesifikasi, nomor seri, atau lokasi">{{ old('notes', $asset->notes) }}</textarea></div>
    <div class="form-foot"><x-button type="submit" submit-loading>Simpan</x-button><x-button :href="$asset->exists ? route('admin.inventaris.assets.show', $asset) : route('admin.inventaris.assets.index')" variant="secondary">Batal</x-button></div>
</form>
@endsection
