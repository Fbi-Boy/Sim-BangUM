@extends('layouts.app')
@section('title', $parent ? 'Teruskan Disposisi' : 'Beri Disposisi')

@section('content')
<style>
    .disp-grid { display: grid; grid-template-columns: 1.3fr 1fr; gap: 24px; align-items: start; }
    @media (max-width: 900px) { .disp-grid { grid-template-columns: 1fr; } }
</style>
@php
    $back = $parent ? route('dispositions.show', $parent) : route('pejabat.dispositions.index');
    $maxDue = $parent?->due_at?->toDateString();
@endphp

<div class="page-head" style="margin-bottom:20px;">
    <div>
        <a href="{{ $back }}" style="color:var(--text-muted); text-decoration:none; font-size:13px;">← Kembali</a>
        <h2 style="margin-top:8px;">{{ $parent ? 'Teruskan Disposisi ke Bawahan' : 'Beri Disposisi' }}</h2>
        <p>{{ $letter->subject }}</p>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-error" style="margin-bottom:16px;">
        <ul style="margin-left:16px;">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

<div class="disp-grid">
    <div>
        <div class="card" style="padding:24px;">
            <h3 style="font-size:16px; margin-bottom:16px; border-bottom:1px solid var(--border-color); padding-bottom:12px;">Informasi Surat</h3>
            <p><strong>No. Agenda:</strong> {{ $letter->register_year }}/{{ str_pad($letter->agenda_sequence, 4, '0', STR_PAD_LEFT) }}</p>
            <p><strong>Pengirim:</strong> {{ $letter->sender_name }} {{ $letter->sender_organization ? '(' . $letter->sender_organization . ')' : '' }}</p>
            <p><strong>Nomor Surat:</strong> {{ $letter->external_letter_number ?? '-' }}</p>
            <p><strong>Ringkasan:</strong> {{ $letter->summary ?? '-' }}</p>

            <div style="margin-top:12px;">
                <strong style="font-size:13px;">Lampiran</strong>
                @forelse($letter->documents as $doc)
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:8px 0; border-bottom:1px solid var(--border-color); font-size:13px;">
                        <span>{{ $doc->original_filename }}</span>
                        <a href="{{ route('letters.documents.download', [$letter, $doc]) }}" class="btn-open" style="padding:4px 10px;">Unduh</a>
                    </div>
                @empty
                    <p style="color:var(--text-muted); font-size:13px;">Tidak ada lampiran.</p>
                @endforelse
            </div>
        </div>

        @if($parent)
            <div class="card" style="padding:24px; margin-top:16px;">
                <h3 style="font-size:16px; margin-bottom:12px;">Instruksi dari {{ $parent->fromUser->name ?? 'atasan' }}</h3>
                <p style="background:var(--bg-soft); padding:14px; border-radius:8px; font-style:italic;">"{{ $parent->instruction }}"</p>
                <p style="font-size:12.5px; color:var(--text-muted); margin-top:8px;">
                    Tenggat: <strong>{{ $parent->due_at?->format('d M Y') ?? 'tidak ada' }}</strong>
                </p>
            </div>

            @if($parent->children->isNotEmpty())
                <div class="card" style="padding:24px; margin-top:16px;">
                    <h3 style="font-size:16px; margin-bottom:12px;">Sudah diteruskan ke</h3>
                    @foreach($parent->children as $c)
                        <div style="display:flex; justify-content:space-between; font-size:13px; padding:6px 0; border-bottom:1px solid var(--border-color);">
                            <span>{{ $c->toUser->name ?? '-' }}</span>
                            <span class="badge badge-{{ $c->statusTone() }}"><span class="dot"></span>{{ $c->statusLabel() }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        @elseif($letter->dispositions->isNotEmpty())
            <div class="card" style="padding:24px; margin-top:16px;">
                <h3 style="font-size:16px; margin-bottom:12px;">Disposisi yang sudah ada</h3>
                @foreach($letter->dispositions as $c)
                    <div style="display:flex; justify-content:space-between; font-size:13px; padding:6px 0; border-bottom:1px solid var(--border-color);">
                        <span>{{ $c->toUser->name ?? '-' }}</span>
                        <span class="badge badge-{{ $c->statusTone() }}"><span class="dot"></span>{{ $c->statusLabel() }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="card" style="padding:24px; border-top:4px solid var(--accent);">
        <form method="POST" action="{{ $action }}">
            @csrf
            <div style="margin-bottom:16px;">
                <label class="form-label">Penerima * <span style="font-weight:400; color:var(--text-muted);">(bisa lebih dari satu)</span></label>
                <div style="max-height:240px; overflow:auto; border:1px solid var(--border-color); border-radius:8px; padding:6px 10px;">
                    @forelse($recipients as $r)
                        <label style="display:flex; align-items:center; gap:8px; padding:6px 0; font-size:13.5px; cursor:pointer;">
                            <input type="checkbox" name="to_user_ids[]" value="{{ $r->id }}" @checked(in_array($r->id, old('to_user_ids', [])))>
                            <span>{{ $r->name }}</span>
                            <span style="color:var(--text-muted); font-size:12px;">{{ $r->roles->pluck('name')->join(', ') }}</span>
                        </label>
                    @empty
                        <p style="font-size:13px; color:var(--text-muted); padding:6px 0;">Tidak ada bawahan yang bisa dituju.</p>
                    @endforelse
                </div>
            </div>

            <div style="margin-bottom:16px;">
                <label class="form-label" for="instruction">Instruksi *</label>
                <textarea name="instruction" id="instruction" rows="4" required class="form-control" placeholder="Contoh: Siapkan bahan rapat dan koordinasikan dengan bidang terkait.">{{ old('instruction') }}</textarea>
            </div>

            <div style="margin-bottom:16px;">
                <label class="form-label" for="priority">Prioritas</label>
                <select name="priority" id="priority" class="form-control">
                    <option value="normal" @selected(old('priority', $parent->priority ?? 'normal') === 'normal')>Normal</option>
                    <option value="urgent" @selected(old('priority', $parent->priority ?? '') === 'urgent')>Segera</option>
                    <option value="immediate" @selected(old('priority', $parent->priority ?? '') === 'immediate')>Sangat Segera</option>
                </select>
            </div>

            <div style="margin-bottom:24px;">
                <label class="form-label" for="due_at">Tenggat</label>
                <input type="date" name="due_at" id="due_at" class="form-control"
                       value="{{ old('due_at', $maxDue) }}" min="{{ now()->toDateString() }}" @if($maxDue) max="{{ $maxDue }}" @endif>
                @if($maxDue)
                    <p style="font-size:12px; color:var(--text-muted); margin-top:6px;">Paling lambat {{ $parent->due_at->format('d M Y') }}, mengikuti tenggat dari atasan.</p>
                @endif
            </div>

            <x-button type="submit" block submit-loading>
                {{ $parent ? 'Teruskan Disposisi' : 'Kirim Disposisi' }}
            </x-button>
        </form>
    </div>
</div>
@endsection
