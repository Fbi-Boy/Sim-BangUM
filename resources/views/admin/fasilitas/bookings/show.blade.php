@extends('layouts.app')
@section('title', 'Detail Booking')

@section('content')
@php
    $started = $booking->starts_at->isPast();
    $rows = [
        'Ruangan' => $booking->room->name.' ('.$booking->room->capacity.' orang)',
        'Lokasi' => $booking->room->location,
        'Jadwal' => $booking->schedule(),
        'Keperluan' => $booking->purpose,
        'Peserta' => $booking->attendee_count.' orang',
        'Kebutuhan' => $booking->needs,
        'Pemohon' => $booking->requester->name,
        'Perpindahan' => $booking->move_note,
    ];
@endphp
<x-page-head :title="$booking->booking_number" :desc="$booking->purpose" :back="route('admin.fasilitas.bookings.index')" back-label="Kembali ke Daftar Booking" :badge="[$booking->statusBadge(), $booking->statusLabel()]" />
@include('partials.flash')
<div class="iv-grid">
    <div>
        <div class="table-card iv-card">
            <h3>Data Booking</h3>
            <x-detail-rows :rows="$rows" />
        </div>
        <x-attachments title="Lampiran" :documents="$booking->documents" :url="fn ($doc) => route('requests.documents.download', $doc)" />
        <x-history title="Riwayat Booking" :items="App\Support\RecordHistory::for($booking)" />
    </div>
    <div>
        <div class="table-card iv-card">
            <h3>Langkah Berikutnya</h3>
            @if($booking->status === 'submitted')
                <p class="iv-text" style="margin:0;">{{ $booking->ends_at->isPast() ? 'Jadwalnya sudah lewat sebelum diputuskan. Pejabat tinggal menolaknya.' : 'Menunggu keputusan Kasubbag atau Kabag.' }}</p>
            @elseif($booking->isHolding() && $started)
                <p class="iv-text">Periksa ruangan setelah dipakai, lalu tutup booking ini.</p>
                <form method="POST" action="{{ route('admin.fasilitas.bookings.complete', $booking) }}" class="iv-form">
                    @csrf
                    <div><label class="form-label" for="return_condition">Kondisi ruangan *</label><select name="return_condition" id="return_condition" class="form-control" required><option value="good">Baik</option><option value="needs_repair" @selected(old('return_condition') === 'needs_repair')>Perlu perbaikan (ruangan ditutup sementara)</option></select></div>
                    <div><label class="form-label" for="completion_notes">Catatan</label><textarea name="completion_notes" id="completion_notes" class="form-control" rows="2" maxlength="300" placeholder="Wajib bila perlu perbaikan">{{ old('completion_notes') }}</textarea></div>
                    <x-button type="submit" block>Selesaikan</x-button>
                </form>
            @elseif($booking->status === 'approved' && $booking->room->status !== 'active')
                <p class="iv-text" style="margin:0; color:#dc2626;">{{ $booking->room->name }} sedang dalam perawatan. Pindahkan booking ke ruangan lain di bawah.</p>
            @elseif($booking->status === 'approved')
                <p class="iv-text">Tata ruangan{{ $booking->needs ? ' sesuai kebutuhan: '.$booking->needs : '' }}. Setelah itu tandai siap supaya pemohon tahu.</p>
                <form method="POST" action="{{ route('admin.fasilitas.bookings.prepare', $booking) }}">@csrf<x-button type="submit" block>Tandai Siap Dipakai</x-button></form>
            @elseif($booking->status === 'ready')
                <p class="iv-text" style="margin:0;">Ruangan sudah siap. Setelah acara mulai, form pemeriksaan muncul di sini.</p>
            @else
                <p class="iv-text" style="margin:0;">Tidak ada. Booking ini sudah {{ mb_strtolower($booking->statusLabel()) }}.</p>
            @endif
        </div>
        @if($booking->isHolding() && ! $started)
            <div class="table-card iv-card">
                <h3>Ruangan Tidak Bisa Dipakai?</h3>
                @if($otherRooms->isNotEmpty())
                    <p class="iv-text">Pindahkan tanpa mengulang persetujuan. Hanya ruangan yang kosong dan muat yang tampil.</p>
                    <form method="POST" action="{{ route('admin.fasilitas.bookings.move', $booking) }}" class="iv-form">
                        @csrf
                        <div><label class="form-label" for="room_id">Pindah ke *</label><select name="room_id" id="room_id" class="form-control" required>@foreach($otherRooms as $r)<option value="{{ $r->id }}">{{ $r->name }} ({{ $r->capacity }} orang)</option>@endforeach</select></div>
                        <div><label class="form-label" for="move_note">Alasan *</label><input name="move_note" id="move_note" class="form-control" maxlength="200" required></div>
                        <x-button type="submit" variant="soft" block>Pindahkan</x-button>
                    </form>
                @else
                    <p class="iv-text">Tidak ada ruangan lain yang kosong dan muat pada jadwal ini.</p>
                @endif
                <div style="margin-top:12px;">@include('partials.cancel-request', ['url' => route('admin.fasilitas.bookings.reject', $booking)])</div>
            </div>
        @endif
    </div>
</div>
@endsection
