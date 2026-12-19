@extends('layouts.app')
@php $title = $record->exists ? 'Ubah Arsip '.$record->archive_code : 'Daftarkan Arsip'; @endphp
@section('title', $title)

@section('content')
<x-page-head :title="$title" desc="Kode arsip dibuat otomatis. Masa aktif dihitung dari klasifikasi dan tanggal dokumen." :back="$record->exists ? route('admin.arsip.records.show', $record) : route($source ? 'admin.arsip.ready-letters.index' : 'admin.arsip.records.index')" />
@include('partials.flash')
@if($source)
    <div class="table-card iv-card" style="font-size:13px; line-height:1.7; color:var(--text-main);">
        <strong>Berasal dari {{ $source instanceof \App\Models\IncomingLetter ? 'surat masuk' : 'surat keluar' }} {{ $source->agendaNumber() }}</strong><br>
        {{ $source->subject }}<br>
        <span style="color:var(--text-muted);">{{ $source->documents->count() }} lampiran surat otomatis ikut tampil di arsip, tidak perlu diunggah ulang.</span>
    </div>
@endif

<form method="POST" enctype="multipart/form-data" class="table-card iv-card form-grid"
      action="{{ $record->exists ? route('admin.arsip.records.update', $record) : route('admin.arsip.records.store') }}">
    @csrf
    @if($record->exists) @method('PUT') @elseif($sourceKey)<input type="hidden" name="source" value="{{ $sourceKey }}">@endif
    <h3>Data Arsip</h3>
    <div>
        <label class="form-label" for="archive_classification_id">Klasifikasi *</label>
        <select name="archive_classification_id" id="archive_classification_id" class="form-control" required>
            <option value="">Pilih klasifikasi arsip</option>
            @foreach($classifications as $c)
                <option value="{{ $c->id }}" @selected(old('archive_classification_id', $record->archive_classification_id) == $c->id)>{{ $c->code }} · {{ $c->name }} ({{ $c->retention_active_months ? 'aktif '.$c->retention_active_months.' bulan' : 'tanpa batas retensi' }})</option>
            @endforeach
        </select>
    </div>
    <div><label class="form-label" for="title">Judul arsip *</label><input name="title" id="title" class="form-control" maxlength="200" required value="{{ old('title', $record->title) }}" placeholder="Contoh: Laporan Kegiatan Tahun 2026"></div>
    <div><label class="form-label" for="record_date">Tanggal dokumen</label><input type="date" name="record_date" id="record_date" class="form-control" max="{{ now()->format('Y-m-d') }}" value="{{ old('record_date', $record->record_date?->format('Y-m-d')) }}"></div>
    <div><label class="form-label" for="physical_location">Lokasi fisik</label><input name="physical_location" id="physical_location" class="form-control" maxlength="180" value="{{ old('physical_location', $record->physical_location) }}" placeholder="Contoh: Rak A-2, Lemari 3"></div>
    <div><label class="form-label" for="description">Keterangan</label><textarea name="description" id="description" rows="4" class="form-control" placeholder="Ringkasan atau keterangan tambahan">{{ old('description', $record->description) }}</textarea></div>
    @include('partials.document-input', ['label' => 'Tambah lampiran', 'hint' => 'Hasil pindai atau dokumen digital.'])
    <div class="form-foot"><x-button type="submit" submit-loading>Simpan</x-button><x-button :href="$record->exists ? route('admin.arsip.records.show', $record) : route($source ? 'admin.arsip.ready-letters.index' : 'admin.arsip.records.index')" variant="secondary">Batal</x-button></div>
</form>
@endsection
