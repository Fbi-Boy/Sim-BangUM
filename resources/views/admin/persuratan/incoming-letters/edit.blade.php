@extends('layouts.app')
@section('title', 'Ubah Surat Masuk')

@section('content')
<x-page-head :title="'Ubah Surat Masuk '.$letter->agendaNumber()" desc="Perbaiki data surat atau tambahkan lampiran yang tertinggal." :back="route('admin.persuratan.incoming-letters.show', $letter)" />
@include('partials.flash')
<form method="POST" action="{{ route('admin.persuratan.incoming-letters.update', $letter) }}" enctype="multipart/form-data" class="table-card iv-card form-grid">
    @csrf
    @method('PUT')
    <h3>Data Surat</h3>
    <div><label class="form-label" for="sender_name">Nama pengirim *</label><input name="sender_name" id="sender_name" class="form-control" maxlength="180" required value="{{ old('sender_name', $letter->sender_name) }}"></div>
    <div><label class="form-label" for="subject">Perihal *</label><input name="subject" id="subject" class="form-control" maxlength="250" required value="{{ old('subject', $letter->subject) }}"></div>
    <div><label class="form-label" for="external_letter_number">Nomor surat</label><input name="external_letter_number" id="external_letter_number" class="form-control" maxlength="120" value="{{ old('external_letter_number', $letter->external_letter_number) }}"></div>
    <div><label class="form-label" for="letter_date">Tanggal surat</label><input type="date" name="letter_date" id="letter_date" class="form-control" max="{{ now()->format('Y-m-d') }}" value="{{ old('letter_date', $letter->letter_date?->format('Y-m-d')) }}"></div>
    @include('admin.persuratan.incoming-letters._extra-fields')
    <div><label class="form-label" for="summary">Ringkasan</label><textarea name="summary" id="summary" rows="4" class="form-control">{{ old('summary', $letter->summary) }}</textarea></div>
    @include('partials.document-input', ['label' => 'Tambah lampiran'])
    <div class="form-foot"><x-button type="submit" submit-loading>Simpan Perubahan</x-button><x-button :href="route('admin.persuratan.incoming-letters.show', $letter)" variant="secondary">Batal</x-button></div>
</form>
@endsection
