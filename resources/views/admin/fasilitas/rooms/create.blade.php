@extends('layouts.app')
@section('title', 'Tambah Ruangan')

@section('content')
<div class="page-head"><div><h2>Tambah Ruangan</h2><p>Ruangan aktif bisa langsung dibooking pegawai.</p></div></div>
@include('partials.flash')

<form method="POST" action="{{ route('admin.fasilitas.rooms.store') }}" class="card" style="max-width:640px; padding:24px; display:grid; gap:16px;">
    @csrf
    <div><label class="form-label" for="room_code">Kode *</label><input name="room_code" id="room_code" class="form-control" required value="{{ old('room_code') }}"></div>
    <div><label class="form-label" for="name">Nama *</label><input name="name" id="name" class="form-control" required value="{{ old('name') }}"></div>
    <div><label class="form-label" for="capacity">Kapasitas *</label><input type="number" name="capacity" id="capacity" class="form-control" min="1" max="1000" required value="{{ old('capacity') }}"></div>
    <div>
        <label class="form-label" for="room_type">Tipe *</label>
        <select name="room_type" id="room_type" class="form-control" required>
            @foreach(['meeting' => 'Ruang rapat', 'auditorium' => 'Aula', 'reception' => 'Ruang tamu', 'other' => 'Lainnya'] as $value => $label)<option value="{{ $value }}" @selected(old('room_type') === $value)>{{ $label }}</option>@endforeach
        </select>
    </div>
    <div><label class="form-label" for="usage_notes">Catatan</label><textarea name="usage_notes" id="usage_notes" rows="3" class="form-control">{{ old('usage_notes') }}</textarea></div>
    <div style="display:flex; gap:8px;"><x-button type="submit" submit-loading>Simpan</x-button><x-button :href="route('admin.fasilitas.rooms.index')" variant="secondary">Batal</x-button></div>
</form>
@endsection
