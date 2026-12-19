<div><label class="form-label" for="organizational_unit_id">Unit pemakai</label>
    <select name="organizational_unit_id" id="organizational_unit_id" class="form-control"><option value="">-</option>@foreach($units as $unit)<option value="{{ $unit->id }}" @selected(old('organizational_unit_id', $current?->organizational_unit_id) == $unit->id)>{{ $unit->name }}</option>@endforeach</select></div>
<div><label class="form-label" for="room_id">Ruangan</label>
    <select name="room_id" id="room_id" class="form-control"><option value="">-</option>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected(old('room_id', $current?->room_id) == $room->id)>{{ $room->name }}</option>@endforeach</select></div>
<div><label class="form-label" for="holder_name">Pemakai / penanggung jawab</label><input name="holder_name" id="holder_name" class="form-control" maxlength="150" value="{{ old('holder_name', $current?->holder_name) }}"></div>
