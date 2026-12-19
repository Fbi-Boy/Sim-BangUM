@extends('layouts.app')
@section('title', 'Kategori Inventaris')

@section('content')
<x-page-hero title="Kategori Inventaris" desc="Kategori untuk mengelompokkan aset dan item ATK." icons="box,archive,file" />
@include('partials.flash')

<x-stat-cards :cards="[
    ['blue', 'Total Kategori', $counts->sum(), 'archive'],
    ['green', 'Aktif', $counts['active'], 'check'],
    ['red', 'Nonaktif', $counts['inactive'], 'cross'],
    ['amber', 'Belum Dipakai', $unusedCount, 'box'],
]" />

<form method="POST" id="form-kategori" class="card" style="padding:20px; margin-bottom:16px; display:flex; flex-wrap:wrap; gap:14px; align-items:flex-end;"
      action="{{ $editing->exists ? route('admin.inventaris.categories.update', [$type, $editing->id]) : route('admin.inventaris.categories.store', $type) }}">
    @csrf
    @if($editing->exists) @method('PUT') @endif
    <div style="flex:0 1 180px;"><label class="form-label" for="code">Kode *</label><input name="code" id="code" class="form-control" maxlength="40" required value="{{ old('code', $editing->code) }}"></div>
    <div style="flex:1 1 240px;"><label class="form-label" for="name">Nama kategori *</label><input name="name" id="name" class="form-control" maxlength="140" required value="{{ old('name', $editing->name) }}"></div>
    @if($editing->exists)
        <label style="display:flex; align-items:center; gap:8px; padding-bottom:10px; font-size:13px; color:var(--text-main);"><input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $editing->is_active)> Aktif</label>
    @endif
    <x-button type="submit" submit-loading>{{ $editing->exists ? 'Simpan' : 'Tambah' }}</x-button>
    @if($editing->exists)<x-button :href="route('admin.inventaris.categories.index', ['type' => $type])" variant="secondary">Batal</x-button>@endif
</form>

<div class="table-card">
    <x-table-head title="Daftar Kategori" :labels="['active' => 'Aktif', 'inactive' => 'Nonaktif']" :counts="$counts" placeholder="Cari kode atau nama...">
        <x-button href="#form-kategori">Tambah Kategori</x-button>
        <x-button :href="route('admin.inventaris.categories.index')" :variant="$type === 'asset' ? 'soft' : 'secondary'">Kategori Aset</x-button>
        <x-button :href="route('admin.inventaris.categories.index', ['type' => 'supply'])" :variant="$type === 'supply' ? 'soft' : 'secondary'">Kategori ATK</x-button>
    </x-table-head>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Kode</th><th>Nama</th><th>{{ $type === 'asset' ? 'Jumlah Aset' : 'Jumlah Item' }}</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($items as $c)
                <tr>
                    <td style="font-weight:700; color:var(--accent);">{{ $c->code }}</td>
                    <td><span class="cell-title">{{ $c->name }}</span></td>
                    <td>{{ $c->used_count }}</td>
                    <td><span class="badge {{ $c->is_active ? 'badge-success' : 'badge-muted' }}"><span class="dot"></span>{{ $c->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="col-action"><a href="{{ route('admin.inventaris.categories.index', ['type' => $type, 'edit' => $c->id]) }}" class="btn-open">Ubah</a></td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty-state"><h3>Belum ada kategori</h3></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination :paginator="$items" item-label="kategori" />
</div>
@endsection
