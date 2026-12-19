@extends('layouts.app')
@section('title', 'Detail Perjalanan Dinas')

@section('content')
@php
    use App\Support\TravelCost;
    $overnight = $travel->nights() > 0 && $travel->scope !== 'local';
    $waiting = in_array($travel->status, ['submitted', 'verified'], true);
@endphp
<style>
    .tv-person { border-top:1px solid var(--border-color); padding:16px 0; } .tv-person:first-of-type { border-top:0; padding-top:0; }
    .tv-person header { display:flex; justify-content:space-between; gap:12px; margin-bottom:12px; font-size:13.5px; color:var(--text-main); }
    .tv-fields { display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:12px; }
</style>
<x-page-head :title="$travel->place()" :desc="$travel->request_number" :back="route('admin.perjalanan-dinas.requests.index')" back-label="Kembali ke Daftar Perjalanan" :badge="[$travel->statusBadge(), $travel->statusLabel()]">
    @if($travel->assignment_number)<x-button :href="route('travel-requests.print', $travel)">Cetak Surat Tugas</x-button>@endif
</x-page-head>
@include('partials.flash')
<div class="iv-grid">
    <div>
        @if($canVerify)
        <div class="table-card iv-card">
            <h3>Rincian Biaya</h3>
            <form method="POST" action="{{ route('admin.perjalanan-dinas.requests.verify', $travel) }}" id="costForm">@csrf
                @foreach($travel->participants as $person)
                    @php $last = $person->tier ? $person : ($known[$person->user_id] ?? null); $field = "people.{$person->id}"; @endphp
                    <div class="tv-person" data-person>
                        <header><b>{{ $person->participant_name }}</b><span data-subtotal style="font-weight:600; white-space:nowrap;"></span></header>
                        <div class="tv-fields">
                            <div><label class="form-label" for="pos-{{ $person->id }}">Jabatan *</label><input name="people[{{ $person->id }}][position]" id="pos-{{ $person->id }}" class="form-control" maxlength="150" required value="{{ old("$field.position", $last?->position ?? $person->user?->position) }}"></div>
                            <div><label class="form-label" for="nip-{{ $person->id }}">NIP</label><input name="people[{{ $person->id }}][employee_number]" id="nip-{{ $person->id }}" class="form-control" maxlength="30" value="{{ old("$field.employee_number", $last?->employee_number ?? $person->user?->employee_number) }}"></div>
                            <div><label class="form-label" for="tier-{{ $person->id }}">Tingkat biaya *</label><select name="people[{{ $person->id }}][tier]" id="tier-{{ $person->id }}" class="form-control" required data-tier><option value="">Pilih pangkat atau eselon</option>@foreach(config('travel.tiers') as $key => $tier)<option value="{{ $key }}" @selected(old("$field.tier", $last?->tier ?? ($person->user_id ? null : 'lain')) === $key)>{{ $tier[0] }}</option>@endforeach</select></div>
                            @if($overnight)<div><label class="form-label" for="lodging-{{ $person->id }}">Penginapan *</label><select name="people[{{ $person->id }}][lodging_mode]" id="lodging-{{ $person->id }}" class="form-control" data-lodging>@foreach(TravelCost::LODGING_LABELS as $key => $label)<option value="{{ $key }}" @selected(old("$field.lodging_mode", $person->lodging_mode) === $key)>{{ $label }}</option>@endforeach</select></div>@else<input type="hidden" name="people[{{ $person->id }}][lodging_mode]" value="none" data-lodging>@endif
                            @if($travel->scope !== 'local')<div><label class="form-label" for="transport-{{ $person->id }}">Transport pulang pergi (Rp)</label><input type="number" min="0" step="0.01" name="people[{{ $person->id }}][transport]" id="transport-{{ $person->id }}" class="form-control" value="{{ old("$field.transport", $person->transport_amount ?: null) }}" data-transport></div>@endif
                        </div>
                        <div class="cell-sub" data-detail style="margin-top:10px;"></div>
                    </div>
                @endforeach
                <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; border-top:1px solid var(--border-color); padding-top:16px;"><b style="font-size:14px; color:var(--text-main);">Jumlah <span data-total>Rp 0</span></b><x-button type="submit">{{ $travel->status === 'verified' ? 'Simpan Perubahan' : 'Teruskan ke Kabag' }}</x-button></div>
            </form>
        </div>
        @endif
        @include('partials.travel-detail')
    </div>
    <div>
        <div class="table-card iv-card">
            <h3>Langkah Berikutnya</h3>
            <p class="iv-text" style="margin:0;">
                @if($waiting && $travel->isTooLate()) Tanggal berangkat sudah lewat, surat tugas tidak bisa terbit mundur. Kembalikan ke pemohon.
                @elseif($waiting && ! $travel->province) Provinsi tujuan belum diisi. Kembalikan ke pemohon.
                @elseif($travel->status === 'submitted') Cocokkan data dengan surat dasarnya, isi tingkat biaya, lalu teruskan ke Kabag.
                @elseif($travel->status === 'verified') Menunggu keputusan Kepala Bagian. Rincian biaya masih bisa diperbaiki.
                @elseif($travel->needsReport()) Menunggu LPJ dari {{ $travel->requester->name }}, batas {{ $travel->reportDeadline()->format('d-m-Y') }}.
                @elseif($travel->status === 'approved') Surat tugas sudah terbit. Cetak untuk ditandatangani Kepala Bagian.
                @elseif($travel->status === 'reported') LPJ sedang diperiksa bendahara.
                @elseif($travel->status === 'rejected') Menunggu pemohon memperbaiki.
                @else Tidak ada. Perjalanan ini sudah {{ mb_strtolower($travel->statusLabel()) }}. @endif
            </p>
            @if($waiting)<form method="POST" action="{{ route('admin.perjalanan-dinas.requests.return', $travel) }}" style="margin-top:14px;" onsubmit="var r = prompt('Apa yang perlu diperbaiki?'); if (!r || !r.trim()) return false; this.rejection_reason.value = r;">@csrf<input type="hidden" name="rejection_reason"><x-button type="submit" variant="danger-soft" size="sm">Kembalikan ke Pemohon</x-button></form>@endif
        </div>
        <div class="table-card iv-card">
            <h3>Aturan Biaya</h3>
            <p class="iv-text" style="margin:0;">
                @if($travel->isShort()) Perjalanan sampai 8 jam tidak mendapat uang harian.
                @elseif($travel->scope === 'local') Dalam kabupaten hanya ada transport lokal {{ 'Rp '.number_format(config('travel.local_transport'), 0, ',', '.') }} per hari untuk PPPK dan pihak lain yang tidak memakai kendaraan dinas.
                @else Uang harian lumpsum. Transport dan hotel dibayar sesuai bukti. Eselon III ke bawah satu kamar berdua: pilih "Sekamar" untuk salah satunya. @endif
                Tarif: {{ config('travel.standard_source') }}.
            </p>
        </div>
    </div>
