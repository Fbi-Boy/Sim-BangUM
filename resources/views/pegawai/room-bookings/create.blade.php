@extends('layouts.app')
@section('title', 'Ajukan Booking Ruangan')

@section('content')
<div class="page-head"><div><h2>Ajukan Booking Ruangan</h2><p>Pengajuan akan ditinjau oleh pejabat.</p></div></div>
@include('partials.flash')

<form method="POST" action="{{ route('pegawai.room-bookings.store') }}" enctype="multipart/form-data" class="card" style="max-width:640px; padding:24px; display:grid; gap:16px;">
    @csrf
    <div>
        <label class="form-label" for="room_id">Ruangan *</label>
        <select name="room_id" id="room_id" class="form-control" required>
            <option value="">-- Pilih ruangan --</option>
            @foreach($rooms as $r)<option value="{{ $r->id }}" @selected(old('room_id') == $r->id)>{{ $r->name }} (kapasitas {{ $r->capacity }})</option>@endforeach
        </select>
    </div>
    <div><label class="form-label" for="purpose">Keperluan *</label><input name="purpose" id="purpose" class="form-control" maxlength="250" required value="{{ old('purpose') }}"></div>
    <div><label class="form-label" for="attendee_count">Jumlah peserta *</label><input type="number" name="attendee_count" id="attendee_count" class="form-control" min="1" required value="{{ old('attendee_count') }}"></div>
    <div><label class="form-label" for="starts_at">Mulai *</label><input type="datetime-local" name="starts_at" id="starts_at" class="form-control" required value="{{ old('starts_at') }}"></div>
    <div><label class="form-label" for="ends_at">Selesai *</label><input type="datetime-local" name="ends_at" id="ends_at" class="form-control" required value="{{ old('ends_at') }}"></div>
    @include('partials.document-input')
    <div style="display:flex; gap:8px;"><x-button type="submit" submit-loading>Ajukan</x-button><x-button :href="route('pegawai.room-bookings.index')" variant="secondary">Batal</x-button></div>
</form>
@endsection
