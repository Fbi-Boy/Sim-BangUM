@extends('layouts.app')
@section('title', 'Detail Review')

@section('content')
<style>
    .review-grid { display: grid; grid-template-columns: 1.5fr 1fr; gap: 24px; align-items: start; }
    @media (max-width: 900px) { .review-grid { grid-template-columns: 1fr; } }
</style>
<div class="page-head" style="margin-bottom:20px;">
    <div>
        <a href="{{ route('pejabat.reviews.index') }}" style="color:var(--text-muted); text-decoration:none; font-size:13px;">← Kembali ke Review</a>
        <h2 style="margin-top:8px;">Review Hasil: {{ $disposition->toUser->name ?? '-' }}</h2>
    </div>
</div>

<div class="review-grid">
    <div>
        <div class="card" style="padding:24px;">
            <h3 style="font-size:16px; margin-bottom:16px; border-bottom:1px solid var(--border-color); padding-bottom:12px;">Informasi Surat</h3>
            <p><strong>Perihal:</strong> {{ $disposition->incomingLetter->subject ?? '-' }}</p>
            <p><strong>Pengirim:</strong> {{ $disposition->incomingLetter->sender_name ?? '-' }}</p>
            <p><strong>Nomor:</strong> {{ $disposition->incomingLetter->register_year ?? '' }}/{{ str_pad($disposition->incomingLetter->agenda_sequence ?? 0, 4, '0', STR_PAD_LEFT) }}</p>
        </div>

        <div class="card" style="padding:24px; margin-top:16px;">
            <h3 style="font-size:16px; margin-bottom:16px; border-bottom:1px solid var(--border-color); padding-bottom:12px;">Instruksi Anda</h3>
            <p style="background:var(--bg-soft); padding:14px; border-radius:8px; font-style:italic;">"{{ $disposition->instruction }}"</p>
        </div>

        <div class="card" style="padding:24px; margin-top:16px;">
            @if($disposition->children->isNotEmpty())
                <div style="margin-bottom:16px; padding:12px; background:var(--bg-soft); border-radius:8px; font-size:13px;">
                    <strong>Hasil dari bawahan:</strong>
                    @foreach($disposition->children as $c)
                        @include('pejabat.reviews._child', ['child' => $c])
                    @endforeach
                </div>
            @endif
            <h3 style="font-size:16px; margin-bottom:16px; border-bottom:1px solid var(--border-color); padding-bottom:12px;">Hasil Pekerjaan</h3>
            @forelse($disposition->updates as $u)
                <div style="padding:10px 0; border-bottom:1px solid var(--border-color);">
                    <div style="display:flex; justify-content:space-between; font-size:11px; color:var(--text-muted);">
                        <span>{{ $u->user->name ?? '-' }}</span>
                        <span>{{ $u->created_at->format('d M Y H:i') }}</span>
                    </div>
                    <div style="font-weight:600; color:var(--accent); font-size:12px; margin-top:4px;">{{ \App\Models\LetterDisposition::STATUS_LABELS[$u->status] ?? strtoupper(str_replace('_', ' ', $u->status)) }}</div>
                    <div style="font-size:13px; margin-top:4px;">{{ $u->progress_note }}</div>
                    @include('pejabat.reviews._files', ['update' => $u])
                </div>
            @empty
                <p style="color:var(--text-muted); font-size:13px;">Belum ada riwayat.</p>
            @endforelse
        </div>
    </div>

    <div>
        <div class="card" style="padding:24px; border-top:4px solid #10b981;">
            <h3 style="font-size:16px; margin-bottom:16px;">Keputusan</h3>
            @if($disposition->isSubmitted())
            <form method="POST" action="{{ route('pejabat.reviews.approve', $disposition) }}" style="margin-bottom:12px;">
                @csrf
                <x-button type="submit" variant="success" block onclick="return confirm('Setujui hasil & tutup tugas?')">
                    ✓ Setujui & Tutup Tugas
                </x-button>
            </form>
            <form method="POST" action="{{ route('pejabat.reviews.reject', $disposition) }}">
                @csrf
                <p style="margin-bottom:8px;"><label style="font-size:12px; font-weight:600;">Alasan Dikembalikan *</label></p>
                <textarea name="reason" rows="3" required class="form-control" style="margin-bottom:12px;" placeholder="Jelaskan apa yang perlu diperbaiki..."></textarea>
                <x-button type="submit" variant="danger" block submit-loading>
                    ✗ Kembalikan untuk Diperbaiki
                </x-button>
            </form>
            @else
                <p style="font-size:13px; color:var(--text-muted);">Status saat ini: <strong>{{ $disposition->statusLabel() }}</strong>. Keputusan hanya bisa diberikan saat hasil menunggu review.</p>
            @endif
        </div>
    </div>
</div>
@endsection
