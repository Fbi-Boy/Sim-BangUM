{{-- Isian biaya kendaraan: $types (kode yang boleh dipilih) --}}
@php use App\Models\VehicleExpense; @endphp
<div><label class="form-label" for="type">Jenis *</label><select name="type" id="type" class="form-control" required>@foreach($types as $key)<option value="{{ $key }}" @selected(old('type') === $key)>{{ VehicleExpense::TYPE_LABELS[$key] }}</option>@endforeach</select></div>
<div><label class="form-label" for="spent_on">Tanggal pada bukti *</label><input type="date" name="spent_on" id="spent_on" class="form-control" required max="{{ now()->format('Y-m-d') }}" value="{{ old('spent_on', now()->format('Y-m-d')) }}"></div>
<div data-for="fuel"><label class="form-label" for="fuel_type">Jenis BBM *</label><select name="fuel_type" id="fuel_type" class="form-control" required>@foreach(VehicleExpense::FUEL_TYPES as $fuel)<option @selected(old('fuel_type') === $fuel)>{{ $fuel }}</option>@endforeach</select><small class="form-hint">Kendaraan dinas memakai BBM nonsubsidi.</small></div>
<div data-for="fuel"><label class="form-label" for="liters">Jumlah (liter / kWh) *</label><input type="number" step="0.01" min="0.1" name="liters" id="liters" class="form-control" required value="{{ old('liters') }}"></div>
<div><label class="form-label" for="cost">Total biaya (Rp) *</label><input type="number" min="1" step="0.01" name="cost" id="cost" class="form-control" required value="{{ old('cost') }}"></div>
<div><label class="form-label" for="vendor">SPBU / bengkel / penyedia *</label><input name="vendor" id="vendor" class="form-control" required maxlength="150" value="{{ old('vendor') }}"></div>
<div><label class="form-label" for="receipt_number">Nomor struk / nota</label><input name="receipt_number" id="receipt_number" class="form-control" maxlength="100" value="{{ old('receipt_number') }}"></div>
<div><label class="form-label" for="odometer">Km saat itu <span data-for="fuel">*</span></label><input type="number" min="0" step="0.1" name="odometer" id="odometer" class="form-control" value="{{ old('odometer') }}"></div>
<div data-for="service repair tax toll other"><label class="form-label" for="description">Pekerjaan / keterangan *</label><input name="description" id="description" class="form-control" required maxlength="300" value="{{ old('description') }}"></div>
<div data-for="service repair"><label class="form-label" for="materials">Barang / bahan yang dipakai</label><input name="materials" id="materials" class="form-control" maxlength="300" value="{{ old('materials') }}" placeholder="Misalnya oli 4 liter, filter oli"></div>
{{ $slot ?? '' }}
@include('partials.document-input', ['optional' => false, 'label' => 'Foto struk / nota *', 'hint' => 'Wajib, kecuali struk tidak diperoleh.'])
<div><label class="form-label" for="no_receipt_reason">Pernyataan bila struk tidak ada</label><input name="no_receipt_reason" id="no_receipt_reason" class="form-control" maxlength="300" value="{{ old('no_receipt_reason') }}" placeholder="Alasan struk tidak diperoleh"></div>
<script>
(function () {
    var type = document.getElementById('type'), form = type.form;
    function sync() {
        form.querySelectorAll('[data-for]').forEach(function (box) {
            box.hidden = box.dataset.for.split(' ').indexOf(type.value) < 0;
            box.querySelectorAll('input, select').forEach(function (field) { field.disabled = box.hidden; });
        });
        document.getElementById('odometer').required = type.value === 'fuel';
    }
    type.addEventListener('change', sync);
    document.addEventListener('DOMContentLoaded', sync);
})();
</script>
