@extends('layouts.app')
@section('title', $user->exists ? 'Kelola Akun' : 'Akun Baru')

@section('content')
@php
    use App\Models\User; use Illuminate\Support\Carbon;
    $held = $user->exists ? $user->roles->keyBy('id') : collect();
    $chosen = array_map('intval', old('roles', $held->keys()->all()));
    $inactive = (bool) $user->deactivated_at;
    $self = $user->is(auth()->user());
@endphp
<style>
    .us-fields { display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:14px; }
    .us-role { display:grid; grid-template-columns:18px minmax(0,1fr) 160px; gap:12px; align-items:center; padding:11px 0; border-top:1px solid var(--border-color); }
    .us-role:first-of-type { border-top:0; } .us-role label { cursor:pointer; font-size:13.5px; font-weight:600; color:var(--text-main); }
    .us-role .until { visibility:hidden; } .us-role:has(input:checked) .until { visibility:visible; }
    @media (max-width:600px) { .us-role { grid-template-columns:18px minmax(0,1fr); } .us-role .until { grid-column:2; } .us-role:not(:has(input:checked)) .until { display:none; } }
</style>
<x-page-head :title="$user->exists ? $user->name : 'Akun Baru'" :desc="$user->exists ? $user->email.' · '.User::STATUS_LABELS[$user->status()] : 'Password sementara dibuat otomatis. Saat pertama masuk, pemilik akun wajib mengganti password lalu mengisi foto dan data diri.'" :back="route('super-admin.users.index')" back-label="Kembali ke Daftar User" />
@include('partials.flash')
@if(session('temporary_password'))
    <div class="table-card iv-card" style="border:1px solid var(--accent);" role="status">
        <h3 style="margin-bottom:6px;">Password sementara</h3>
        <p class="iv-text" style="margin-bottom:10px;">Sampaikan langsung ke {{ $user->name }}. Password ini hanya tampil sekali.</p>
        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;"><code id="tempPassword" style="font-size:20px; font-weight:700; letter-spacing:.04em; color:var(--text-main); user-select:all;">{{ session('temporary_password') }}</code><x-button size="sm" variant="soft" id="copyPassword">Salin</x-button></div>
    </div>
    <script>document.getElementById('copyPassword').addEventListener('click', function () { var button = this; navigator.clipboard.writeText(document.getElementById('tempPassword').textContent).then(function () { button.textContent = 'Tersalin'; }); });</script>
