@extends('layouts.app')
@php
    use App\Models\BmdAsset;
    $title = ! $asset->exists ? 'Catat BMD' : ($asset->group_code ? 'Koreksi Data BMD' : 'Lengkapi Data BMD');
    $group = old('group_code', $asset->group_code);
    $capitalized = (string) old('is_capitalized', $asset->is_capitalized === null ? '' : (int) $asset->is_capitalized);
@endphp
@section('title', $title)

@section('content')
<x-page-head :title="$title" :desc="$asset->exists ? $asset->bmd_code.' · '.$asset->name : 'Isi sesuai dokumen sumber perolehan. NIBAR dibuat otomatis.'" :back="$asset->exists ? route('admin.barang-daerah.assets.show', $asset) : route('admin.barang-daerah.assets.index')" />
@include('partials.flash')

<form method="POST" enctype="multipart/form-data" action="{{ $asset->exists ? route('admin.barang-daerah.assets.update', $asset) : route('admin.barang-daerah.assets.store') }}">
    @csrf
    @if($asset->exists) @method('PUT') @endif
    <div class="table-card iv-card form-grid">
        <h3>Identitas Barang</h3>
        <div><label class="form-label" for="group_code">Golongan *</label>
            <select name="group_code" id="group_code" class="form-control" required>
                <option value="">Pilih golongan</option>
                @foreach(BmdAsset::GROUPS as $code => $label)<option value="{{ $code }}" @selected($group === $code)>{{ $code }} {{ $label }}</option>@endforeach
            </select></div>
        <div><label class="form-label" for="item_code">Kode barang *</label><input name="item_code" id="item_code" class="form-control" required maxlength="20" value="{{ old('item_code', $asset->item_code) }}" placeholder="1.3.2.10.01.02.002"><small class="form-hint">7 tingkat, lihat lampiran Permendagri 108/2016.</small></div>
        <div class="wide"><label class="form-label" for="name">Nama barang *</label><input name="name" id="name" class="form-control" required maxlength="200" value="{{ old('name', $asset->name) }}"></div>
        @foreach(BmdAsset::DETAIL_FIELDS as $code => $fields)
            @foreach($fields as $key => $label)
                <div data-group="{{ $code }}" @if($group !== $code) hidden @endif>
                    <label class="form-label" for="d-{{ $code }}-{{ $key }}">{{ $label }}</label>
                    <input name="details[{{ $key }}]" id="d-{{ $code }}-{{ $key }}" class="form-control" maxlength="200" @disabled($group !== $code)
                           type="{{ in_array($key, ['certificate_date', 'started_on']) ? 'date' : 'text' }}" value="{{ $group === $code ? old('details.'.$key, $asset->details[$key] ?? '') : '' }}">
                </div>
            @endforeach
        @endforeach
    </div>

    <div class="table-card iv-card form-grid">
        <h3>Perolehan</h3>
        <div><label class="form-label" for="acquisition_method">Cara perolehan *</label>
            <select name="acquisition_method" id="acquisition_method" class="form-control" required>
                <option value="">Pilih cara perolehan</option>
                @foreach(BmdAsset::ACQUISITION_METHODS as $key => $label)<option value="{{ $key }}" @selected(old('acquisition_method', $asset->acquisition_method) === $key)>{{ $label }}</option>@endforeach
            </select></div>
        <div><label class="form-label" for="acquired_on">Tanggal perolehan *</label><input type="date" name="acquired_on" id="acquired_on" class="form-control" required max="{{ now()->format('Y-m-d') }}" value="{{ old('acquired_on', $asset->acquired_on?->format('Y-m-d')) }}">@if($asset->exists && ! $asset->acquired_on)<small class="form-hint">Data lama mencatat tahun {{ $asset->year_acquired ?? '-' }}.</small>@endif</div>
        <div><label class="form-label" for="acquisition_document">Nomor dokumen perolehan *</label><input name="acquisition_document" id="acquisition_document" class="form-control" required maxlength="150" value="{{ old('acquisition_document', $asset->acquisition_document) }}" placeholder="Nomor kontrak, kuitansi, atau BAST"></div>
        <div><label class="form-label" for="acquisition_value">Nilai per unit (Rp) *</label><input type="number" step="0.01" min="0" name="acquisition_value" id="acquisition_value" class="form-control" required value="{{ old('acquisition_value', $asset->acquisition_value) }}"><small class="form-hint">Termasuk biaya sampai barang siap digunakan.</small></div>
        <div class="wide"><label class="form-label" for="is_capitalized">Pembukuan *</label>
            <select name="is_capitalized" id="is_capitalized" class="form-control" required>
                <option value="">Pilih pembukuan</option>
                <option value="1" @selected($capitalized === '1')>Intrakomptabel (memenuhi batas kapitalisasi)</option>
                <option value="0" @selected($capitalized === '0')>Ekstrakomptabel (di bawah batas kapitalisasi)</option>
            </select><small class="form-hint">Batas kapitalisasi mengikuti kebijakan akuntansi pemda setempat.</small></div>
    </div>

    @if(! $asset->exists)
        <div class="table-card iv-card form-grid">
            <h3>Penempatan Awal</h3>
            @include('admin.barang-daerah.assets._placement-fields', ['current' => null])
            <div><label class="form-label" for="condition">Kondisi *</label><select name="condition" id="condition" class="form-control" required>@foreach(BmdAsset::CONDITION_LABELS as $key => $label)<option value="{{ $key }}" @selected(old('condition', 'good') === $key)>{{ $label }}</option>@endforeach</select></div>
            <div><label class="form-label" for="quantity">Jumlah unit *</label><input type="number" min="1" max="100" name="quantity" id="quantity" class="form-control" required value="{{ old('quantity', 1) }}"><small class="form-hint">Tiap unit mendapat NIBAR sendiri.</small></div>
        </div>
    @else
        <div class="table-card iv-card form-grid"><h3>Dasar Perubahan</h3>@include('admin.barang-daerah.assets._source-fields')</div>
    @endif

    <div class="table-card iv-card form-grid">
        <h3>Keterangan dan Dokumen</h3>
        <div class="wide"><label class="form-label" for="notes">Keterangan barang</label><textarea name="notes" id="notes" rows="2" class="form-control">{{ old('notes', $asset->notes) }}</textarea></div>
        @include('partials.document-input', ['class' => 'wide', 'label' => 'Dokumen sumber dan foto', 'hint' => 'Kontrak, BAST, sertifikat, BPKB, atau foto.'])
        <div class="form-foot"><x-button type="submit" submit-loading>Simpan</x-button><x-button :href="$asset->exists ? route('admin.barang-daerah.assets.show', $asset) : route('admin.barang-daerah.assets.index')" variant="secondary">Batal</x-button></div>
    </div>
</form>
<script>
    document.getElementById('group_code').addEventListener('change', function () {
        var group = this.value, code = document.getElementById('item_code');
        document.querySelectorAll('[data-group]').forEach(function (field) {
            field.hidden = field.dataset.group !== group;
            field.querySelector('input').disabled = field.hidden;
        });
        if (group && code.value.indexOf(group + '.') !== 0) code.value = group + '.';
    });
</script>
@endsection
