@extends('layouts.app')
@section('title', 'Kartu Inventaris Ruangan')

@section('content')
@include('admin.barang-daerah._print-style')
<x-page-hero title="Kartu Inventaris Ruangan (KIR)" desc="Cetak dua rangkap: satu ditempel di ruangan, satu untuk arsip. Perbarui tiap semester." icons="room,file,box" />
<form method="GET" class="card bm-no-print" style="padding:18px; margin-bottom:16px; max-width:480px;">
    <label class="form-label" for="room">Ruangan</label>
    <select name="room" id="room" class="form-control" onchange="this.form.submit()">
        <option value="">Pilih ruangan</option>
        @foreach($rooms as $r)<option value="{{ $r->id }}" @selected($room?->id === $r->id)>{{ $r->name }} ({{ $itemCounts[$r->id] ?? 0 }} barang)</option>@endforeach
    </select>
    {{-- Jangan pakai x-button di sini: gaya tombol ikut masuk ke noscript dan hilang dari seluruh halaman --}}
    <noscript><button type="submit" class="form-control" style="margin-top:10px;">Tampilkan</button></noscript>
</form>
@if($room)
    <div class="bm-print-only bm-heading"><strong>KARTU INVENTARIS RUANGAN</strong><br>{{ config('bmd.unit_name') }}<br>Ruangan: {{ $room->name }} ({{ $room->room_code }})</div>
    <div class="bm-no-print"><x-stat-cards :cards="[
    ['blue', 'Jumlah Barang', $items->count(), 'box'],
    ['green', 'Total Nilai', \App\Models\BmdAsset::rupiah($items->sum('acquisition_value')), 'money'],
    ['red', 'Rusak Berat', $items->where('condition', 'major_damage')->count(), 'cross'],
]" /></div>
    <div class="table-card">
        <x-table-head :print="false" title="Barang di {{ $room->name }}" :search="false">
            <x-button onclick="window.print()">Cetak KIR</x-button>
        </x-table-head>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>No</th><th>Kode Barang</th><th>NIBAR</th><th>Nama Barang</th><th>Merek / Tipe</th><th>Tahun</th><th class="bm-num">Nilai</th><th>Kondisi</th><th>Pemakai</th></tr></thead>
                <tbody>
                @forelse($items as $i)
                    <tr><td>{{ $loop->iteration }}</td><td>{{ $i->item_code ?? '-' }}</td><td>{{ $i->bmd_code }}</td><td><strong>{{ $i->name }}</strong></td><td>{{ $i->details['brand'] ?? '-' }}</td><td>{{ $i->year_acquired ?? '-' }}</td><td class="bm-num">{{ \App\Models\BmdAsset::rupiah($i->acquisition_value) }}</td><td>{{ $i->conditionLabel() }}</td><td>{{ $i->holder_name ?? '-' }}</td></tr>
                @empty
                    <tr><td colspan="9"><div class="empty-state"><h3>Belum ada BMD di ruangan ini</h3><p>Tempatkan barang lewat KIBAR, pilih Penempatan / pemakai.</p></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="table-foot"><span class="foot-info">Semua {{ $items->count() }} barang ditampilkan supaya bisa dicetak utuh</span></div>
    </div>
    @include('admin.barang-daerah._signature', ['role' => 'Penanggung Jawab Ruangan'])
@endif
@endsection
