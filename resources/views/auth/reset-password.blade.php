<x-guest-layout>
    <h1>Buat password baru</h1>
    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autocomplete="username">
        <label for="password">Password baru</label>
        <input id="password" type="password" name="password" required autofocus autocomplete="new-password">
        <small>{{ \App\Support\PasswordPolicy::HINT }}</small>
        <label for="password_confirmation">Ulangi password baru</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
        <button type="submit">Simpan password</button>
    </form>
</x-guest-layout>
