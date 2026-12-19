@extends('layouts.app')
@section('title', 'Detail Review')

@section('content')
<x-page-head :title="'Review Hasil: '.($disposition->toUser->name ?? '-')" :desc="$disposition->incomingLetter->subject ?? null" :back="route('pejabat.reviews.index')" back-label="Kembali ke Review" :badge="['badge-'.$disposition->statusTone(), $disposition->statusLabel()]" />
@include('partials.flash')

<div class="iv-grid">
    <div>
        <div class="table-card iv-card">
            <h3>Informasi Surat</h3>
            <x-detail-rows :rows="['Perihal' => $disposition->incomingLetter->subject ?? '-', 'Pengirim' => $disposition->incomingLetter->sender_name ?? '-', 'Nomor Agenda' => $disposition->incomingLetter?->agendaNumber() ?? '-', 'Tenggat' => $disposition->due_at?->format('d-m-Y')]" />
        </div>
        <div class="table-card iv-card">
            <h3>Instruksi Anda</h3>
            <div class="iv-quote">"{{ $disposition->instruction }}"</div>
        </div>
        @if($disposition->children->isNotEmpty())
            <div class="table-card iv-card" style="font-size:13px;">
                <h3>Hasil dari Bawahan</h3>
                @foreach($disposition->children as $c)
                    @include('pejabat.reviews._child', ['child' => $c])
                @endforeach
            </div>
        @endif
        <x-history :title="'Hasil Pekerjaan ('.$disposition->updates->count().')'">
            @foreach($disposition->updates as $u)
                <x-history-step :time="$u->created_at->format('d-m-Y H:i')" :by="$u->user?->name" :name="\App\Models\LetterDisposition::STATUS_LABELS[$u->status] ?? Str::headline($u->status)"
                    :note="$u->progress_note" :tone="\App\Models\LetterDisposition::toneFor($u->status)">@include('pejabat.reviews._files', ['update' => $u])</x-history-step>
            @endforeach
        </x-history>
    </div>

    <div>
        <div class="table-card iv-card">
            <h3>Keputusan</h3>
            @if($disposition->isSubmitted())
            <form method="POST" action="{{ route('pejabat.reviews.approve', $disposition) }}">
                @csrf
                <x-button type="submit" variant="success" block onclick="return confirm('Setujui hasil & tutup tugas?')">
                    Setujui & Tutup Tugas
                </x-button>
            </form>
            <form method="POST" action="{{ route('pejabat.reviews.reject', $disposition) }}" class="iv-form" style="margin-top:20px; padding-top:18px; border-top:1px solid var(--border-color);">
                @csrf
                <div><label class="form-label" for="reason">Alasan Dikembalikan *</label><textarea name="reason" id="reason" rows="3" required class="form-control" placeholder="Jelaskan apa yang perlu diperbaiki..."></textarea></div>
                <x-button type="submit" variant="danger" block submit-loading>
                    Kembalikan untuk Diperbaiki
                </x-button>
            </form>
            @else
                <p class="iv-text">Status saat ini: <strong>{{ $disposition->statusLabel() }}</strong>. Keputusan hanya bisa diberikan saat hasil menunggu review.</p>
            @endif
        </div>
    </div>
</div>
@endsection
