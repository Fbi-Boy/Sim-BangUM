@extends('layouts.app')
@section('title', 'Kelola Role')

@section('content')
@php use Illuminate\Support\Carbon; @endphp
<x-page-head :title="$role->name" desc="Menu tiap role sudah ditetapkan di aplikasi. Untuk mengubah akses seseorang, atur role-nya di Kelola User." :back="route('super-admin.roles.index')" back-label="Kembali ke Daftar Role" />
@include('partials.flash')
<div class="iv-grid">
    <div>
        <div class="table-card iv-card">
            <h3>Yang Bisa Dibuka</h3>
            <dl class="iv-rows">
                <div class="iv-row"><dt>Menu kerja</dt><dd>{{ $role->code === 'super_admin' ? 'Semua modul' : ($modules ? implode(', ', $modules) : (\App\Support\RoleCatalog::isKnown($role->code) ? 'Disposisi dan tugas kegiatan' : '-')) }}</dd></div>
                <div class="iv-row"><dt>Pengajuan Saya</dt><dd>{{ $requests ? implode(', ', $requests) : '-' }}</dd></div>
            </dl>
        </div>
        <div class="table-card">
            <h3 class="iv-title">Pemegang Role</h3>
            <div class="table-wrap"><table class="data-table" style="min-width:0;">
                <thead><tr><th>Nama</th><th>Sejak</th><th>Berakhir</th></tr></thead>
                <tbody>
                @forelse($holders as $user)
                    <tr><td><a href="{{ route('super-admin.users.edit', $user) }}" style="font-weight:600; color:var(--accent); text-decoration:none;">{{ $user->name }}</a><div class="cell-sub">{{ $user->email }}</div></td><td>{{ Carbon::parse($user->pivot->valid_from)->format('d-m-Y') }}</td><td>{{ $user->pivot->valid_until ? Carbon::parse($user->pivot->valid_until)->format('d-m-Y') : '-' }}</td></tr>
                @empty<tr><td colspan="3"><div class="empty-state"><h3>Belum ada pemegang</h3><p>Beri role ini lewat Kelola User.</p></div></td></tr>@endforelse
                </tbody>
            </table></div>
            @if($holders->total() > 0)<x-pagination :paginator="$holders" item-label="orang" />@endif
        </div>
    </div>
    <div class="table-card iv-card">
        <h3>Pengaturan</h3>
        <form method="POST" action="{{ route('super-admin.roles.update', $role) }}" class="iv-form" onsubmit="return this.is_active.value === '1' || {{ $role->is_active && $holders->total() ? 'false' : 'true' }} || confirm('{{ $holders->total() }} orang akan kehilangan akses role ini. Lanjutkan?');">@csrf @method('PUT')
            <div><label class="form-label" for="name">Nama *</label><input name="name" id="name" class="form-control" maxlength="100" required value="{{ old('name', $role->name) }}"></div>
            <div><label class="form-label" for="description">Fungsi *</label><textarea name="description" id="description" class="form-control" rows="4" maxlength="300" required>{{ old('description', $role->description) }}</textarea></div>
            <div><label class="form-label" for="is_active">Status</label><select name="is_active" id="is_active" class="form-control"><option value="1" @selected(old('is_active', $role->is_active))>Aktif</option>@if($role->code !== 'super_admin')<option value="0" @selected(! old('is_active', $role->is_active))>Nonaktif</option>@endif</select></div>
            <x-button type="submit" block>Simpan</x-button>
        </form>
        @if($deletable)<form method="POST" action="{{ route('super-admin.roles.destroy', $role) }}" style="margin-top:12px;" onsubmit="return confirm('Hapus role ini?');">@csrf @method('DELETE')<x-button type="submit" variant="danger-soft" size="sm" block>Hapus Role</x-button></form>@endif
    </div>
</div>
@endsection
