@extends('layouts.app')
@section('title', 'Kelola Role')

@section('content')
<x-page-hero title="Kelola Role" desc="Fungsi tiap role, menu yang bisa dibuka, dan siapa pemegangnya." icons="users,key,shield" />
@include('partials.flash')
<x-stat-cards :cards="[
    ['blue', 'Total Role', $counts->sum(), 'key'],
    ['green', 'Aktif', $counts['active'], 'check'],
    ['red', 'Nonaktif', $counts['inactive'], 'cross'],
    ['amber', 'Belum Ada Pemegang', $emptyCount, 'users'],
]" />

<div class="table-card">
    <x-table-head title="Daftar Role" :labels="['active' => 'Aktif', 'inactive' => 'Nonaktif']" :counts="$counts" placeholder="Cari nama atau fungsi role..." />
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Role</th><th>Menu</th><th>Pemegang</th><th>Status</th><th class="col-action">Aksi</th></tr></thead>
        <tbody>
        @foreach($roles as $role)
            <tr>
                <td style="max-width:360px;"><div class="cell-main"><span class="cell-title">{{ $role->name }}</span><span class="cell-sub" style="white-space:normal;">{{ $role->description ?? '-' }}</span></div></td>
                <td style="max-width:300px; white-space:normal;">@if($role->code === 'super_admin')Semua modul @elseif($list = $modules[$role->code] ?? []){{ implode(', ', $list) }} @elseif(\App\Support\RoleCatalog::isKnown($role->code))Disposisi dan Pengajuan Saya @else<span class="cell-sub" style="color:#b45309; font-weight:600;">Tidak dikenal aplikasi, tidak punya menu kerja</span>@endif</td>
                <td style="white-space:nowrap;">@if($role->users_count)<a href="{{ route('super-admin.users.index', ['role' => $role->code]) }}" style="font-weight:600; color:var(--accent);">{{ $role->users_count }} orang</a>@else<span class="cell-sub">Belum ada</span>@endif</td>
                <td><span class="badge {{ $role->is_active ? 'badge-success' : 'badge-muted' }}"><span class="dot"></span>{{ $role->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="col-action"><x-button :href="route('super-admin.roles.edit', $role)" variant="soft" size="sm">Kelola</x-button></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    <x-pagination :paginator="$roles" item-label="role" />
</div>
@endsection