@endif
<div class="{{ $user->exists ? 'iv-grid' : '' }}">
    <form method="POST" action="{{ $user->exists ? route('super-admin.users.update', $user) : route('super-admin.users.store') }}">
        @csrf
        @if($user->exists) @method('PUT') @endif
        <div class="table-card iv-card">
            <h3>Data Akun</h3>
            <div class="us-fields">
                <div><label class="form-label" for="name">Nama lengkap *</label><input name="name" id="name" class="form-control" maxlength="255" required value="{{ old('name', $user->name) }}"></div>
                <div><label class="form-label" for="email">Email untuk masuk *</label><input type="email" name="email" id="email" class="form-control" maxlength="255" required value="{{ old('email', $user->email) }}"></div>
                <div><label class="form-label" for="employee_number">NIP</label><input name="employee_number" id="employee_number" class="form-control" maxlength="30" inputmode="numeric" value="{{ old('employee_number', $user->employee_number) }}"></div>
                <div><label class="form-label" for="position">Jabatan</label><input name="position" id="position" class="form-control" maxlength="150" value="{{ old('position', $user->position) }}"></div>
            </div>
        </div>
        @if($inactive)
            <x-button type="submit" submit-loading>Simpan</x-button>
        @else
        <div class="table-card iv-card">
            <h3 style="margin-bottom:4px;">Role</h3>
            <p class="iv-text">Beri role sesuai tugasnya saja. Isi tanggal berakhir untuk penugasan sementara, misalnya Plt.</p>
            @foreach($roles as $role)
                @php $until = $held->get($role->id)?->pivot->valid_until; @endphp
                <div class="us-role">
                    <input type="checkbox" name="roles[]" value="{{ $role->id }}" id="role-{{ $role->id }}" @checked(in_array((int) $role->id, $chosen, true))>
                    <div><label for="role-{{ $role->id }}">{{ $role->name }}{{ $role->is_active ? '' : ' (nonaktif)' }}</label><div class="cell-sub">{{ $role->description }}</div></div>
                    <input type="date" name="valid_until[{{ $role->id }}]" class="form-control until" aria-label="{{ $role->name }} berakhir tanggal" title="Berakhir tanggal" value="{{ old("valid_until.{$role->id}", $until ? Carbon::parse($until)->toDateString() : null) }}">
                </div>
            @endforeach
            <div style="margin-top:16px;"><label class="form-label" for="grant_reason">Dasar pemberian role {{ $user->exists ? '(wajib bila role berubah)' : '*' }}</label><input name="grant_reason" id="grant_reason" class="form-control" maxlength="255" placeholder="Nomor SK atau surat tugas" value="{{ old('grant_reason') }}" @required(! $user->exists)></div>
            <div class="form-foot" style="margin-top:18px;"><x-button type="submit" submit-loading>{{ $user->exists ? 'Simpan' : 'Buat Akun' }}</x-button><x-button :href="route('super-admin.users.index')" variant="secondary">Batal</x-button></div>
        </div>
        @endif
    </form>
    @if($user->exists)
    <div>
        <div class="table-card iv-card">
            <h3>Keamanan Akun</h3>
            <x-detail-rows :rows="['Terakhir masuk' => $user->last_login_at?->format('d-m-Y H:i') ?? 'Belum pernah', 'Password diganti' => $user->must_change_password ? 'Masih sementara' : ($user->password_changed_at?->format('d-m-Y') ?? '-'), 'Akun dibuat' => $user->created_at?->format('d-m-Y'), 'Dinonaktifkan' => $user->deactivated_at?->format('d-m-Y')]" />
            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:14px;">
                @if($self)<x-button :href="route('password.edit')" variant="soft" size="sm">Ganti Password</x-button>
                @elseif($inactive)<form method="POST" action="{{ route('super-admin.users.activate', $user) }}">@csrf<x-button type="submit" variant="success-soft" size="sm">Aktifkan Lagi</x-button></form>
                @else
                    <form method="POST" action="{{ route('super-admin.users.reset-password', $user) }}" onsubmit="return confirm('Buat password sementara? Pengguna ini akan keluar dari semua perangkat.');">@csrf<x-button type="submit" variant="soft" size="sm">Reset Password</x-button></form>
                    <form method="POST" action="{{ route('super-admin.users.deactivate', $user) }}" onsubmit="var r = prompt('Alasan akun dinonaktifkan? Semua role-nya akan dicabut.'); if (!r || !r.trim()) return false; this.reason.value = r;">@csrf<input type="hidden" name="reason"><x-button type="submit" variant="danger-soft" size="sm">Nonaktifkan</x-button></form>
                @endif
            </div>
            <a href="{{ route('super-admin.activity-log.index', ['q' => $user->email]) }}" style="display:inline-block; margin-top:14px; font-size:13px; font-weight:600; color:var(--accent);">Lihat aktivitasnya</a>
        </div>
        <div class="table-card iv-card">
            <h3>Data Diri</h3>
            @if($user->photo_path)<img src="{{ $user->photoUrl() }}" alt="Foto {{ $user->name }}" style="width:84px; height:84px; object-fit:cover; border-radius:20px; display:block; margin-bottom:14px;">@endif
            @if($user->phone)
                <x-detail-rows :rows="['Nomor HP' => $user->phone, 'Jenis kelamin' => User::GENDER_LABELS[$user->gender] ?? '-', 'Lahir' => $user->birth_place.', '.$user->birth_date?->format('d-m-Y'), 'Alamat' => $user->address, 'Keterangan' => $user->bio ?? '-']" />
            @else<p class="iv-text" style="margin:0;">Belum diisi pemilik akun.</p>@endif
        </div>
        <x-history title="Riwayat Role" empty="Belum pernah diberi role.">
            @foreach($history as $h)
                <x-history-step :time="Carbon::parse($h->valid_from)->format('d-m-Y').($h->revoked_at ? ' sampai '.Carbon::parse($h->revoked_at)->format('d-m-Y') : ($h->valid_until ? ' sampai '.Carbon::parse($h->valid_until)->format('d-m-Y') : ' sampai sekarang'))"
                    :name="$h->name.($h->revoked_at ? ' (dicabut)' : '')" :tone="$h->revoked_at ? 'muted' : 'success'" :note="$h->grant_reason ? 'Dasar: '.$h->grant_reason.($h->giver ? ', oleh '.$h->giver : '') : null" />
            @endforeach
        </x-history>
    </div>
    @endif
</div>
@endsection
