{{-- Data perjalanan dinas dan biaya per peserta: $travel --}}
@php
    use App\Models\OfficialTravelRequest; use App\Support\TravelCost;
    $rp = fn ($value) => number_format((float) $value, 0, ',', '.');
    $suffix = $travel->participants->contains(fn ($person) => $person->daily_used !== null) ? 'used' : 'amount';
    $totals = $travel->componentTotals($suffix);
    $components = $travel->verified_at ? array_filter(TravelCost::COMPONENTS, fn ($key) => $key !== 'representation' || $totals[$key] > 0, ARRAY_FILTER_USE_KEY) : [];
    $rows = [
        'Surat tugas' => $travel->assignment_number,
        'Keperluan' => $travel->purpose,
        'Jenis' => OfficialTravelRequest::TYPE_LABELS[$travel->purpose_type] ?? null,
        'Dasar' => $travel->basis,
        'Tujuan' => $travel->place().($travel->scope === 'local' ? ' (dalam kabupaten)' : ''),
        'Jadwal' => $travel->schedule().' ('.$travel->days().' hari)',
        'Kembali' => $travel->actual_return_at?->format('d-m-Y H:i'),
        'Angkutan' => $travel->transportLabel(),
    ];
@endphp
<div class="table-card iv-card">
    <h3>Data Perjalanan</h3>
    <x-detail-rows :rows="$rows" />
</div>
<div class="table-card">
    <h3 class="iv-title">{{ $suffix === 'used' ? 'Biaya Terpakai' : ($components ? 'Peserta dan Rencana Biaya' : 'Peserta') }}</h3>
    <div class="table-wrap"><table class="data-table" style="min-width:0;">
        <thead><tr><th>Peserta</th>@foreach($components as $label)<th style="text-align:right;">{{ $label }}</th>@endforeach @if($components)<th style="text-align:right;">Jumlah (Rp)</th>@endif</tr></thead>
        <tbody>
        @foreach($travel->participants as $person)
            <tr>
                <td><div class="cell-main"><span class="cell-title">{{ $person->participant_name }}</span>@if($person->tier)<span class="cell-sub">{{ $person->position }}</span><span class="cell-sub">{{ $person->tierLabel() }} · {{ TravelCost::LODGING_LABELS[$person->lodging_mode] }}</span>@endif</div></td>
                @foreach($components as $key => $label)<td style="text-align:right; white-space:nowrap;">{{ $person->tier ? $rp($person->{$key.'_'.$suffix}) : '-' }}</td>@endforeach
                @if($components)<td style="text-align:right; white-space:nowrap; font-weight:600;">{{ $person->tier ? $rp($person->total($suffix)) : '-' }}</td>@endif
            </tr>
        @endforeach
        @if($travel->participants->count() > 1 && $travel->verified_at)<tr><td style="font-weight:700;">Jumlah</td>@foreach($components as $key => $label)<td style="text-align:right; white-space:nowrap; font-weight:600;">{{ $rp($totals[$key]) }}</td>@endforeach<td style="text-align:right; white-space:nowrap; font-weight:700;">{{ $rp($travel->total($suffix)) }}</td></tr>@endif
        </tbody>
    </table></div>
</div>
<x-attachments title="Lampiran" :documents="$travel->documents->concat($travel->cash?->documents ?? [])" :url="fn ($doc) => route('requests.documents.download', $doc)" />
<x-history title="Riwayat Perjalanan" :items="App\Support\RecordHistory::for($travel)" />
