@extends('layouts.app')
@section('title', 'Detail Tugas')

@section('content')
@php use App\Models\Vehicle; @endphp
<x-page-head :title="$task->request->destination" :desc="$task->vehicle->license_plate.' · '.$task->vehicle->make.' '.$task->vehicle->model" :back="route('pengemudi.tasks.index')" back-label="Kembali ke Tugas Saya" :badge="['badge-'.$task->statusTone(), $task->statusLabel()]">
    <x-button :href="route('pengemudi.tasks.letter', $task)" variant="secondary">{{ $task->status === 'returned' ? 'Berita Acara Kembali' : 'Surat Tanggung Jawab' }}</x-button>
    @if(in_array($task->status, ['departed', 'returned'], true))<x-button :href="route('pengemudi.expenses.index', ['trip' => $task->id])">Kirim Struk BBM / Biaya</x-button>@endif
</x-page-head>
@include('partials.flash')

<div class="iv-grid">
    <div>
        <div class="table-card iv-card">
            <h3>Data Tugas</h3>
            <x-detail-rows :rows="[
                'Berangkat' => $task->planned_start_at->format('d-m-Y H:i'), 'Kembali' => $task->planned_end_at->format('d-m-Y H:i'),
                'Penumpang' => $task->request->passenger_count.' orang', 'Ditugaskan oleh' => $task->assigner->name,
                'Km mobil saat ini' => Vehicle::km($task->vehicle->odometer), 'Jarak tempuh' => $task->distance() === null ? null : Vehicle::km($task->distance()),
                'Keperluan' => $task->request->purpose,
            ]" />
        </div>
        <x-history title="Riwayat Tugas" :items="App\Support\RecordHistory::for($task)" />
    </div>

    <div>
        <div class="table-card iv-card">
            @if($task->status === 'assigned')
                <h3>Konfirmasi Penugasan</h3>
                <p class="iv-text">Terima tugas ini supaya admin tahu Anda siap berangkat.</p>
                <form method="POST" action="{{ route('pengemudi.tasks.confirm', $task) }}">@csrf<x-button type="submit" block submit-loading>Saya Terima Tugas Ini</x-button></form>
            @elseif($task->status === 'confirmed')
                <h3>Mulai Perjalanan</h3>
                <form method="POST" action="{{ route('pengemudi.tasks.depart', $task) }}" class="iv-form">
                    @csrf
                    <div><label class="form-label" for="odometer_start">Km Awal *</label><input type="number" step="0.1" name="odometer_start" id="odometer_start" required min="{{ $task->vehicle->odometer }}" value="{{ old('odometer_start', $task->vehicle->odometer) }}" class="form-control"></div>
                    <x-button type="submit" block submit-loading>Mulai Berangkat</x-button>
                </form>
            @elseif($task->status === 'departed')
                <h3>Selesai Perjalanan</h3>
                <form method="POST" action="{{ route('pengemudi.tasks.return', $task) }}" class="iv-form">
                    @csrf
                    <div><label class="form-label" for="odometer_end">Km Akhir *</label><input type="number" step="0.1" name="odometer_end" id="odometer_end" required value="{{ old('odometer_end') }}" min="{{ $task->odometer_start }}" class="form-control"></div>
                    <div><label class="form-label" for="return_condition">Kondisi Mobil *</label><select name="return_condition" id="return_condition" required class="form-control"><option value="good">Baik, siap dipakai lagi</option><option value="needs_repair" @selected(old('return_condition') === 'needs_repair')>Perlu diperbaiki</option></select></div>
                    <div><label class="form-label" for="return_notes">Catatan (wajib bila perlu diperbaiki)</label><textarea name="return_notes" id="return_notes" rows="2" class="form-control">{{ old('return_notes') }}</textarea></div>
                    <x-button type="submit" block submit-loading>Selesai</x-button>
                </form>
            @else
                <h3>Langkah Berikutnya</h3>
                <p class="iv-text">{{ $task->status === 'returned' ? 'Perjalanan sudah selesai.' : 'Tidak ada. Tugas ini tidak dilanjutkan.' }}</p>
            @endif
        </div>

        @if(in_array($task->status, ['assigned', 'confirmed'], true))
            <div class="table-card iv-card">
                <h3>Tidak Bisa Bertugas?</h3>
                <form method="POST" action="{{ route('pengemudi.tasks.decline', $task) }}" class="iv-form">
                    @csrf
                    <div><label class="form-label" for="decline_reason">Alasan *</label><input name="decline_reason" id="decline_reason" required maxlength="300" value="{{ old('decline_reason') }}" class="form-control"></div>
                    <x-button type="submit" variant="danger-soft" block>Kembalikan ke Admin</x-button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
