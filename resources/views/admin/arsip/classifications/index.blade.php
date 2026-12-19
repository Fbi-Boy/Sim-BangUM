@extends('layouts.app')
@section('title', 'Klasifikasi Arsip')

@section('content')
<style>
    .btn-ghost {
        display: inline-flex; align-items: center; gap: 7px; padding: 7px 13px; border-radius: 10px; text-decoration: none;
        border: 1px solid var(--border-color); background: transparent; color: var(--text-muted);
        font-size: 12.5px; font-weight: 600; transition: all .2s;
    }
    .btn-ghost svg { width: 14px; height: 14px; }
    .btn-ghost:hover { background: var(--bg-hover); color: var(--text-main); }
    .code-tag {
        display: inline-block; padding: 3px 9px; border-radius: 8px; font-size: 12px; font-weight: 600;
        font-variant-numeric: tabular-nums; letter-spacing: .2px; background: var(--bg-soft, #f3f6fd); color: var(--text-main);
    }

    /* ---------- form tambah ---------- */
    .form-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 18px; padding: 18px 20px 20px; margin-bottom: 16px; }
    .form-card h3 { font-size: 15px; font-weight: 600; color: var(--text-main); }
    .form-card .hint { font-size: 12.5px; color: var(--text-muted); margin-top: 3px; }
    .cls-form { display: grid; grid-template-columns: 140px minmax(180px, 1fr) 140px 180px auto; gap: 14px; align-items: end; margin-top: 16px; }
    .fld { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
    .fld label { font-size: 11.5px; font-weight: 600; color: var(--text-muted); letter-spacing: .2px; }
    .fld input, .fld select {
        width: 100%; max-width: none; height: 40px; padding: 0 12px; border-radius: 12px; font-size: 13px; font-family: inherit;
        border: 1px solid var(--border-color); background: var(--bg-soft, #f3f6fd); color: var(--text-main); outline: none;
        transition: border-color .2s, box-shadow .2s;
    }
    .fld input:focus { border-color: var(--accent, #2563eb); box-shadow: 0 0 0 3px var(--accent-soft, #eef3ff); }
    .fld input.invalid { border-color: #dc2626; }
    .fld .err { font-size: 11.5px; color: #dc2626; }
    body.dark-mode .fld .err { color: #f87171; }
    .btn-save {
        display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 40px; padding: 0 20px;
        border: none; border-radius: 12px; cursor: pointer; font-family: inherit; font-size: 13px; font-weight: 600;
        background: var(--accent, #2563eb); color: #fff; transition: background .2s, transform .15s;
    }
    .btn-save svg { width: 15px; height: 15px; }
    .btn-save:hover { background: #1d4ed8; transform: translateY(-1px); }

    @media (max-width: 900px) {
        .cls-form { grid-template-columns: 1fr 1fr; }
        .cls-form .fld.grow { grid-column: 1 / -1; }
        .btn-save { grid-column: 1 / -1; }
    }
    @media (max-width: 520px) { .cls-form { grid-template-columns: 1fr; } }
</style>

<!-- ===== KEPALA HALAMAN ===== -->
<x-page-hero title="Klasifikasi Arsip" desc="Kelola kode klasifikasi dan masa retensi arsip." icons="file,archive,key">
        <a href="{{ route('admin.arsip.records.index') }}" class="btn-ghost">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" style="transform:rotate(180deg)"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            <span data-translate>Daftar Arsip</span>
        </a>
</x-page-hero>

@include('partials.flash')

<!-- ===== STATISTIK ===== -->
<x-stat-cards :cards="[
    ['blue', 'Total Klasifikasi', $total, 'archive'],
    ['green', 'Klasifikasi Aktif', $activeTotal, 'check'],
    ['red', 'Nonaktif', $total - $activeTotal, 'cross'],
    ['amber', 'Nasib Akhir Belum Ditetapkan', $unsetTotal, 'clock'],
]" />

<!-- ===== FORM TAMBAH ===== -->
<div class="form-card" id="form-klasifikasi">
    <h3 data-translate>{{ $editing->exists ? 'Ubah Klasifikasi' : 'Tambah Klasifikasi' }}</h3>
    <p class="hint" data-translate>Retensi adalah lama arsip disimpan aktif sejak tanggal dokumen. Setelah itu petugas menetapkan nasib akhirnya.</p>

    <form method="POST" action="{{ $editing->exists ? route('admin.arsip.classifications.update', $editing) : route('admin.arsip.classifications.store') }}" class="cls-form">
        @csrf
        @if($editing->exists) @method('PUT') @endif
        <div class="fld">
            <label for="f-code" data-translate>Kode</label>
            <input id="f-code" name="code" value="{{ old('code', $editing->code) }}" placeholder="mis: 005.2" required class="{{ $errors->has('code') ? 'invalid' : '' }}">
            @error('code') <span class="err">{{ $message }}</span> @enderror
        </div>
        <div class="fld grow">
            <label for="f-name" data-translate>Nama klasifikasi</label>
            <input id="f-name" name="name" value="{{ old('name', $editing->name) }}" placeholder="Nama klasifikasi" required class="{{ $errors->has('name') ? 'invalid' : '' }}">
            @error('name') <span class="err">{{ $message }}</span> @enderror
        </div>
        <div class="fld">
            <label for="f-ret" data-translate>Retensi (bulan)</label>
            <input id="f-ret" name="retention_active_months" type="number" min="1" max="1200" value="{{ old('retention_active_months', $editing->retention_active_months) }}" placeholder="mis: 24" class="{{ $errors->has('retention_active_months') ? 'invalid' : '' }}">
            @error('retention_active_months') <span class="err">{{ $message }}</span> @enderror
        </div>
        <div class="fld">
            <label for="f-final" data-translate>Nasib akhir</label>
            <select id="f-final" name="final_disposition">
                <option value="">Belum ditetapkan</option>
                @foreach(\App\Models\ArchiveClassification::FINAL_LABELS as $key => $label)
                    <option value="{{ $key }}" @selected(old('final_disposition', $editing->final_disposition) === $key)>{{ $label }}</option>
                @endforeach
            </select>
            @error('final_disposition') <span class="err">{{ $message }}</span> @enderror
        </div>
        <button type="submit" class="btn-save">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10"/></svg>
            <span data-translate>Simpan</span>
        </button>
        @if($editing->exists)
            <label style="grid-column:1 / -1; display:flex; align-items:center; gap:8px; font-size:13px; color:var(--text-main);">
                <input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $editing->is_active)> Aktif, bisa dipilih untuk arsip baru
                <a href="{{ route('admin.arsip.classifications.index') }}" style="margin-left:auto; color:var(--accent); font-weight:600;">Batal mengubah</a>
            </label>
        @endif
    </form>
</div>

<!-- ===== TABEL ===== -->
<div class="table-card">
    <x-table-head title="Daftar Klasifikasi" :labels="['active' => 'Aktif', 'inactive' => 'Nonaktif']" :counts="['active' => $activeTotal, 'inactive' => $total - $activeTotal]" placeholder="Cari kode atau nama...">
        <x-button href="#form-klasifikasi">Tambah Klasifikasi</x-button>
    </x-table-head>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th data-translate>Kode</th>
                    <th data-translate>Nama</th>
                    <th data-translate>Retensi (bulan)</th>
                    <th data-translate>Nasib Akhir</th>
                    <th data-translate>Jumlah Arsip</th>
                    <th data-translate>Status</th>
                    <th class="col-action"></th>
                </tr>
            </thead>
            <tbody id="clsBody">
                @foreach($items as $i)
                    <tr>
                        <td><span class="code-tag" data-convert="full">{{ $i->code }}</span></td>
                        <td><div class="cell-main"><span class="cell-title">{{ $i->name }}</span></div></td>
                        <td>
                            @if(!is_null($i->retention_active_months))
                                <span class="badge badge-info"><span data-convert="digit">{{ $i->retention_active_months }}</span>&nbsp;<span data-translate>bulan</span></span>
                            @else
                                <span class="badge badge-muted">-</span>
                            @endif
                        </td>
                        <td>{{ $i->finalLabel() }}</td>
                        <td>
                            <span class="badge {{ $i->records_count > 0 ? 'badge-success' : 'badge-muted' }}">
                                <span data-convert="digit">{{ number_format($i->records_count, 0, ',', '.') }}</span>
                            </span>
                        </td>
                        <td><span class="badge {{ $i->is_active ? 'badge-success' : 'badge-muted' }}"><span class="dot"></span>{{ $i->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="col-action"><a href="{{ route('admin.arsip.classifications.index', ['edit' => $i->id]) }}" class="btn-open">Ubah</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($items->isEmpty())
        <div class="empty-state"><h3 data-translate>Tidak ada klasifikasi</h3><p data-translate>Ubah pencarian, atau tambahkan lewat formulir di atas.</p></div>
    @endif
    <x-pagination :paginator="$items" item-label="klasifikasi" />
</div>
@endsection
