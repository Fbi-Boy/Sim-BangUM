@extends('layouts.app')
@section('title', 'Detail Arsip')

@section('content')
@php
    $source = $record->source;
    $planned = $record->classification->final_disposition;
    $decisions = $planned ? [$planned] : ['permanent', 'destroyed'];
@endphp
<x-page-head :title="'Arsip '.$record->archive_code" :desc="$record->title" :back="route('admin.arsip.records.index')" back-label="Kembali ke Daftar Arsip" :badge="[$record->statusBadge(), $record->statusLabel()]">
    @if($record->isEditable())<x-button :href="route('admin.arsip.records.edit', $record)">Ubah Arsip</x-button>@endif
</x-page-head>
@include('partials.flash')

<div class="iv-grid">
    <div>
        <div class="table-card iv-card">
            <h3>Informasi Arsip</h3>
            <x-detail-rows :rows="[
                'Klasifikasi' => $record->classification->code.' · '.$record->classification->name,
                'Berasal dari' => $source ? ($source instanceof \App\Models\IncomingLetter ? 'Surat masuk ' : 'Surat keluar ').$source->agendaNumber() : null,
                'Tanggal dokumen' => $record->record_date?->format('d-m-Y') ?? '-', 'Aktif sampai' => $record->retention_until?->format('d-m-Y') ?? 'Tanpa batas',
                'Nasib akhir' => $record->classification->finalLabel(), 'Lokasi fisik' => $record->physical_location ?? '-', 'Keterangan' => $record->description,
            ]">
                @if($source?->confidentiality === 'confidential')<div class="iv-row"><dt>Sifat</dt><dd><span class="badge badge-danger">Rahasia</span></dd></div>@endif
            </x-detail-rows>
        </div>
        <x-attachments title="Lampiran" :documents="$record->documents->concat($source?->documents ?? [])" :url="fn ($doc) => route('admin.arsip.records.download', [$record, $doc])"
            :note="fn ($doc) => $record->documents->contains($doc) ? null : 'dari surat asal'"
            :remove="$record->isEditable() ? fn ($doc) => $record->documents->contains($doc) ? route('admin.arsip.records.documents.delete', [$record, $doc]) : null : null"
            empty="Belum ada lampiran. Tambahkan lewat Ubah Arsip." />
        <x-history title="Riwayat Arsip" :items="App\Support\RecordHistory::for($record)" />
    </div>

    <div class="table-card iv-card">
        <h3>Langkah Berikutnya</h3>
        @if($record->isDue())
            <p class="iv-text">Masa aktif sudah habis. Tetapkan nasib akhirnya. Keputusan ini tidak bisa diubah.</p>
            <form method="POST" action="{{ route('admin.arsip.records.dispose', $record) }}" class="iv-form" onsubmit="return confirm('Tetapkan nasib akhir arsip ini? Keputusan tidak bisa diubah.')">
                @csrf
                <div><label class="form-label" for="disposal_reference">Nomor berita acara</label><input name="disposal_reference" id="disposal_reference" class="form-control" maxlength="120" value="{{ old('disposal_reference') }}" placeholder="Wajib untuk pemusnahan"></div>
                @if(in_array('permanent', $decisions, true))<x-button type="submit" name="decision" value="permanent" variant="success" block>Simpan Permanen</x-button>@endif
                @if(in_array('destroyed', $decisions, true))<x-button type="submit" name="decision" value="destroyed" variant="danger-soft" block>Catat sebagai Dimusnahkan</x-button>@endif
            </form>
        @elseif($record->isEditable())
            <p class="iv-text">{{ $record->retention_until ? 'Arsip masih aktif. Nasib akhir bisa ditetapkan setelah '.$record->retention_until->format('d/m/Y').'.' : 'Klasifikasi ini belum punya masa retensi, jadi arsip tetap aktif.' }}</p>
        @else
            <p class="iv-text" style="margin:0;">{{ $record->archive_status === 'destroyed' ? 'Arsip fisik sudah dimusnahkan. Data ini disimpan sebagai bukti.' : 'Arsip disimpan permanen. Tidak ada tindakan lagi.' }}</p>
        @endif
    </div>
</div>
@endsection
