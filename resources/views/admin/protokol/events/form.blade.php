@extends('layouts.app')
@section('title', $event->exists ? 'Ubah Kegiatan' : 'Kegiatan Baru')

@section('content')
@php
    use App\Models\Event;
    $value = fn ($key) => old($key, $event->$key);
    $time = fn ($key) => old($key, $event->$key?->format('Y-m-d\TH:i'));
@endphp
<x-page-head :title="$event->exists ? 'Ubah Kegiatan' : 'Kegiatan Baru'" :desc="$event->status === 'approved' ? 'Bila jadwal, tempat, atau jumlah peserta berubah, kegiatan perlu disetujui ulang.' : 'Setelah disimpan, kegiatan langsung diajukan ke Kasubbag atau Kabag.'" :back="$event->exists ? route('admin.protokol.events.show', $event) : route('admin.protokol.events.index')" />
@include('partials.flash')
<form method="POST" enctype="multipart/form-data" action="{{ $event->exists ? route('admin.protokol.events.update', $event) : route('admin.protokol.events.store') }}" class="table-card iv-card form-grid">
    @csrf
    @if($event->exists) @method('PUT') @endif
    <h3>Data Kegiatan</h3>
    <div class="wide"><label class="form-label" for="title">Nama kegiatan *</label><input name="title" id="title" class="form-control" maxlength="220" required value="{{ $value('title') }}"></div>
    <div><label class="form-label" for="event_type">Jenis *</label><select name="event_type" id="event_type" class="form-control" required><option value="">Pilih jenis</option>@foreach(Event::TYPE_LABELS as $key => $label)<option value="{{ $key }}" @selected($value('event_type') === $key)>{{ $label }}</option>@endforeach</select></div>
    <div><label class="form-label" for="leader">Pejabat yang memimpin atau hadir</label><input name="leader" id="leader" class="form-control" maxlength="150" value="{{ $value('leader') }}"></div>
    <div><label class="form-label" for="starts_at">Mulai *</label><input type="datetime-local" name="starts_at" id="starts_at" class="form-control" required min="{{ now()->format('Y-m-d\TH:i') }}" value="{{ $time('starts_at') }}"></div>
    <div><label class="form-label" for="ends_at">Selesai *</label><input type="datetime-local" name="ends_at" id="ends_at" class="form-control" required value="{{ $time('ends_at') }}"></div>
    <div><label class="form-label" for="attendee_count">Perkiraan peserta *</label><input type="number" min="1" name="attendee_count" id="attendee_count" class="form-control" required value="{{ $value('attendee_count') }}"></div>
    <div><label class="form-label" for="room_id">Tempat *</label><select name="room_id" id="room_id" class="form-control"><option value="">Tempat lain (tulis sendiri)</option>@foreach($rooms as $r)<option value="{{ $r->id }}" @selected($value('room_id') == $r->id)>{{ $r->name }} ({{ $r->capacity }} orang)</option>@endforeach</select><small id="roomHint" class="form-hint">Ruangan kantor otomatis dibooking saat kegiatan disetujui.</small></div>
    <div id="locationField" class="wide"><label class="form-label" for="location">Nama dan alamat tempat *</label><input name="location" id="location" class="form-control" maxlength="255" value="{{ $value('location') }}"></div>
    <div><label class="form-label" for="dress_code">Pakaian</label><input name="dress_code" id="dress_code" class="form-control" maxlength="150" placeholder="PDH, batik, PSL" value="{{ $value('dress_code') }}"></div>
    <div><label class="form-label" for="basis">Dasar kegiatan</label><input name="basis" id="basis" class="form-control" maxlength="200" placeholder="Nomor surat atau undangan" value="{{ $value('basis') }}"></div>
    <div class="wide"><label class="form-label" for="needs">Kebutuhan tempat</label><input name="needs" id="needs" class="form-control" maxlength="300" placeholder="Susunan kursi, mimbar, pengeras suara" value="{{ $value('needs') }}"></div>
    <div class="wide"><label class="form-label" for="description">Keterangan</label><textarea name="description" id="description" rows="3" maxlength="2000" class="form-control">{{ $value('description') }}</textarea></div>
    <div class="wide">@include('partials.document-input', ['label' => 'Surat atau undangan'])</div>
    <div class="form-foot"><x-button type="submit" submit-loading>{{ $event->exists ? 'Simpan' : 'Ajukan' }}</x-button><x-button :href="$event->exists ? route('admin.protokol.events.show', $event) : route('admin.protokol.events.index')" variant="secondary">Batal</x-button></div>
</form>
<script>
    (function () {
        var room = document.getElementById('room_id'), field = document.getElementById('locationField'), input = document.getElementById('location');
        function sync() { var other = !room.value; field.hidden = !other; input.required = other; input.disabled = !other; document.getElementById('roomHint').hidden = other; }
        room.addEventListener('change', sync); sync();
        var start = document.getElementById('starts_at'), end = document.getElementById('ends_at');
        start.addEventListener('change', function () { end.min = start.value; });
    })();
</script>
@endsection
