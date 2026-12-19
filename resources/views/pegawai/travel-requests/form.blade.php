@extends('layouts.app')
@section('title', $travel->exists ? 'Perbaiki Perjalanan Dinas' : 'Ajukan Perjalanan Dinas')

@section('content')
@php
    use App\Models\OfficialTravelRequest;
    $value = fn ($key, $default = null) => old($key, $travel->$key ?? $default);
    $time = fn ($key) => old($key, $travel->$key?->format('Y-m-d\TH:i'));
    $members = $travel->exists ? $travel->participants->where('participant_role', '!=', 'leader') : collect();
    $chosen = array_map('intval', old('participant_ids', $members->pluck('user_id')->filter()->all()));
@endphp
<x-page-head :title="$travel->exists ? 'Perbaiki Perjalanan Dinas' : 'Ajukan Perjalanan Dinas'" desc="Admin menghitung biayanya, lalu Kepala Bagian menyetujui dan surat tugas terbit." :back="$travel->exists ? route('pegawai.travel-requests.show', $travel) : route('pegawai.travel-requests.index')" />
@include('partials.flash')
<form method="POST" enctype="multipart/form-data" action="{{ $travel->exists ? route('pegawai.travel-requests.update', $travel) : route('pegawai.travel-requests.store') }}" class="table-card iv-card form-grid">
    @csrf
    @if($travel->exists) @method('PUT') @endif
    <h3>Data Perjalanan</h3>
    <div class="wide"><label class="form-label" for="purpose">Keperluan *</label><textarea name="purpose" id="purpose" rows="2" maxlength="1000" class="form-control" required>{{ $value('purpose') }}</textarea></div>
    <div><label class="form-label" for="purpose_type">Jenis *</label><select name="purpose_type" id="purpose_type" class="form-control" required>@foreach(OfficialTravelRequest::TYPE_LABELS as $key => $label)<option value="{{ $key }}" @selected($value('purpose_type') === $key)>{{ $label }}</option>@endforeach</select></div>
    <div><label class="form-label" for="basis">Dasar *</label><input name="basis" id="basis" class="form-control" maxlength="200" required placeholder="Nomor undangan atau disposisi" value="{{ $value('basis') }}"></div>
    <div><label class="form-label" for="scope">Wilayah *</label><select name="scope" id="scope" class="form-control" required>@foreach(OfficialTravelRequest::SCOPE_LABELS as $key => $label)<option value="{{ $key }}" @selected($value('scope') === $key)>{{ $label }}</option>@endforeach</select></div>
    <div id="provinceField"><label class="form-label" for="province">Provinsi tujuan *</label><select name="province" id="province" class="form-control">@foreach($provinces as $province)<option value="{{ $province }}" @selected($value('province', config('travel.home_province')) === $province)>{{ $province }}</option>@endforeach</select></div>
    <div class="wide"><label class="form-label" for="destination">Tempat tujuan *</label><input name="destination" id="destination" class="form-control" maxlength="255" required placeholder="Nama instansi dan kota" value="{{ $value('destination') }}"></div>
    <div><label class="form-label" for="departure_at">Berangkat *</label><input type="datetime-local" name="departure_at" id="departure_at" class="form-control" required min="{{ now()->format('Y-m-d\TH:i') }}" value="{{ $time('departure_at') }}"></div>
    <div><label class="form-label" for="return_at">Kembali *</label><input type="datetime-local" name="return_at" id="return_at" class="form-control" required value="{{ $time('return_at') }}"></div>
    <div class="wide"><label class="form-label" for="transport_mode">Angkutan *</label><select name="transport_mode" id="transport_mode" class="form-control" required>@foreach(OfficialTravelRequest::TRANSPORT_LABELS as $key => $label)<option value="{{ $key }}" @selected($value('transport_mode') === $key)>{{ $label }}</option>@endforeach</select><small id="carHint" class="form-hint">Mobilnya dipesan terpisah lewat menu Kendaraan.</small></div>
    <div class="wide">
        <label class="form-label" for="peopleSearch">Pegawai yang ikut, selain Anda</label>
        <input type="search" id="peopleSearch" class="form-control" placeholder="Cari nama" autocomplete="off">
        <div id="peopleList" style="display:grid; grid-template-columns:repeat(auto-fill, minmax(210px, 1fr)); gap:2px 12px; max-height:168px; overflow:auto; margin-top:8px; padding:10px 12px; border:1px solid var(--border-color); border-radius:10px;">
            @foreach($people as $person)<label style="display:flex; align-items:center; gap:8px; padding:4px 0; font-size:13px; color:var(--text-main); cursor:pointer;"><input type="checkbox" name="participant_ids[]" value="{{ $person->id }}" @checked(in_array((int) $person->id, $chosen, true))> <span>{{ $person->name }}</span></label>@endforeach
        </div>
        <small id="peopleCount" class="form-hint"></small>
    </div>
    <div class="wide"><label class="form-label" for="guests">Peserta luar</label><textarea name="guests" id="guests" rows="2" maxlength="2000" class="form-control" placeholder="Satu nama per baris">{{ old('guests', $members->whereNull('user_id')->pluck('participant_name')->join("\n")) }}</textarea></div>
    <div class="wide">@include('partials.document-input', ['label' => 'Undangan atau surat dasar'])</div>
    <div class="form-foot"><x-button type="submit" submit-loading>{{ $travel->exists ? 'Ajukan Ulang' : 'Ajukan' }}</x-button><x-button :href="$travel->exists ? route('pegawai.travel-requests.show', $travel) : route('pegawai.travel-requests.index')" variant="secondary">Batal</x-button></div>
</form>
<script>
    (function () {
        var get = function (id) { return document.getElementById(id); };
        var boxes = Array.prototype.slice.call(get('peopleList').querySelectorAll('input'));
        function sync() {
            var local = get('scope').value === 'local';
            get('provinceField').hidden = local; get('province').disabled = local;
            get('carHint').hidden = get('transport_mode').value !== 'dinas';
            var count = boxes.filter(function (box) { return box.checked; }).length;
            get('peopleCount').textContent = count ? count + ' pegawai dipilih' : '';
        }
        get('scope').addEventListener('change', sync); get('transport_mode').addEventListener('change', sync); get('peopleList').addEventListener('change', sync); sync();
        get('departure_at').addEventListener('change', function () { get('return_at').min = this.value; });
        get('peopleSearch').addEventListener('input', function () {
            var term = this.value.toLowerCase();
            boxes.forEach(function (box) { box.parentNode.style.display = box.parentNode.textContent.toLowerCase().indexOf(term) < 0 ? 'none' : 'flex'; });
        });
    })();
</script>
@endsection
