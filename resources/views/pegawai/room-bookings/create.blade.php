@extends('layouts.app')
@section('title', 'Ajukan Booking Ruangan')

@section('content')
<x-page-head title="Ajukan Booking Ruangan" desc="Isi jadwal dan jumlah peserta dulu. Ruangan yang terpakai atau tidak muat otomatis tidak bisa dipilih." :back="route('pegawai.room-bookings.index')" back-label="Kembali ke Booking Saya" />
@include('partials.flash')
<form method="POST" action="{{ route('pegawai.room-bookings.store') }}" enctype="multipart/form-data" class="table-card iv-card form-grid">
    @csrf
    <h3>Data Booking</h3>
    <div><label class="form-label" for="starts_at">Mulai *</label><input type="datetime-local" name="starts_at" id="starts_at" class="form-control" required min="{{ now()->format('Y-m-d\TH:i') }}" value="{{ old('starts_at') }}"></div>
    <div><label class="form-label" for="ends_at">Selesai *</label><input type="datetime-local" name="ends_at" id="ends_at" class="form-control" required value="{{ old('ends_at') }}"></div>
    <div><label class="form-label" for="attendee_count">Jumlah peserta *</label><input type="number" name="attendee_count" id="attendee_count" class="form-control" min="1" required value="{{ old('attendee_count') }}"></div>
    <div>
        <label class="form-label" for="room_id">Ruangan *</label>
        <select name="room_id" id="room_id" class="form-control" required>
            <option value="">Pilih ruangan</option>
            @foreach($rooms as $r)<option value="{{ $r->id }}" data-capacity="{{ $r->capacity }}" data-label="{{ $r->name }} ({{ $r->capacity }} orang)" data-info="{{ collect([$r->location, $r->facilities, $r->usage_notes])->filter()->join(' · ') }}" @selected(old('room_id') == $r->id)>{{ $r->name }} ({{ $r->capacity }} orang)</option>@endforeach
        </select>
        <small id="roomInfo" aria-live="polite" class="form-hint"></small>
    </div>
    <div class="wide"><label class="form-label" for="purpose">Keperluan *</label><input name="purpose" id="purpose" class="form-control" maxlength="250" required value="{{ old('purpose') }}"></div>
    <div class="wide"><label class="form-label" for="needs">Kebutuhan ruangan</label><input name="needs" id="needs" class="form-control" maxlength="300" placeholder="Misalnya kursi bentuk U, proyektor, 2 mikrofon" value="{{ old('needs') }}"></div>
    <div class="wide">@include('partials.document-input')</div>
    <div class="form-foot"><x-button type="submit" submit-loading>Ajukan</x-button><x-button :href="route('pegawai.room-bookings.index')" variant="secondary">Batal</x-button></div>
</form>
<script>
    (function () {
        var busy = @json($busy), $ = function (id) { return document.getElementById(id); };
        var start = $('starts_at'), end = $('ends_at'), people = $('attendee_count'), room = $('room_id'), info = $('roomInfo');
        function sync() {
            end.min = start.value;
            var free = 0;
            Array.prototype.forEach.call(room.options, function (option) {
                if (!option.value) return;
                var clash = start.value && end.value && busy.find(function (b) { return String(b.room) === option.value && b.start < end.value && b.end > start.value; });
                var small = people.value && Number(people.value) > Number(option.dataset.capacity);
                option.disabled = Boolean(clash || small);
                option.textContent = option.dataset.label + (small ? ' - tidak muat' : clash ? ' - terpakai ' + clash.start.slice(11) + ' s/d ' + clash.end.slice(11) : '');
                if (!option.disabled) free++;
            });
            var chosen = room.selectedOptions[0];
            if (chosen && chosen.disabled) { room.value = ''; chosen = null; }
            info.textContent = chosen && chosen.value ? chosen.dataset.info : (start.value && end.value ? free + ' ruangan bisa dipilih pada jadwal ini.' : '');
        }
        [start, end, people, room].forEach(function (el) { el.addEventListener('change', sync); });
        people.addEventListener('input', sync);
        sync();
    })();
</script>
@endsection
