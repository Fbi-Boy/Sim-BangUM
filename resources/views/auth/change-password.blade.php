@extends('layouts.app')
@section('title', 'Ganti Password')

@section('content')
<x-page-head title="Ganti Password" desc="Setelah diganti, perangkat lain yang masih masuk dengan akun ini otomatis keluar." :back="route('profile.edit')" back-label="Kembali ke Profil" />
@include('partials.flash')
@if($errors->updatePassword->any())<div class="alert alert-error" style="margin-bottom:16px;" role="alert">@foreach($errors->updatePassword->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

<form method="POST" action="{{ route('password.update') }}" class="table-card iv-card form-grid">
    @csrf
    @method('PUT')
    <h3>Password Baru</h3>
    <div class="wide"><label class="form-label" for="current_password">Password saat ini</label><input type="password" name="current_password" id="current_password" class="form-control" required autocomplete="current-password"></div>
    <div>
        <label class="form-label" for="password">Password baru</label>
        <input type="password" name="password" id="password" class="form-control" required autocomplete="new-password">
        <small class="form-hint">{{ \App\Support\PasswordPolicy::HINT }}</small>
    </div>
    <div><label class="form-label" for="password_confirmation">Ulangi password baru</label><input type="password" name="password_confirmation" id="password_confirmation" class="form-control" required autocomplete="new-password"></div>
    <div class="form-foot"><x-button type="submit" submit-loading>Simpan Password</x-button></div>
</form>
@endsection
