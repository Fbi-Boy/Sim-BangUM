@extends('layouts.app')
@section('title','Detail Disposisi')

@section('content')
<x-page-head title="Detail Disposisi" :desc="'Instruksi dari '.($disposition->fromUser->name ?? 'Atasan').($isRecipient ? '' : ' kepada '.($disposition->toUser->name ?? '-'))"
    :back="route(! $isRecipient && $canTrack ? 'disposition-tracking' : 'dispositions.index')" :back-label="! $isRecipient && $canTrack ? 'Kembali ke Pantau Disposisi' : 'Kembali ke Kotak Disposisi'" :badge="['badge-'.$disposition->statusTone(), $disposition->statusLabel()]" />
@include('partials.flash')

@php
    $letter = $disposition->incomingLetter;
    $documents = $letter ? $letter->documents : collect();
@endphp

<div class="iv-grid">
    <div>
        <div class="table-card iv-card">
            <h3>Informasi Surat Asli</h3>
            <x-detail-rows :rows="[
                'Perihal Surat' => $letter->subject ?? '-', 'Pengirim Surat' => $letter->sender_name ?? '-',
                'Nomor Agenda' => $letter?->agendaNumber() ?? '-', 'Tanggal Surat' => $letter?->letter_date?->format('d-m-Y') ?? '-',
            ]" />
        </div>

        <div class="table-card iv-card">
            <h3>Instruksi dari {{ $disposition->fromUser->name ?? 'Atasan' }}</h3>
            <div class="iv-quote">"{{ $disposition->instruction }}"</div>
            <dl class="iv-rows" style="margin-top:16px;">
                <div class="iv-row"><dt>Batas Waktu (Tenggat)</dt><dd style="font-weight:600; color:#ef4444;">{{ $disposition->due_at?->format('d-m-Y') ?? 'Tidak ada tenggat' }}</dd></div>
            </dl>
        </div>

        <x-attachments title="Lampiran Surat" :documents="$documents" :url="fn ($doc) => route('letters.documents.download', [$letter, $doc])" empty="Tidak ada lampiran pada surat ini." />
    </div>

    <div>
        @if($disposition->children->isNotEmpty())
            <div class="table-card iv-card">
                <h3>Diteruskan ke Bawahan ({{ $disposition->children->count() }})</h3>
                <div class="iv-list">
                @foreach($disposition->children as $c)
                    <div>
                        <span>{{ $c->toUser->name ?? '-' }}</span>
                        <span style="display:flex; align-items:center; gap:8px;"><span class="badge badge-{{ $c->statusTone() }}"><span class="dot"></span>{{ $c->statusLabel() }}</span>@include('pejabat.dispositions._cancel', ['disposition' => $c])</span>
                    </div>
                @endforeach
                </div>
                @if($disposition->status === 'delegated')
                    <p class="iv-text" style="margin-top:14px;">
                        Setelah semua hasil bawahan {{ $isRecipient ? 'Anda setujui di menu Review Hasil' : 'disetujui '.($disposition->toUser->name ?? 'penerima') }}, disposisi ini otomatis dikirim ke {{ $disposition->fromUser->name ?? 'atasan' }} untuk direview.
                    </p>
                @endif
            </div>
        @endif

        @if($canForward)
            <div class="table-card iv-card">
                <h3>Teruskan ke Bawahan</h3>
                <p class="iv-text">Tugaskan sebagian atau seluruh pekerjaan ini ke staf. Anda yang akan mereview hasilnya.</p>
                <x-button href="{{ route('pejabat.dispositions.forward.create', $disposition) }}" variant="soft" block>
                    Teruskan Disposisi
                </x-button>
            </div>
        @endif

        @if(! $isRecipient && $disposition->isWorkable())
            <div class="table-card iv-card"><h3>Langkah Berikutnya</h3><p class="iv-text" style="margin:0;">Menunggu {{ $disposition->toUser->name ?? 'penerima' }} mengerjakan dan mengirim hasil.</p></div>
        @elseif($disposition->isWorkable())
            <div class="table-card iv-card">
                <h3>Update Progres</h3>
                <form method="POST" action="{{ route('dispositions.update', $disposition) }}" class="iv-form">
                    @csrf
                    <div>
                        <label class="form-label" for="status">Status</label>
                        <select name="status" id="status" class="form-control" required>
                            <option value="accepted" @selected($disposition->status === 'accepted')>Diterima (belum mulai)</option>
                            <option value="in_progress" @selected(in_array($disposition->status, ['in_progress', 'returned']))>Sedang dikerjakan</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="progress_note">Catatan Progres <span style="color:#ef4444">*</span></label>
                        <textarea name="progress_note" id="progress_note" rows="3" class="form-control" placeholder="Contoh: Sedang koordinasi dengan bidang terkait..." required></textarea>
                    </div>
                    <x-button type="submit" block submit-loading>
                        Simpan Progres
                    </x-button>
                </form>
            </div>

            @if($disposition->status !== 'assigned' && ! $hasOpenChildren)
                <div class="table-card iv-card">
                    <h3>Kirim Hasil ke {{ $disposition->fromUser->name ?? 'Atasan' }}</h3>
                    <form method="POST" action="{{ route('dispositions.submit', $disposition) }}" enctype="multipart/form-data" class="iv-form">
                        @csrf
                        <div>
                            <label class="form-label" for="result_note">Laporan Hasil <span style="color:#ef4444">*</span></label>
                            <textarea name="progress_note" id="result_note" rows="4" maxlength="2000" class="form-control" placeholder="Ringkas apa yang sudah dikerjakan dan hasilnya." required>{{ old('progress_note') }}</textarea>
                        </div>
                        <div>
                            <label class="form-label" for="documents">Lampiran (opsional)</label>
                            <input type="file" name="documents[]" id="documents" class="form-control" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.ppt,.pptx">
                            <small class="form-hint">Maksimal 5 file, 10 MB per file. PDF, gambar, Word, Excel, atau PowerPoint.</small>
                        </div>
                        <x-button type="submit" variant="success" block submit-loading>
                            Kirim Hasil
                        </x-button>
                    </form>
                </div>
            @elseif($disposition->status === 'assigned')
                <p class="iv-text" style="margin:-8px 0 24px;">Ubah status ke "Diterima" atau "Sedang dikerjakan" untuk bisa mengirim hasil.</p>
            @endif
        @elseif($disposition->status === 'submitted')
            <div class="table-card iv-card"><h3>Langkah Berikutnya</h3><p class="iv-text" style="margin:0;">Hasil sudah dikirim dan menunggu review {{ $disposition->fromUser->name ?? 'atasan' }}.</p></div>
        @elseif($disposition->isClosed())
            <div class="table-card iv-card"><h3>Langkah Berikutnya</h3><p class="iv-text" style="margin:0;">Tidak ada. Disposisi ini sudah {{ strtolower($disposition->statusLabel()) }}.</p></div>
        @endif

        <x-history :title="'Riwayat Pekerjaan ('.$disposition->updates->count().')'" empty="Belum ada riwayat update.">
            @foreach($disposition->updates as $upd)
                <x-history-step :time="$upd->created_at->format('d-m-Y H:i')" :by="$upd->user?->name" :name="\App\Models\LetterDisposition::STATUS_LABELS[$upd->status] ?? Str::headline($upd->status)"
                    :note="$upd->progress_note" :tone="\App\Models\LetterDisposition::toneFor($upd->status)">@include('pejabat.reviews._files', ['update' => $upd])</x-history-step>
            @endforeach
        </x-history>
    </div>
</div>
@endsection
