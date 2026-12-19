@php $letter ??= null; @endphp
<div class="wide" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(140px, 1fr)); gap:16px;">
    <div><label class="form-label" for="received_at">Tanggal Diterima *</label><input type="date" name="received_at" id="received_at" class="form-control" required max="{{ now()->format('Y-m-d') }}" value="{{ old('received_at', ($letter?->received_at ?? now())->format('Y-m-d')) }}"></div>
    <div><label class="form-label" for="confidentiality">Sifat</label><select name="confidentiality" id="confidentiality" class="form-control">@foreach(\App\Models\IncomingLetter::CONFIDENTIALITY_LABELS as $key => $label)<option value="{{ $key }}" @selected(old('confidentiality', $letter?->confidentiality) === $key)>{{ $label }}</option>@endforeach</select></div>
    <div><label class="form-label" for="urgency">Kecepatan</label><select name="urgency" id="urgency" class="form-control">@foreach(\App\Models\IncomingLetter::URGENCY_LABELS as $key => $label)<option value="{{ $key }}" @selected(old('urgency', $letter?->urgency) === $key)>{{ $label }}</option>@endforeach</select></div>
</div>
