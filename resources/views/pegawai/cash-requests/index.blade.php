@extends('layouts.app')
@section('title', 'Pengajuan Uang')

@section('content')
@php use App\Models\CashRequest; use App\Models\VehicleExpense; @endphp
<x-page-hero title="Pengajuan Uang" desc="Disetujui Kepala Bagian, lalu dibayar bendahara. Uang panjar wajib dipertanggungjawabkan (LPJ) setelah dipakai." icons="file,money,bank" />
@include('partials.flash')
<x-stat-cards :cards="[
    ['blue', 'Total Pengajuan', $counts->sum(), 'file'],
    ['amber', 'Menunggu Persetujuan', $counts->get('submitted', 0), 'clock'],
    ['red', 'Belum Ada LPJ', $counts->get('paid', 0), 'money'],
    ['green', 'Selesai', $counts->get('settled', 0), 'check'],
]" />

<div class="iv-grid">
    <div class="table-card">
        <x-table-head title="Daftar Pengajuan Saya" :labels="CashRequest::STATUS_LABELS" :counts="$counts" placeholder="Cari nomor atau keperluan...">
            <x-button href="#form-pengajuan">Ajukan Uang</x-button>
        </x-table-head>
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Pengajuan</th><th>Jumlah</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($requests as $r)
                <tr>
                    <td><div class="cell-main"><span class="cell-title">{{ $r->purpose }}</span><span class="cell-sub">{{ $r->request_number }} · {{ $r->created_at->format('d-m-Y') }}</span><span class="cell-sub">Dasar: {{ $r->basis }}</span>@include('partials.request-documents', ['item' => $r])</div></td>
                    <td><div class="cell-main"><span class="cell-title" style="white-space:nowrap;">{{ VehicleExpense::rupiah($r->amount) }}</span><span class="cell-sub">{{ CashRequest::KIND_LABELS[$r->kind] }}</span>@if($r->kind === 'advance' && $r->used_amount !== null)<span class="cell-sub">Terpakai {{ VehicleExpense::rupiah($r->used_amount) }}</span><span class="cell-sub">{{ $r->differenceLabel() }}</span>@endif</div></td>
                    <td>
                        <span class="badge {{ $r->statusBadge() }}"><span class="dot"></span>{{ $r->statusLabel() }}</span>
                        @if($r->paid_on)<div class="cell-sub" style="margin-top:5px;">Dibayar {{ $r->paid_on->format('d-m-Y') }}, bukti {{ $r->payment_reference }}</div>@elseif($r->status === 'approved')<div class="cell-sub" style="margin-top:5px;">Disetujui {{ $r->approver->name }}</div>@endif
                        @if($r->rejection_reason)<div class="cell-sub" style="margin-top:5px; color:#dc2626;">{{ $r->status === 'paid' ? 'LPJ dikembalikan' : 'Alasan' }}: {{ $r->rejection_reason }}</div>@endif
                        @if($r->travel)
                            <a href="{{ route('pegawai.travel-requests.show', $r->travel) }}" style="display:block; margin-top:8px; font-size:12.5px; font-weight:600; color:var(--accent);">Buka Perjalanan Dinas</a>
                        @elseif($r->status === 'paid')
                            <details style="margin-top:8px;"><summary style="cursor:pointer; font-size:12.5px; font-weight:600; color:var(--accent);">Kirim LPJ</summary>
                                <form method="POST" enctype="multipart/form-data" action="{{ route('pegawai.cash-requests.report', $r) }}" class="iv-form" style="margin-top:8px; min-width:210px;">
                                    @csrf
                                    <div><label class="form-label" for="used-{{ $r->id }}">Jumlah terpakai (Rp) *</label><input type="number" min="0" step="0.01" name="used_amount" id="used-{{ $r->id }}" class="form-control" required></div>
                                    <div><label class="form-label" for="notes-{{ $r->id }}">Keterangan</label><input name="report_notes" id="notes-{{ $r->id }}" class="form-control" maxlength="300"></div>
                                    <div><label class="form-label" for="files-{{ $r->id }}">Nota atau kuitansi *</label><input type="file" name="documents[]" id="files-{{ $r->id }}" class="form-control" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"></div>
                                    <x-button type="submit" size="sm">Kirim LPJ</x-button>
                                </form>
                            </details>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="3"><div class="empty-state"><h3>Belum ada pengajuan uang</h3><p>Isi formulir untuk mengajukan.</p></div></td></tr>
            @endforelse
            </tbody>
        </table></div>
        <x-pagination :paginator="$requests" item-label="pengajuan" />
    </div>
    <div class="table-card iv-card" id="form-pengajuan">
        <h3>Ajukan Uang</h3>
        <form method="POST" enctype="multipart/form-data" action="{{ route('pegawai.cash-requests.store') }}" class="iv-form">
            @csrf
            <div><label class="form-label" for="kind">Jenis *</label><select name="kind" id="kind" class="form-control" required>
                <option value="advance" @selected(old('kind') === 'advance')>Uang panjar (dibayar sebelum kegiatan)</option>
                <option value="reimburse" @selected(old('kind') === 'reimburse')>Ganti uang pribadi (sudah dikeluarkan)</option>
            </select></div>
            <div><label class="form-label" for="purpose">Keperluan *</label><textarea name="purpose" id="purpose" class="form-control" rows="2" maxlength="300" required>{{ old('purpose') }}</textarea></div>
            <div><label class="form-label" for="basis">Dasar pengajuan *</label><input name="basis" id="basis" class="form-control" maxlength="200" value="{{ old('basis') }}" placeholder="Nomor surat tugas atau undangan" required></div>
            <div><label class="form-label" for="amount">Jumlah (Rp) *</label><input type="number" min="1" step="0.01" name="amount" id="amount" class="form-control" value="{{ old('amount') }}" required></div>
            <div id="neededField"><label class="form-label" for="needed_on">Dibutuhkan tanggal *</label><input type="date" name="needed_on" id="needed_on" class="form-control" min="{{ today()->toDateString() }}" value="{{ old('needed_on') }}"></div>
            @include('partials.document-input', ['label' => 'Surat tugas, undangan, atau nota *', 'optional' => false, 'hint' => 'Dilihat Kepala Bagian dan bendahara.'])
            <x-button type="submit" block>Kirim Pengajuan</x-button>
        </form>
    </div>
</div>
<script>
    (function () {
        var kind = document.getElementById('kind'), field = document.getElementById('neededField'), input = document.getElementById('needed_on');
        function sync() { var advance = kind.value === 'advance'; field.hidden = !advance; input.required = advance; input.disabled = !advance; }
        kind.addEventListener('change', sync); sync();
    })();
</script>
@endsection
