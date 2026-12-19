@extends('layouts.app')
@section('title', $user->must_complete_profile ? 'Lengkapi Profil' : 'Profil Saya')

@section('content')
@php use App\Models\User; $isNew = $user->must_complete_profile; @endphp
<style>
    .pf-fields { display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:16px; }
    .pf-wide { grid-column:1 / -1; }
    .pf-photo { display:flex; align-items:center; gap:18px; flex-wrap:wrap; margin-bottom:20px; }
    .pf-avatar { width:96px; height:96px; border-radius:24px; flex-shrink:0; display:grid; place-items:center; overflow:hidden; font-size:28px; font-weight:700; color:#fff; background:linear-gradient(135deg, #2433d6, #6aa0ff); }
</style>
<x-page-head :title="$isNew ? 'Lengkapi Profil' : 'Profil Saya'" :desc="$isNew ? 'Selamat datang, '.$user->name.'. Isi data diri dulu sebelum memakai aplikasi.' : 'Foto dan data diri Anda. Hanya Anda dan Super Admin yang bisa melihatnya.'" :back="$isNew ? null : route('dashboard')" back-label="Kembali ke Dashboard" />
@include('partials.flash')
<div class="iv-grid">
    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="table-card iv-card">
        @csrf
        @method('PUT')
        <h3>Data Diri</h3>
        <div class="pf-photo">
            <x-avatar :user="$user" class="pf-avatar" id="photoPreview">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</x-avatar>
            <div style="flex:1; min-width:220px;">
                <label class="form-label" for="photo">Foto profil {{ $user->photo_path ? '' : '*' }}</label>
                <input type="file" name="photo" id="photo" class="form-control" accept="image/jpeg,image/png,image/webp" @required(! $user->photo_path)>
                <small class="form-hint">JPG, PNG, atau WEBP, paling besar 2 MB.{{ $user->photo_path ? ' Kosongkan bila tidak diganti.' : '' }}</small>
            </div>
        </div>
        <div class="pf-fields">
            <div><label class="form-label" for="phone">Nomor HP *</label><input type="tel" name="phone" id="phone" class="form-control" maxlength="20" required autocomplete="tel" placeholder="081234567890" value="{{ old('phone', $user->phone) }}"></div>
            <div><label class="form-label" for="gender">Jenis kelamin *</label><select name="gender" id="gender" class="form-control" required><option value="">Pilih</option>@foreach(User::GENDER_LABELS as $key => $label)<option value="{{ $key }}" @selected(old('gender', $user->gender) === $key)>{{ $label }}</option>@endforeach</select></div>
            <div><label class="form-label" for="birth_place">Tempat lahir *</label><input name="birth_place" id="birth_place" class="form-control" maxlength="100" required value="{{ old('birth_place', $user->birth_place) }}"></div>
            <div><label class="form-label" for="birth_date">Tanggal lahir *</label><input type="date" name="birth_date" id="birth_date" class="form-control" max="{{ now()->subDay()->toDateString() }}" required value="{{ old('birth_date', $user->birth_date?->toDateString()) }}"></div>
            <div class="pf-wide"><label class="form-label" for="address">Alamat tempat tinggal *</label><textarea name="address" id="address" class="form-control" rows="3" maxlength="500" required>{{ old('address', $user->address) }}</textarea></div>
            <div class="pf-wide"><label class="form-label" for="bio">Keterangan diri</label><textarea name="bio" id="bio" class="form-control" rows="3" maxlength="500" placeholder="Misalnya keahlian atau tugas utama">{{ old('bio', $user->bio) }}</textarea></div>
        </div>
        <div class="form-foot" style="margin-top:20px;"><x-button type="submit" submit-loading>{{ $isNew ? 'Simpan dan Mulai' : 'Simpan' }}</x-button></div>
    </form>
    <div class="table-card iv-card">
        <h3>Data Akun</h3>
        <x-detail-rows :rows="['Nama' => $user->name, 'Email' => $user->email, 'NIP' => $user->employee_number ?? '-', 'Jabatan' => $user->position ?? '-', 'Role' => $user->roles->pluck('name')->join(', ') ?: '-']" />
        <p class="iv-text" style="margin:14px 0 0;">Ada yang salah? Hubungi Super Admin untuk mengubahnya.</p>
        @unless($isNew)<div style="margin-top:14px;"><x-button :href="route('password.edit')" variant="soft" size="sm">Ganti Password</x-button></div>@endunless
    </div>
</div>
<script>
    document.getElementById('photo').addEventListener('change', function () {
        var file = this.files[0];
        if (!file || !file.type.startsWith('image/')) return;
        var img = document.createElement('img');
        img.alt = 'Pratinjau foto';
        img.style.cssText = 'width:100%; height:100%; object-fit:cover; display:block;';
        img.onload = function () { URL.revokeObjectURL(img.src); };
        img.src = URL.createObjectURL(file);
        document.getElementById('photoPreview').replaceChildren(img);
    });
</script>
@endsection
