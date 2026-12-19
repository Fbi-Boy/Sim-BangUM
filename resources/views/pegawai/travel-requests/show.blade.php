@extends('layouts.app')
@section('title', 'Detail Perjalanan Dinas')

@section('content')
@php
    use App\Models\VehicleExpense;
    $mine = (int) $travel->requester_user_id === (int) auth()->id();
    $cash = $travel->cash;
@endphp
<x-page-head :title="$travel->place()" :desc="$travel->request_number" :back="route('pegawai.travel-requests.index')" back-label="Kembali ke Perjalanan Dinas" :badge="[$travel->statusBadge(), $travel->statusLabel()]">
    @if($travel->assignment_number)<x-button :href="route('travel-requests.print', $travel)" variant="secondary">Cetak Surat Tugas</x-button>@endif
    @if($mine && $travel->isEditable())<x-button :href="route('pegawai.travel-requests.edit', $travel)">{{ $travel->status === 'rejected' ? 'Perbaiki' : 'Ubah Data' }}</x-button>@endif
</x-page-head>
@include('partials.flash')
<div class="iv-grid">
    <div>@include('partials.travel-detail')</div>
    <div>
        <div class="table-card iv-card">
            <h3>Langkah Berikutnya</h3>
            @if($travel->status === 'submitted')<p class="iv-text" style="margin:0;">Admin perjalanan dinas sedang memeriksa data dan menghitung biayanya.</p>
            @elseif($travel->status === 'verified')<p class="iv-text" style="margin:0;">Menunggu persetujuan Kepala Bagian. Surat tugas terbit setelah disetujui.</p>
            @elseif($travel->status === 'rejected')<p class="iv-text" style="margin:0;">Dikembalikan: {{ $travel->rejection_reason }}. {{ $mine ? 'Perbaiki lalu ajukan ulang.' : '' }}</p>
            @elseif($travel->needsReport() && $mine)
                <p class="iv-text">Kirim LPJ paling lambat <strong style="{{ $travel->reportDeadline()->isPast() ? 'color:#dc2626;' : '' }}">{{ $travel->reportDeadline()->format('d-m-Y') }}</strong>. Uang harian dihitung otomatis, isi transport dan hotel sesuai bukti.</p>
                @if($cash?->rejection_reason)<p class="iv-text" style="color:#dc2626;">Dikembalikan bendahara: {{ $cash->rejection_reason }}</p>@endif
                <form method="POST" enctype="multipart/form-data" action="{{ route('pegawai.travel-requests.report', $travel) }}" class="iv-form">@csrf
                    <div><label class="form-label" for="actual_return_at">Waktu kembali *</label><input type="datetime-local" name="actual_return_at" id="actual_return_at" class="form-control" required max="{{ $travel->return_at->format('Y-m-d\TH:i') }}" value="{{ old('actual_return_at', ($travel->actual_return_at ?? $travel->return_at)->format('Y-m-d\TH:i')) }}"></div>
                    @if($travel->scope !== 'local')
                        @foreach($travel->participants as $person)
                            <div><label class="form-label" for="transport-{{ $person->id }}">Transport {{ $person->participant_name }} (Rp)</label><input type="number" min="0" step="0.01" name="transport[{{ $person->id }}]" id="transport-{{ $person->id }}" class="form-control" value="{{ old('transport.'.$person->id, $person->transport_used) }}"></div>
                            @if($person->lodging_mode === 'hotel')<div><label class="form-label" for="lodging-{{ $person->id }}">Hotel {{ $person->participant_name }} (Rp)</label><input type="number" min="0" step="0.01" max="{{ $person->lodging_amount }}" name="lodging[{{ $person->id }}]" id="lodging-{{ $person->id }}" class="form-control" value="{{ old('lodging.'.$person->id, $person->lodging_used) }}"><small class="cell-sub">Paling banyak {{ VehicleExpense::rupiah($person->lodging_amount) }}</small></div>@endif
                        @endforeach
                    @endif
                    <div><label class="form-label" for="report_notes">Laporan hasil *</label><textarea name="report_notes" id="report_notes" class="form-control" rows="4" maxlength="2000" required>{{ old('report_notes', $travel->report_notes) }}</textarea></div>
                    @include('partials.document-input', ['label' => 'Bukti *', 'optional' => false, 'hint' => $travel->needsTravelOrder() ? 'SPD yang sudah ditandatangani, foto kegiatan, tiket, dan nota hotel.' : 'Undangan, form kehadiran, dan foto datang serta pulang.'])
                    <x-button type="submit" block>Kirim LPJ</x-button>
                </form>
            @elseif($travel->status === 'approved')
                <p class="iv-text" style="margin:0;">Surat tugas sudah terbit. Cetak dan bawa saat berangkat. @if($cash){{ $cash->paid_on ? 'Uang muka dibayar '.$cash->paid_on->format('d-m-Y').'.' : 'Uang muka '.VehicleExpense::rupiah($cash->amount).' diproses bendahara.' }}@endif {{ $travel->needsReport() ? 'Menunggu LPJ dari '.$travel->requester->name.'.' : 'Form LPJ muncul di sini setelah kembali.' }}</p>
            @elseif($travel->status === 'reported')<p class="iv-text" style="margin:0;">Bendahara sedang memeriksa LPJ. {{ $cash?->differenceLabel() }}.</p>
            @elseif($travel->status === 'completed')<p class="iv-text" style="margin:0;">Perjalanan selesai.{{ $cash ? ' '.$cash->differenceLabel().'.' : '' }}</p>
            @else<p class="iv-text" style="margin:0;">Perjalanan dibatalkan. @if($cash && in_array($cash->status, ['reported', 'paid'], true)){{ $cash->status === 'paid' ? 'Biaya batalnya dikembalikan bendahara: '.$cash->rejection_reason : $cash->differenceLabel().', menunggu bendahara' }}.@endif</p>@endif
        </div>
        @if($mine && $travel->isCancellable())
        <div class="table-card iv-card">
            <details @if($errors->has('rejection_reason') || $errors->has('cancellation_cost')) open @endif><summary style="cursor:pointer; font-size:13px; font-weight:600; color:#dc2626;">{{ $travel->status === 'cancelled' ? 'Kirim ulang biaya pembatalan' : 'Batalkan perjalanan' }}</summary>
                <form method="POST" enctype="multipart/form-data" action="{{ route('pegawai.travel-requests.cancel', $travel) }}" class="iv-form" style="margin-top:12px;">@csrf
                    <div><label class="form-label" for="rejection_reason">Alasan *</label><input name="rejection_reason" id="rejection_reason" class="form-control" maxlength="300" required value="{{ old('rejection_reason') }}"></div>
                    @if(in_array($travel->status, ['approved', 'cancelled'], true))
                        <div><label class="form-label" for="cancellation_cost">Biaya yang tidak kembali (Rp)</label><input type="number" min="0" step="0.01" name="cancellation_cost" id="cancellation_cost" class="form-control" value="{{ old('cancellation_cost') }}"><small class="cell-sub">Tiket atau hotel yang tidak bisa di-refund, bila batalnya bukan karena kelalaian.</small></div>
                        @include('partials.document-input', ['label' => 'Surat pembatalan dan bukti biaya', 'hint' => 'Wajib bila ada biaya.'])
                    @endif
                    <x-button type="submit" variant="danger-soft" size="sm">{{ $travel->status === 'cancelled' ? 'Kirim Ulang' : 'Batalkan' }}</x-button>
                </form>
            </details>
        </div>
        @endif
    </div>
</div>
@endsection
