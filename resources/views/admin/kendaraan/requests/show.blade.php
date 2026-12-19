@extends('layouts.app')
@section('title', 'Detail Permohonan Kendaraan')

@section('content')
@php
    use App\Models\Vehicle;
    $task = in_array($item->status, ['assigned', 'completed'], true) ? $item->assignment : null;
@endphp
<x-page-head :title="$item->destination" :desc="'Permohonan '.$item->request_number" :back="route('admin.kendaraan.requests.index')" back-label="Kembali ke Daftar Permohonan" :badge="[$item->statusBadge(), $item->statusLabel()]">
    @if($task)<x-button :href="route('admin.kendaraan.requests.letter', $item)">{{ $task->status === 'returned' ? 'Berita Acara Kembali' : 'Surat Tanggung Jawab' }}</x-button>@endif
</x-page-head>
@include('partials.flash')
@if($item->status === 'approved' && $item->assignment?->status === 'declined')
    <div class="alert alert-error" style="margin-bottom:16px;">{{ $item->assignment->driver->name }} menolak tugas ini: {{ $item->assignment->decline_reason }}. Pilih pengemudi lain.</div>
@endif

<div class="iv-grid">
    <div>
        <div class="table-card iv-card">
            <h3>Permohonan</h3>
            <x-detail-rows :rows="[
                'Pemohon' => $item->requester->name ?? null, 'Penumpang' => $item->passenger_count.' orang', 'Berangkat' => $item->starts_at->format('d-m-Y H:i'), 'Kembali' => $item->ends_at->format('d-m-Y H:i'),
                'Keperluan' => $item->purpose,
            ]" />
        </div>
        @if($task)
            <div class="table-card iv-card">
                <h3>Perjalanan</h3>
                <x-detail-rows :rows="[
                    'Kendaraan' => $task->vehicle->displayName(), 'Pengemudi' => $task->driver->name,
                    'Jarak tempuh' => $task->distance() === null ? null : Vehicle::km($task->distance()),
                    'Biaya terverifikasi' => ($cost = $task->expenses()->verified()->sum('cost')) > 0 ? \App\Models\VehicleExpense::rupiah($cost) : null,
                    'Kondisi mobil' => ['good' => 'Baik', 'needs_repair' => 'Perlu diperbaiki'][$task->return_condition] ?? null,
                ]">
                    <div class="iv-row"><dt>Status tugas</dt><dd><span class="badge badge-{{ $task->statusTone() }}"><span class="dot"></span>{{ $task->statusLabel() }}</span></dd></div>
                </x-detail-rows>
            </div>
        @endif
        <x-attachments title="Lampiran" :documents="$item->documents" :url="fn ($doc) => route('requests.documents.download', $doc)" />
        <x-history title="Riwayat Permohonan" :items="App\Support\RecordHistory::for($item)" />
    </div>

    <div class="table-card iv-card">
        <h3>{{ $task ? 'Ganti Penugasan' : 'Penugasan' }}</h3>
        @if($item->isAssignable())
            @if($item->ends_at->isPast())
                <p class="iv-text">Jadwal perjalanan sudah lewat, jadi tidak bisa ditugaskan. Batalkan permohonan ini.</p>
            @else
                <form method="POST" action="{{ route('admin.kendaraan.requests.approve', $item) }}" class="iv-form" style="margin-bottom:18px;">
                    @csrf
                    @foreach([['vehicle_id', 'Kendaraan', $vehicles, $task?->vehicle_id], ['driver_user_id', 'Pengemudi', $drivers, $task?->driver_user_id]] as [$field, $label, $options, $current])
                        <div><label class="form-label" for="{{ $field }}">{{ $label }} *</label>
                            <select name="{{ $field }}" id="{{ $field }}" class="form-control" required>
                                <option value="">Pilih</option>
                                @foreach($options as $o)<option value="{{ $o['id'] }}" @disabled($o['problem']) @selected(! $o['problem'] && old($field, $current) == $o['id'])>{{ $o['label'] }}{{ $o['problem'] ? ': '.$o['problem'] : '' }}</option>@endforeach
                            </select></div>
                    @endforeach
                    <x-button type="submit" block>{{ $task ? 'Simpan Perubahan' : 'Tugaskan' }}</x-button>
                </form>
            @endif
            @include('partials.cancel-request', ['url' => route('admin.kendaraan.requests.reject', $item)])
        @else
            <p class="iv-text">{{ ['submitted' => 'Menunggu persetujuan pejabat. Setelah disetujui, mobil dan pengemudi dipilih di sini.', 'assigned' => 'Mobil sudah berangkat, jadi penugasan tidak bisa diubah.', 'completed' => 'Perjalanan sudah selesai.'][$item->status] ?? 'Permohonan ini tidak dilanjutkan.' }}</p>
        @endif
    </div>
</div>
@endsection
