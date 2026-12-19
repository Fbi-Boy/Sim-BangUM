@extends('layouts.app')
@section('title', 'Barang Milik Daerah')

@section('content')
@php use App\Models\BmdAsset; @endphp
<x-page-hero title="Barang Milik Daerah" desc="Daftar BMD menurut golongan dan kode barang Permendagri 108/2016." icons="file,bank,box" />
@include('partials.flash')

<div class="stat-grid">
    @foreach([
        ['blue', number_format($totalCount, 0, ',', '.'), 'Total BMD', '<path d="M3 21h18M5 21V7l7-4 7 4v14M9 9h1m4 0h1M9 13h1m4 0h1M9 17h6"/>'],
        ['green', BmdAsset::rupiah($totalValue), 'Total Nilai', '<path d="M12 1v22M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/>'],
        ['amber', $counts['inventory_due'], 'Perlu Inventarisasi', '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'],
        ['red', $counts['major_damage'], 'Rusak Berat', '<path d="M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/>'],
    ] as [$color, $value, $label, $icon])
        <div class="stat-card">
            <div class="stat-ico {{ $color }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $icon !!}</svg></div>
            <div><div class="stat-val" @if($color === 'green') style="font-size:17px;" @endif>{{ $value }}</div><div class="stat-lbl">{{ $label }}</div></div>
        </div>
    @endforeach
</div>

@if($counts['unclassified'])
    <div class="alert alert-error" style="margin-bottom:16px;">{{ $counts['unclassified'] }} BMD belum punya golongan dan kode barang standar. <a href="{{ route('admin.barang-daerah.assets.index', ['status' => 'unclassified']) }}" style="font-weight:700; color:inherit;">Lengkapi datanya</a>.</div>
@endif

<div class="table-card">
    <x-table-head title="Daftar Barang Milik Daerah" :labels="BmdAsset::FILTER_LABELS" :counts="$counts" :total="$totalCount" :fields="['group']" placeholder="Cari NIBAR, nama, merek...">
        <x-slot:filter>
            <select name="group" class="form-control" aria-label="Golongan"><option value="">Semua golongan</option>@foreach(BmdAsset::GROUPS as $code => $label)<option value="{{ $code }}" @selected(request('group') === (string) $code)>{{ $code }} {{ $label }}</option>@endforeach</select>
        </x-slot:filter>
        <x-button :href="route('admin.barang-daerah.assets.create')">Catat BMD</x-button>
    </x-table-head>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Barang</th><th>Golongan</th><th>Tahun</th><th>Nilai</th><th>Penempatan</th><th>Kondisi</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($items as $i)
                <tr>
                    <td><div class="cell-main" style="min-width:180px"><span class="cell-title">{{ $i->name }}</span><span class="cell-sub">{{ $i->bmd_code }}</span></div></td>
                    <td>@if($i->group_code)<div class="cell-main"><span>{{ $i->groupLabel() }}</span><span class="cell-sub">{{ $i->item_code }}</span></div>@else<span class="badge badge-warning">Belum digolongkan</span>@endif</td>
                    <td>{{ $i->year_acquired ?? '-' }}</td>
                    <td style="white-space:nowrap;">{{ BmdAsset::rupiah($i->acquisition_value) }}</td>
                    <td>{{ $i->room->name ?? $i->unit->name ?? $i->holder_name ?? '-' }}</td>
                    <td><span class="badge {{ $i->conditionBadge() }}">{{ $i->conditionLabel() }}</span></td>
                    <td><span class="badge {{ $i->statusBadge() }}"><span class="dot"></span>{{ $i->statusLabel() }}</span></td>
                    <td class="col-action"><a href="{{ route('admin.barang-daerah.assets.show', $i) }}" class="btn-open">KIBAR</a></td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty-state"><h3>Data BMD tidak ditemukan</h3><p>Ubah pencarian, atau klik Catat BMD.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination :paginator="$items" item-label="BMD" />
</div>
@endsection
