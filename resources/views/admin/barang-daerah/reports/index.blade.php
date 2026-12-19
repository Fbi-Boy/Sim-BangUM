@extends('layouts.app')
@section('title', 'Laporan BMD')

@section('content')
@php
    use App\Models\BmdAsset;
    $rupiah = fn ($value) => BmdAsset::rupiah($value);
    $count = fn ($value) => number_format($value, 0, ',', '.');
    $tab = request('tab') === 'kondisi' ? 'kondisi' : 'mutasi';
    $columns = ['opening', 'added', 'removed'];
    $total = ['code' => '', 'label' => 'Jumlah'];
    foreach ($columns as $column) {
        $total[$column.'_count'] = $rows->sum($column.'_count');
        $total[$column.'_value'] = $rows->sum($column.'_value');
    }
@endphp
@include('admin.barang-daerah._print-style')
<x-page-hero title="Laporan BMD" desc="Mutasi tambah dan kurang per golongan, dihitung dari tanggal dokumen sumber." icons="bank,chart,file" />
<div class="bm-no-print"><x-stat-cards :cards="[
    ['blue', 'Unit Awal Semester', (int) $total['opening_count'], 'archive'],
    ['green', 'Bertambah', (int) $total['added_count'], 'box'],
    ['red', 'Berkurang', (int) $total['removed_count'], 'cross'],
    ['amber', 'Unit Akhir Semester', (int) ($total['opening_count'] + $total['added_count'] - $total['removed_count']), 'chart'],
]" /></div>
<x-table-tabs :active="$tab" :tabs="['mutasi' => ['Mutasi Semester', null], 'kondisi' => ['Kondisi dan Pembukuan', null]]" />
@if ($tab === 'mutasi')
<div class="bm-print-only bm-heading"><strong>REKAPITULASI MUTASI BARANG MILIK DAERAH</strong><br>{{ config('bmd.unit_name') }}<br>Semester {{ $semester === 1 ? 'I' : 'II' }} Tahun {{ $year }}</div>
<div class="table-card">
    <x-table-head :download="false" :print="false" filter-label="Semester {{ $semester === 1 ? 'I' : 'II' }} {{ $year }}" title="Mutasi Semester {{ $semester === 1 ? 'I' : 'II' }} {{ $year }}" :search="false" :fields="['semester', 'year']">
        <x-slot:filter>
            <div><label class="form-label" for="semester">Semester</label><select name="semester" id="semester" class="form-control"><option value="1" @selected($semester === 1)>Semester I</option><option value="2" @selected($semester === 2)>Semester II</option></select></div>
            <div><label class="form-label" for="year">Tahun</label><input type="number" name="year" id="year" class="form-control" min="1901" max="{{ now()->year }}" value="{{ $year }}"></div>
        </x-slot:filter>
        <x-button :href="route('admin.barang-daerah.reports.export')" variant="success-soft">Unduh Daftar BMD (CSV)</x-button>
        <x-button onclick="window.print()">Cetak</x-button>
    </x-table-head>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Golongan</th><th class="bm-num">Awal</th><th class="bm-num">Tambah</th><th class="bm-num">Kurang</th><th class="bm-num">Akhir</th></tr></thead>
            <tbody>
            @foreach($rows->push($total) as $r)
                <tr @if($loop->last) style="font-weight:700;" @endif>
                    <td><strong>{{ $r['code'] }}</strong> {{ $r['label'] }}</td>
                    @foreach($columns as $column)
                        <td class="bm-num">{{ $count($r[$column.'_count']) }} unit<br><small>{{ $rupiah($r[$column.'_value']) }}</small></td>
                    @endforeach
                    <td class="bm-num"><strong>{{ $count($r['opening_count'] + $r['added_count'] - $r['removed_count']) }} unit</strong><br><small>{{ $rupiah($r['opening_value'] + $r['added_value'] - $r['removed_value']) }}</small></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="table-foot"><span class="foot-info">Semua golongan ditampilkan supaya bisa dicetak utuh</span></div>
</div>
@else
<div class="bm-print-only bm-heading"><strong>KONDISI DAN PEMBUKUAN BARANG MILIK DAERAH</strong><br>{{ config('bmd.unit_name') }}<br>Per {{ now()->format('d-m-Y') }}</div>
<div class="table-card">
    <x-table-head :print="false" title="Kondisi dan Pembukuan Saat Ini" :search="false">
        <x-button onclick="window.print()">Cetak</x-button>
    </x-table-head>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Kondisi</th><th>Pembukuan</th><th class="bm-num">Jumlah</th><th class="bm-num">Nilai</th></tr></thead>
            <tbody>
            @forelse($conditions as $c)
                <tr><td>{{ BmdAsset::CONDITION_LABELS[$c->code] ?? $c->code }}</td><td>{{ $c->is_capitalized === null ? 'Belum ditetapkan' : ($c->is_capitalized ? 'Intrakomptabel' : 'Ekstrakomptabel') }}</td><td class="bm-num">{{ $count($c->total) }}</td><td class="bm-num">{{ $rupiah($c->value) }}</td></tr>
            @empty
                <tr><td colspan="4"><div class="empty-state"><h3>Belum ada data BMD</h3></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="table-foot"><span class="foot-info">{{ $conditions->count() }} kelompok</span></div>
</div>
@endif
@include('admin.barang-daerah._signature')
@endsection
