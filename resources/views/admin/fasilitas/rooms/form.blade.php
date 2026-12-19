@extends('layouts.app')
@section('title', $room->exists ? 'Ubah Ruangan' : 'Tambah Ruangan')

@section('content')
@php use App\Models\Room; @endphp
<x-page-head :title="$room->exists ? 'Ubah Ruangan' : 'Tambah Ruangan'" desc="Kapasitas dan fasilitas tampil saat pegawai memilih ruangan." :back="route('admin.fasilitas.rooms.index')" back-label="Kembali ke Daftar Ruangan" />
@include('partials.flash')
<form method="POST" action="{{ $room->exists ? route('admin.fasilitas.rooms.update', $room) : route('admin.fasilitas.rooms.store') }}" class="table-card iv-card form-grid">
    @csrf
    @if($room->exists) @method('PUT') @endif
    <h3>Data Ruangan</h3>
    <div><label class="form-label" for="room_code">Kode *</label><input name="room_code" id="room_code" class="form-control" maxlength="50" required value="{{ old('room_code', $room->room_code) }}"></div>
    <div><label class="form-label" for="name">Nama *</label><input name="name" id="name" class="form-control" maxlength="160" required value="{{ old('name', $room->name) }}"></div>
    <div><label class="form-label" for="room_type">Tipe *</label><select name="room_type" id="room_type" class="form-control" required>@foreach(Room::TYPE_LABELS as $value => $label)<option value="{{ $value }}" @selected(old('room_type', $room->room_type) === $value)>{{ $label }}</option>@endforeach</select></div>
    <div><label class="form-label" for="capacity">Kapasitas (orang) *</label><input type="number" name="capacity" id="capacity" class="form-control" min="1" max="1000" required value="{{ old('capacity', $room->capacity) }}"></div>
    <div><label class="form-label" for="location">Lokasi</label><input name="location" id="location" class="form-control" maxlength="150" placeholder="Gedung dan lantai" value="{{ old('location', $room->location) }}"></div>
    @if($room->exists)
        <div><label class="form-label" for="status">Status *</label><select name="status" id="status" class="form-control" required>@foreach(Room::STATUS_LABELS as $value => $label)<option value="{{ $value }}" @selected(old('status', $room->status) === $value)>{{ $label }}</option>@endforeach</select></div>
    @endif
    <div class="wide"><label class="form-label" for="facilities">Fasilitas</label><input name="facilities" id="facilities" class="form-control" maxlength="300" placeholder="Proyektor, pengeras suara, AC" value="{{ old('facilities', $room->facilities) }}"></div>
    <div class="wide"><label class="form-label" for="usage_notes">Catatan pemakaian</label><textarea name="usage_notes" id="usage_notes" rows="3" maxlength="1000" class="form-control">{{ old('usage_notes', $room->usage_notes) }}</textarea></div>
    <div class="form-foot"><x-button type="submit" submit-loading>Simpan</x-button><x-button :href="route('admin.fasilitas.rooms.index')" variant="secondary">Batal</x-button></div>
</form>
@endsection
