@extends('layouts.app')
@section('title', $parent ? 'Teruskan Disposisi' : 'Beri Disposisi')

@section('content')
@php
    $back = $parent ? route('dispositions.show', $parent) : route('pejabat.dispositions.index');
    $maxDue = $parent?->due_at?->toDateString();
@endphp

<x-page-head :title="$parent ? 'Teruskan Disposisi ke Bawahan' : 'Beri Disposisi'" :desc="$letter->subject" :back="$back" />
@include('partials.flash')

<div class="iv-grid">
    <div>
        <div class="table-card iv-card">
            <h3>Informasi Surat</h3>
            <x-detail-rows :rows="[
                'No. Agenda' => $letter->agendaNumber(), 'Nomor Surat' => $letter->external_letter_number ?? '-',
                'Pengirim' => $letter->sender_name.($letter->sender_organization ? ' ('.$letter->sender_organization.')' : ''), 'Ringkasan' => $letter->summary,
            ]" />
            @include('admin.persuratan.incoming-letters._flags', ['letter' => $letter])
        </div>
        <x-attachments title="Lampiran" :documents="$letter->documents" :url="fn ($doc) => route('letters.documents.download', [$letter, $doc])" />

        @if($parent)
            <div class="table-card iv-card">
                <h3>Instruksi dari {{ $parent->fromUser->name ?? 'atasan' }}</h3>
                <div class="iv-quote">"{{ $parent->instruction }}"</div>
                <p class="iv-text" style="margin-top:14px;">
                    Tenggat: <strong>{{ $parent->due_at?->format('d M Y') ?? 'tidak ada' }}</strong>
                </p>
            </div>

            @if($parent->children->isNotEmpty())
                <div class="table-card iv-card">
                    <h3>Sudah diteruskan ke</h3>
                    <div class="iv-list">
                    @foreach($parent->children as $c)
                        <div>
                            <span>{{ $c->toUser->name ?? '-' }}</span>
                            <span class="badge badge-{{ $c->statusTone() }}"><span class="dot"></span>{{ $c->statusLabel() }}</span>
                        </div>
                    @endforeach
                    </div>
                </div>
            @endif
        @elseif($letter->dispositions->isNotEmpty())
            <div class="table-card iv-card">
                <h3>Disposisi yang sudah ada</h3>
                <div class="iv-list">
                @foreach($letter->dispositions as $c)
                    <div>
                        <span>{{ $c->toUser->name ?? '-' }}</span>
                        <span class="badge badge-{{ $c->statusTone() }}"><span class="dot"></span>{{ $c->statusLabel() }}</span>
                    </div>
                @endforeach
                </div>
            </div>
        @endif
    </div>

    <div class="table-card iv-card">
        <h3>Isi Disposisi</h3>
        <form method="POST" action="{{ $action }}" class="iv-form">
            @csrf
            <div>
                <label class="form-label">Penerima * <span style="font-weight:400; color:var(--text-muted);">(bisa lebih dari satu)</span></label>
                <div style="max-height:240px; overflow:auto; border:1px solid var(--border-color); border-radius:10px; padding:6px 12px;">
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

            <div>
                <label class="form-label" for="instruction">Instruksi *</label>
                <textarea name="instruction" id="instruction" rows="4" required class="form-control" placeholder="Contoh: Siapkan bahan rapat dan koordinasikan dengan bidang terkait.">{{ old('instruction') }}</textarea>
            </div>

            <div>
                <label class="form-label" for="priority">Prioritas</label>
                <select name="priority" id="priority" class="form-control">
                    <option value="normal" @selected(old('priority', $parent->priority ?? 'normal') === 'normal')>Normal</option>
                    <option value="urgent" @selected(old('priority', $parent->priority ?? '') === 'urgent')>Segera</option>
                    <option value="immediate" @selected(old('priority', $parent->priority ?? '') === 'immediate')>Sangat Segera</option>
                </select>
            </div>

            <div>
                <label class="form-label" for="due_at">Tenggat</label>
                <input type="date" name="due_at" id="due_at" class="form-control"
                       value="{{ old('due_at', $maxDue) }}" min="{{ now()->toDateString() }}" @if($maxDue) max="{{ $maxDue }}" @endif>
                @if($maxDue)
                    <p class="form-hint">Paling lambat {{ $parent->due_at->format('d M Y') }}, mengikuti tenggat dari atasan.</p>
                @endif
            </div>

            <x-button type="submit" block submit-loading>
                {{ $parent ? 'Teruskan Disposisi' : 'Kirim Disposisi' }}
            </x-button>
        </form>
    </div>
</div>
@endsection
