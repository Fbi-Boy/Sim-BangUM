@extends('layouts.app')
@section('title', 'Detail Peminjaman')

@section('content')
<x-page-head :title="'Peminjaman '.$loan->loan_number" :desc="$loan->asset->name" :back="route('admin.inventaris.loans.index')" back-label="Kembali ke Daftar Peminjaman" :badge="[$loan->statusBadge(), $loan->statusLabel()]" />
@include('partials.flash')

<div class="iv-grid">
    <div>
        <div class="table-card iv-card">
            <h3>Informasi Peminjaman</h3>
            <x-detail-rows :rows="[
                'Status aset' => $loan->asset->statusLabel().', kondisi '.$loan->asset->conditionLabel(), 'Peminjam' => $loan->requester->name ?? '-',
                'Mulai' => $loan->starts_at->format('d-m-Y H:i'), 'Batas kembali' => $loan->expected_return_at->format('d-m-Y H:i'), 'Keperluan' => $loan->purpose,
            ]">
                <div class="iv-row wide"><dt>Aset</dt><dd><a href="{{ route('admin.inventaris.assets.show', $loan->asset) }}" style="color:var(--accent);">{{ $loan->asset->asset_code }} · {{ $loan->asset->name }}</a></dd></div>
            </x-detail-rows>
        </div>
        <x-attachments title="Lampiran" :documents="$loan->documents" :url="fn ($doc) => route('requests.documents.download', $doc)" />
        <x-history title="Riwayat Peminjaman" :items="App\Support\RecordHistory::for($loan)" />
    </div>

    <div class="table-card iv-card">
        <h3>Langkah Berikutnya</h3>
        @if($loan->status === 'submitted')
            <p class="iv-text" style="margin:0;">Menunggu keputusan pejabat di Inbox Persetujuan.</p>
        @elseif($loan->status === 'approved')
            <p class="iv-text">{{ $loan->asset->status === 'available' ? 'Sudah disetujui. Serahkan aset ke peminjam.' : 'Aset belum bisa diserahkan karena statusnya '.$loan->asset->statusLabel().'.' }}</p>
            <div class="iv-form">
                @if($loan->asset->status === 'available')<form method="POST" action="{{ route('admin.inventaris.loans.issue', $loan) }}">@csrf<x-button type="submit" variant="success" block submit-loading>Serahkan Aset</x-button></form>@endif
                @include('partials.cancel-request', ['url' => route('admin.inventaris.loans.cancel', $loan)])
            </div>
        @elseif($loan->status === 'issued')
            <p class="iv-text">@if($loan->isOverdue())Terlambat {{ (int) ceil($loan->expected_return_at->diffInDays(now())) }} hari. @endif Periksa aset, lalu catat kondisinya saat kembali.</p>
            <form method="POST" action="{{ route('admin.inventaris.loans.return', $loan) }}" class="iv-form">
                @csrf
                <div>
                    <label class="form-label" for="return_condition">Kondisi saat kembali *</label>
                    <select name="return_condition" id="return_condition" class="form-control" required>
                        <option value="">Pilih kondisi</option>
                        @foreach(\App\Models\Asset::CONDITION_LABELS as $key => $label)<option value="{{ $key }}" @selected(old('return_condition') === $key)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div><label class="form-label" for="return_note">Catatan</label><textarea name="return_note" id="return_note" rows="3" maxlength="500" class="form-control" placeholder="Wajib diisi bila rusak">{{ old('return_note') }}</textarea></div>
                <x-button type="submit" block submit-loading>Catat Pengembalian</x-button>
            </form>
            <p class="iv-text" style="margin:12px 0 0;">Aset rusak berat otomatis masuk perbaikan dan tidak bisa dipinjam.</p>
        @else
            <p class="iv-text" style="margin:0;">Peminjaman sudah selesai. Tidak ada tindakan lagi.</p>
        @endif
    </div>
</div>
@endsection
