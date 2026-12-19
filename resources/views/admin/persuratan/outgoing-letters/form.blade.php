@extends('layouts.app')
@php $title = $letter->exists ? 'Ubah Surat Keluar' : 'Draft Surat Keluar'; @endphp
@section('title', $title)

@section('content')
<x-page-head :title="$title" desc="Nomor resmi diisi nanti, setelah surat disetujui Kepala Bagian." :back="$letter->exists ? route('admin.persuratan.outgoing-letters.show', $letter) : route('admin.persuratan.outgoing-letters.index')" />
@include('partials.flash')
@if($letter->status === 'returned' && $letter->review_note)
    <div class="alert alert-error" style="margin-bottom:16px;"><strong>Catatan perbaikan:</strong> {{ $letter->review_note }}</div>
@endif

<form method="POST" enctype="multipart/form-data" class="table-card iv-card form-grid"
      action="{{ $letter->exists ? route('admin.persuratan.outgoing-letters.update', $letter) : route('admin.persuratan.outgoing-letters.store') }}">
    @csrf
    @if($letter->exists) @method('PUT') @endif
    <h3>Data Surat</h3>
    <div><label class="form-label" for="recipient_name">Tujuan surat *</label><input name="recipient_name" id="recipient_name" class="form-control" maxlength="180" required value="{{ old('recipient_name', $letter->recipient_name) }}" placeholder="Instansi atau nama penerima"></div>
    <div><label class="form-label" for="subject">Perihal *</label><input name="subject" id="subject" class="form-control" maxlength="250" required value="{{ old('subject', $letter->subject) }}" placeholder="Contoh: Undangan Rapat Koordinasi"></div>
    <div>
        <label class="form-label" for="incoming_letter_id">Membalas surat masuk</label>
        <select name="incoming_letter_id" id="incoming_letter_id" class="form-control">
            <option value="">Bukan surat balasan</option>
            @foreach($incomingLetters as $in)
                <option value="{{ $in->id }}" @selected(old('incoming_letter_id', $letter->incoming_letter_id) == $in->id)>{{ $in->agendaNumber() }} · {{ Str::limit($in->subject, 60) }} ({{ $in->sender_name }})</option>
            @endforeach
        </select>
    </div>
    <div><label class="form-label" for="letter_date">Tanggal surat</label><input type="date" name="letter_date" id="letter_date" class="form-control" value="{{ old('letter_date', $letter->letter_date?->format('Y-m-d')) }}"></div>
    <div><label class="form-label" for="body_summary">Ringkasan isi</label><textarea name="body_summary" id="body_summary" rows="5" class="form-control" placeholder="Gambaran isi atau tujuan surat">{{ old('body_summary', $letter->body_summary) }}</textarea></div>
    @include('partials.document-input', ['label' => 'Tambah lampiran (konsep surat, data pendukung)'])
    <div class="form-foot"><x-button type="submit" submit-loading>Simpan</x-button><x-button :href="$letter->exists ? route('admin.persuratan.outgoing-letters.show', $letter) : route('admin.persuratan.outgoing-letters.index')" variant="secondary">Batal</x-button></div>
</form>
@endsection
