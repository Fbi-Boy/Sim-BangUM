@extends('layouts.app')
@section('title', 'KIBAR')

@section('content')
@php
    use App\Models\BmdAsset;
    $rupiah = fn ($value) => BmdAsset::rupiah($value);
    $actions = ['placement' => 'Penempatan / pemakai', 'condition' => 'Perubahan kondisi', 'maintenance' => 'Pemeliharaan rutin', 'capital' => 'Penambahan masa / kapasitas manfaat', 'utilization' => 'Pemanfaatan (sewa, pinjam pakai, dll.)', 'inventory' => 'Hasil inventarisasi', 'deletion' => 'Penghapusan (sudah ada SK)'];
    $action = old('type', 'placement');
    $details = collect(BmdAsset::DETAIL_FIELDS[$asset->group_code] ?? [])->mapWithKeys(fn ($label, $key) => [$label => $asset->details[$key] ?? null])->filter()->all();
@endphp
@include('admin.barang-daerah._print-style')
<x-page-head :title="$asset->name" :desc="'Kartu Identitas Barang (KIBAR) · '.$asset->bmd_code" :back="route('admin.barang-daerah.assets.index')" back-label="Kembali ke Daftar Barang" :badge="[$asset->statusBadge(), $asset->statusLabel()]">
    <x-button variant="secondary" onclick="window.print()">Cetak KIBAR</x-button>
    @unless($asset->isDeleted())<x-button :href="route('admin.barang-daerah.assets.edit', $asset)">{{ $asset->group_code ? 'Koreksi Data' : 'Lengkapi Data' }}</x-button>@endunless
</x-page-head>
@include('partials.flash')
<div class="bm-print-only bm-heading"><strong>KARTU IDENTITAS BARANG (KIBAR)</strong><br>{{ mb_strtoupper($asset->groupLabel()) }}<br>{{ config('bmd.unit_name') }}</div>

