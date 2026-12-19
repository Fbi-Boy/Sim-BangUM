@extends('layouts.app')
@section('title', 'Kelola User')

@section('content')
@php use App\Models\User; $badges = ['active' => 'badge-success', 'waiting' => 'badge-warning', 'inactive' => 'badge-muted']; @endphp
<x-page-hero title="Kelola User" desc="Buat akun pegawai, atur role, dan nonaktifkan akun yang pindah atau pensiun." icons="key,users,check" />
@include('partials.flash')
<x-stat-cards :cards="[
    ['blue', 'Total Akun', $counts->sum(), 'users'],
    ['green', 'Aktif', $counts->get('active', 0), 'check'],
    ['amber', 'Menunggu', $counts->get('waiting', 0), 'clock'],
    ['red', 'Nonaktif', $counts->get('inactive', 0), 'cross'],
]" />

<div class="table-card">
    <x-table-head title="Daftar Pengguna" :labels="User::STATUS_LABELS" :counts="$counts" placeholder="Cari nama, email, NIP, jabatan..." :fields="['role']">
        <x-slot:filter>
            <label class="form-label" for="role">Role</label>
            <select name="role" id="role" class="form-control"><option value="">Semua role</option>@foreach($roles as $role)<option value="{{ $role->code }}" @selected(request('role') === $role->code)>{{ $role->name }}</option>@endforeach</select>
        </x-slot:filter>
        <x-button :href="route('super-admin.users.create')">Akun Baru</x-button>
    </x-table-head>
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Pengguna</th><th>Role</th><th>Terakhir Masuk</th><th>Status</th><th class="col-action">Aksi</th></tr></thead>
        <tbody>
        @forelse($users as $user)
            @php $status = $user->status(); @endphp
            <tr>
                <td><div class="cell-main"><span class="cell-title">{{ $user->name }}</span><span class="cell-sub">{{ $user->email }}</span>@if($user->position || $user->employee_number)<span class="cell-sub">{{ collect([$user->position, $user->employee_number])->filter()->join(' · ') }}</span>@endif</div></td>
                <td>@forelse($user->roles as $role)<div style="font-size:13px;">{{ $role->name }}@if($role->pivot->valid_until)<span class="cell-sub"> sampai {{ \Illuminate\Support\Carbon::parse($role->pivot->valid_until)->format('d-m-Y') }}</span>@endif</div>@empty<span class="cell-sub">-</span>@endforelse</td>
                <td style="white-space:nowrap;">{{ $user->last_login_at?->format('d-m-Y H:i') ?? 'Belum pernah' }}</td>
                <td><span class="badge {{ $badges[$status] }}"><span class="dot"></span>{{ User::STATUS_LABELS[$status] }}</span>@if($user->must_change_password)<div class="cell-sub" style="margin-top:5px;">Password sementara</div>@endif</td>
                <td class="col-action"><x-button :href="route('super-admin.users.edit', $user)" variant="soft" size="sm">{{ $status === 'waiting' ? 'Beri Role' : 'Kelola' }}</x-button></td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="empty-state"><h3>Tidak ada pengguna</h3><p>Ubah pencarian atau filter.</p></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$users" item-label="pengguna" />
</div>
@endsection
