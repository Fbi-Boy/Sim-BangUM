@extends('layouts.app')
@section('title', 'Detail Surat Keluar')

@section('content')
<x-page-head :title="'Surat Keluar '.$letter->agendaNumber()" :desc="$letter->subject" :back="route($asApprover ? 'pejabat.outgoing-letters.index' : 'admin.persuratan.outgoing-letters.index')" back-label="Kembali ke Surat Keluar" :badge="[$letter->statusBadge(), $letter->statusLabel()]" />
@include('partials.flash')

<div class="iv-grid">
    <div>
        <div class="table-card iv-card">
            <h3>Informasi Surat</h3>
            <x-detail-rows :rows="['Tujuan' => $letter->recipient_name ?? '-', 'Nomor surat' => $letter->official_letter_number ?? '-', 'Tanggal surat' => $letter->letter_date?->format('d-m-Y') ?? '-', 'Ringkasan' => $letter->body_summary]">
                @if($letter->incomingLetter)<div class="iv-row wide"><dt>Membalas</dt><dd>@if($asApprover){{ $letter->incomingLetter->agendaNumber() }} · {{ $letter->incomingLetter->subject }}@else<a href="{{ route('admin.persuratan.incoming-letters.show', $letter->incomingLetter) }}" style="color:var(--accent);">{{ $letter->incomingLetter->agendaNumber() }} · {{ $letter->incomingLetter->subject }}</a>@endif</dd></div>@endif
            </x-detail-rows>
        </div>
        <x-attachments title="Lampiran" :documents="$letter->documents" :url="fn ($doc) => route('outgoing-letters.documents.download', [$letter, $doc])"
            :remove="! $asApprover && $letter->isEditable() ? fn ($doc) => route('admin.persuratan.outgoing-letters.documents.delete', [$letter, $doc]) : null" />
        <x-history title="Riwayat Surat" :items="App\Support\RecordHistory::for($letter)" />
    </div>

    <div class="table-card iv-card">
        <h3>Langkah Berikutnya</h3>
        @if($asApprover && $letter->status === 'submitted')
            @if((int) $letter->created_by_user_id === (int) auth()->id())
                <p class="iv-text">Anda membuat surat ini, jadi harus disetujui pejabat lain.</p>
            @else
                <form method="POST" action="{{ route('pejabat.outgoing-letters.decide', $letter) }}" class="iv-form">
                    @csrf
                    <div><label class="form-label" for="note">Catatan</label><textarea name="note" id="note" rows="4" class="form-control" placeholder="Wajib diisi bila dikembalikan">{{ old('note') }}</textarea></div>
                    <x-button type="submit" name="decision" value="approve" variant="success" block>Setujui</x-button>
                    <x-button type="submit" name="decision" value="return" variant="danger-soft" block>Kembalikan untuk Diperbaiki</x-button>
                </form>
            @endif
        @elseif(! $asApprover && $letter->isEditable())
            <p class="iv-text">Periksa isi dan lampiran, lalu ajukan. Setelah diajukan, surat tidak bisa diubah kecuali dikembalikan.</p>
            <div class="iv-form">
                <form method="POST" action="{{ route('admin.persuratan.outgoing-letters.submit', $letter) }}">@csrf<x-button type="submit" block submit-loading>Ajukan ke Kepala Bagian</x-button></form>
                <x-button :href="route('admin.persuratan.outgoing-letters.edit', $letter)" variant="secondary" block>Ubah Surat</x-button>
            </div>
        @elseif(! $asApprover && $letter->status === 'approved')
            <p class="iv-text">Surat sudah disetujui. Beri nomor resmi dan catat tanggal kirimnya.</p>
            <form method="POST" action="{{ route('admin.persuratan.outgoing-letters.send', $letter) }}" class="iv-form">
                @csrf
                <div><label class="form-label" for="official_letter_number">Nomor surat *</label><input name="official_letter_number" id="official_letter_number" class="form-control" maxlength="120" required value="{{ old('official_letter_number') }}" placeholder="005/123/UM/2026"></div>
                <div><label class="form-label" for="letter_date">Tanggal surat *</label><input type="date" name="letter_date" id="letter_date" class="form-control" required value="{{ old('letter_date', ($letter->letter_date ?? now())->format('Y-m-d')) }}"></div>
                <div><label class="form-label" for="sent_at">Tanggal kirim *</label><input type="date" name="sent_at" id="sent_at" class="form-control" required max="{{ now()->format('Y-m-d') }}" value="{{ old('sent_at', now()->format('Y-m-d')) }}"></div>
                <x-button type="submit" variant="success" block submit-loading>Simpan dan Tandai Terkirim</x-button>
            </form>
        @else
            <p class="iv-text" style="margin:0;">{{ ['submitted' => 'Menunggu keputusan Kepala Bagian.', 'approved' => 'Disetujui. Admin persuratan akan memberi nomor dan mengirim surat.', 'returned' => 'Dikembalikan ke admin persuratan untuk diperbaiki.', 'sent' => 'Surat sudah dikirim.'][$letter->status] ?? '-' }}</p>
            @if($letter->status === 'sent')
                <p class="iv-text" style="margin-top:14px;">{{ $letter->archiveRecord ? 'Sudah diarsipkan dengan kode '.$letter->archiveRecord->archive_code.'.' : 'Menunggu didaftarkan oleh petugas arsip.' }}</p>
            @endif
        @endif
    </div>
</div>
@endsection
