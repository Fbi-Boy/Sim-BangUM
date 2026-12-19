@extends('layouts.app')
@section('title', 'Detail Surat')

@section('content')

<x-page-head :title="'Agenda '.$incomingLetter->agendaNumber()" :desc="$incomingLetter->subject" :back="route('admin.persuratan.incoming-letters.index')" back-label="Kembali ke Surat Masuk" :badge="[$incomingLetter->statusBadge(), $incomingLetter->statusLabel()]">
    <x-button :href="route('admin.persuratan.outgoing-letters.create', ['reply_to' => $incomingLetter->id])" variant="secondary">Buat Balasan</x-button>
    @if($incomingLetter->isEditable())<x-button :href="route('admin.persuratan.incoming-letters.edit', $incomingLetter)">Ubah / Tambah Lampiran</x-button>@endif
</x-page-head>

@include('partials.flash')

<div class="iv-grid">

    <div>
        <div class="table-card iv-card">
            <h3>Informasi Surat</h3>
            <x-detail-rows :rows="[
                'Pengirim' => $incomingLetter->sender_name, 'Nomor surat' => $incomingLetter->external_letter_number ?? '-',
                'Tanggal surat' => $incomingLetter->letter_date?->format('d-m-Y') ?? '-', 'Diterima' => $incomingLetter->received_at->format('d-m-Y'),
                'Sifat' => $incomingLetter::CONFIDENTIALITY_LABELS[$incomingLetter->confidentiality] ?? $incomingLetter->confidentiality,
                'Kecepatan' => $incomingLetter::URGENCY_LABELS[$incomingLetter->urgency] ?? $incomingLetter->urgency, 'Ringkasan' => $incomingLetter->summary,
            ]" />
        </div>
        <x-attachments title="Lampiran" :documents="$incomingLetter->documents" :url="fn ($doc) => route('admin.persuratan.incoming-letters.documents.download', [$incomingLetter, $doc])"
            :remove="$incomingLetter->status === 'registered' ? fn ($doc) => route('admin.persuratan.incoming-letters.documents.delete', [$incomingLetter, $doc]) : null" />
        <x-history title="Riwayat Surat dan Disposisi" :items="App\Support\RecordHistory::for($incomingLetter)" />
    </div>

    <div>
        <div class="table-card iv-card">
            <h3>Teruskan ke Kepala Bagian</h3>
            <p class="iv-text">
                Kepala Bagian yang menentukan disposisi dan pelaksana surat ini.
            </p>

            @if(in_array($incomingLetter->status, ['registered', 'awaiting_direction']))
                @if($incomingLetter->directedTo)
                    <div class="hs-note" style="margin:0 0 16px; white-space:normal;">
                        Sudah diteruskan ke <strong>{{ $incomingLetter->directedTo->name }}</strong>
                        pada {{ $incomingLetter->forwarded_at?->format('d/m/Y H:i') }}. Anda masih bisa mengganti tujuannya sebelum didisposisikan.
                    </div>
                @endif
                <form method="POST" action="{{ route('admin.persuratan.incoming-letters.forward', $incomingLetter) }}">
                    @csrf
                    <div style="margin-bottom:20px;">
                        <label class="form-label" for="directed_to_user_id">Kepala Bagian *</label>
                        <select name="directed_to_user_id" id="directed_to_user_id" required class="form-control">
                            <option value="">-- Pilih Kepala Bagian --</option>
                            @foreach($heads as $h)
                                <option value="{{ $h->id }}" @selected(old('directed_to_user_id', $incomingLetter->directed_to_user_id) == $h->id)>{{ $h->name }}</option>
                            @endforeach
                        </select>
                        @if($heads->isEmpty())
                            <p class="form-error">Belum ada user dengan role Kepala Bagian.</p>
                        @endif
                    </div>
                    <x-button type="submit" block submit-loading>
                        {{ $incomingLetter->directedTo ? 'Ganti Tujuan' : 'Teruskan Surat' }}
                    </x-button>
                </form>
            @else
                <div style="font-size:13px; color:var(--text-main);">
                    Surat sudah didisposisikan oleh {{ $incomingLetter->directedTo->name ?? 'pejabat' }}.
                    Pantau tindak lanjutnya di riwayat disposisi.
                </div>
                @if($incomingLetter->status === 'completed')
                    <form method="POST" action="{{ route('admin.persuratan.incoming-letters.archive', $incomingLetter) }}" style="margin-top:16px;">@csrf<x-button type="submit" block submit-loading>Serahkan ke Arsip</x-button></form>
                @elseif($incomingLetter->status === 'archived')
                    <p class="iv-text" style="margin-top:14px;">{{ $incomingLetter->archiveRecord ? 'Sudah diarsipkan dengan kode '.$incomingLetter->archiveRecord->archive_code.'.' : 'Menunggu didaftarkan oleh petugas arsip.' }}</p>
                @endif
            @endif
        </div>
        @if($incomingLetter->replies->isNotEmpty())
            <div class="table-card iv-card">
                <h3>Surat Balasan</h3>
                @foreach($incomingLetter->replies as $reply)
                    <a href="{{ route('admin.persuratan.outgoing-letters.show', $reply) }}" style="display:block; margin-bottom:8px; font-size:13px; color:var(--accent);">{{ $reply->agendaNumber() }} · {{ $reply->subject }} ({{ $reply->statusLabel() }})</a>
                @endforeach
            </div>
        @endif
    </div>

</div>
@endsection
