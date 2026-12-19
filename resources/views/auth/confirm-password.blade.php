<x-guest-layout>
    <h1>Konfirmasi password</h1>
    <p>Anda membuka bagian yang dilindungi. Masukkan password Anda untuk melanjutkan.</p>
    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf
        <label for="password">Password</label>
        <input id="password" type="password" name="password" required autofocus autocomplete="current-password">
        <button type="submit">Lanjutkan</button>
    </form>
    <a href="{{ route('dashboard') }}" class="guest-link">Kembali ke dashboard</a>
</x-guest-layout>