<div class="bm-grid">
    <div>
        <div class="table-card bm-card">
            <h3>Data Barang</h3>
            <dl class="bm-rows">
                @foreach([
                    'NIBAR' => $asset->bmd_code, 'Golongan' => $asset->groupLabel(), 'Kode barang' => $asset->item_code, 'Nama barang' => $asset->name,
                    ...$details,
                    'Cara perolehan' => BmdAsset::ACQUISITION_METHODS[$asset->acquisition_method] ?? null,
                    'Tanggal perolehan' => $asset->acquired_on?->format('d/m/Y') ?? $asset->year_acquired,
                    'Dokumen perolehan' => $asset->acquisition_document, 'Nilai' => $rupiah($asset->acquisition_value),
                    'Pembukuan' => $asset->is_capitalized === null ? null : ($asset->is_capitalized ? 'Intrakomptabel' : 'Ekstrakomptabel'),
                    'Unit pemakai' => $asset->unit?->name, 'Ruangan' => $asset->room?->name, 'Pemakai' => $asset->holder_name,
                    'Inventarisasi terakhir' => $asset->last_inventoried_on?->format('d/m/Y'), 'Keterangan' => $asset->notes,
                ] as $label => $value)
                    <div class="bm-row"><dt>{{ $label }}</dt><dd>{{ $value ?? '-' }}</dd></div>
                @endforeach
                <div class="bm-row"><dt>Kondisi</dt><dd><span class="badge {{ $asset->conditionBadge() }}">{{ $asset->conditionLabel() }}</span></dd></div>
                <div class="bm-row"><dt>Status</dt><dd><span class="badge {{ $asset->statusBadge() }}"><span class="dot"></span>{{ $asset->statusLabel() }}</span></dd></div>
            </dl>
        </div>
        <div class="table-card">
            <h3 class="bm-title">Riwayat Transaksi</h3>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Tanggal</th><th>Transaksi</th><th>Dokumen</th><th>Keterangan</th><th class="bm-num">Perubahan Nilai</th></tr></thead>
                    <tbody>
                    @foreach($asset->transactions as $t)
                        <tr>
                            <td style="white-space:nowrap;">{{ $t->transaction_date->format('d-m-Y') }}</td>
                            <td><strong>{{ \App\Models\BmdTransaction::TYPE_LABELS[$t->type] ?? $t->type }}</strong></td>
                            <td>{{ $t->document_number ?? '-' }}</td>
                            <td><div class="cell-main"><span>{{ $t->description ?? '-' }}</span><span class="cell-sub">@if($t->type === 'maintenance') Biaya {{ $rupiah($t->cost) }} · @endif{{ $t->user->name ?? 'Sistem' }}</span></div></td>
                            <td class="bm-num">{{ $t->value_change ? ($t->value_change > 0 ? '+' : '-').$rupiah(abs($t->value_change)) : '-' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @include('admin.barang-daerah._signature')
    </div>

    <div class="bm-no-print">
        <div class="table-card bm-card">
            <h3>Catat Transaksi</h3>
            @if($asset->isDeleted())
                <p class="iv-text">BMD sudah dihapuskan dari Daftar Barang. Kartu ini disimpan sebagai bukti.</p>
            @else
                <form method="POST" enctype="multipart/form-data" action="{{ route('admin.barang-daerah.assets.transactions.store', $asset) }}" class="bm-form" id="bmTransaction">
                    @csrf
                    <div><label class="form-label" for="type">Jenis *</label><select name="type" id="type" class="form-control" required>@foreach($actions as $key => $label)<option value="{{ $key }}" @selected($action === $key)>{{ $label }}</option>@endforeach</select></div>
                    <fieldset data-for="placement"><div class="bm-form">@include('admin.barang-daerah.assets._placement-fields', ['current' => $asset])</div></fieldset>
                    <fieldset data-for="inventory"><label class="form-label" for="found">Hasil *</label><select name="found" id="found" class="form-control"><option value="1" @selected(old('found', '1') === '1')>Barang ditemukan</option><option value="0" @selected(old('found') === '0')>Barang tidak ditemukan</option></select></fieldset>
                    <fieldset data-for="condition inventory"><label class="form-label" for="condition">Kondisi *</label><select name="condition" id="condition" class="form-control">@foreach(BmdAsset::CONDITION_LABELS as $key => $label)<option value="{{ $key }}" @selected(old('condition', $asset->condition) === $key)>{{ $label }}</option>@endforeach</select></fieldset>
                    <fieldset data-for="maintenance capital"><label class="form-label" for="cost">Biaya (Rp) *</label><input type="number" step="0.01" min="0" name="cost" id="cost" class="form-control" required value="{{ old('cost') }}"></fieldset>
                    <fieldset data-for="deletion"><label class="form-label" for="reason">Sebab penghapusan *</label><select name="reason" id="reason" class="form-control">@foreach(BmdAsset::DELETION_REASONS as $key => $label)<option value="{{ $key }}" @selected(old('reason') === $key)>{{ $label }}</option>@endforeach</select><small style="display:block; margin-top:6px; font-size:11.5px; color:#dc2626;">Isi nomor SK penghapusan. Setelah disimpan, data tidak bisa diubah lagi.</small></fieldset>
                    @include('admin.barang-daerah.assets._source-fields')
                    @include('partials.document-input', ['label' => 'Lampiran', 'hint' => 'BAST, SK, atau foto.'])
                    <x-button type="submit" block>Simpan Transaksi</x-button>
                </form>
            @endif
        </div>
        <x-attachments title="Dokumen" :documents="$asset->documents" :url="fn ($doc) => route('admin.barang-daerah.assets.documents.download', [$asset, $doc])" empty="Belum ada dokumen sumber." />
    </div>
</div>
<script>
(function () {
    var form = document.getElementById('bmTransaction'); if (!form) return;
    var type = document.getElementById('type');
    function sync() {
        form.querySelectorAll('[data-for]').forEach(function (set) {
            set.hidden = set.disabled = set.dataset.for.split(' ').indexOf(type.value) < 0;
        });
    }
    type.addEventListener('change', sync); sync();
    form.addEventListener('submit', function (e) { if (type.value === 'deletion' && !confirm('Hapuskan BMD ini dari Daftar Barang? Tindakan ini tidak bisa dibatalkan.')) e.preventDefault(); });
})();
</script>
@endsection