</div>
@if($canVerify)
<script>
    (function () {
        var rates = @json($rates), days = {{ $travel->days() }}, nights = {{ $overnight ? $travel->nights() : 0 }}, share = {{ config('travel.no_hotel_share') }}, local = {{ $travel->scope === 'local' ? 'true' : 'false' }};
        var form = document.getElementById('costForm');
        var rp = function (value) { return 'Rp ' + Math.round(value).toLocaleString('id-ID'); };
        function sync() {
            var total = 0;
            form.querySelectorAll('[data-person]').forEach(function (row) {
                var rate = rates[row.querySelector('[data-tier]').value], detail = row.querySelector('[data-detail]'), subtotal = row.querySelector('[data-subtotal]');
                if (!rate) { detail.textContent = ''; subtotal.textContent = ''; return; }
                var mode = row.querySelector('[data-lodging]').value, input = row.querySelector('[data-transport]');
                var parts = {
                    'Uang harian': rate.daily * days,
                    'Transport': local ? rate.local_transport * days : (parseFloat(input.value) || 0),
                    'Penginapan': mode === 'hotel' ? rate.lodging * nights : (mode === 'allowance' ? Math.round(rate.lodging * share) * nights : 0),
                    'Representasi': rate.representation * days
                };
                var sum = 0, text = [];
                Object.keys(parts).forEach(function (key) { sum += parts[key]; if (parts[key]) text.push(key + ' ' + rp(parts[key])); });
                detail.textContent = text.join(' · '); subtotal.textContent = rp(sum); total += sum;
            });
            form.querySelector('[data-total]').textContent = rp(total);
        }
        form.addEventListener('input', sync); form.addEventListener('change', sync); sync();
    })();
</script>
@endif
@endsection
